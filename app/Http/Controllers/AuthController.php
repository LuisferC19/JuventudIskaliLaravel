<?php

namespace App\Http\Controllers;

use App\Actions\RegistrarDonadorPublico;
use App\Http\Requests\RestablecerContrasenaRequest;
use App\Mail\RecuperacionPasswordMail;
use App\Mail\VerificacionCorreoMail;
use App\Models\HistorialAcceso;
use App\Models\Usuario;
use App\Services\CmsService;
use App\Services\NotificacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

class AuthController extends Controller
{
    private const LOGIN_MAX_ATTEMPTS = 5;

    private const LOGIN_DECAY_SECONDS = 900;

    private const FAKE_PASSWORD_HASH = '$2y$12$DPlpj81GLtSJtwqyTHm1C.WPdTcWxgd5MK72qEhxx.NBza8.ThqEW';

    public function index(CmsService $cms): Response|RedirectResponse
    {
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        try {
            $contactoWhatsapp = trim((string) $cms->ajuste('contacto_whatsapp', ''));
            $contactoCorreo = trim((string) $cms->ajuste('contacto_correo', ''));
        } catch (Throwable) {
            $contactoWhatsapp = '';
            $contactoCorreo = '';
        }

        return response()
            ->view('login', [
                'contactoWhatsapp' => $contactoWhatsapp,
                'contactoCorreo' => $contactoCorreo,
            ])
            ->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
            ->header('Pragma', 'no-cache')
            ->header('Expires', '0');
    }

    public function authenticate(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => mb_strtolower(trim((string) $request->input('email'))),
        ]);

        $credenciales = $request->validate([
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:255'],
        ], [
            'email.required' => 'El correo electrónico es obligatorio.',
            'email.email' => 'Ingresa un correo electrónico válido.',
            'email.max' => 'El correo electrónico no puede superar 150 caracteres.',
            'password.required' => 'La contraseña es obligatoria.',
            'password.max' => 'La contraseña no puede superar 255 caracteres.',
        ]);

        $email = mb_strtolower(trim($credenciales['email']));
        $usuario = Usuario::where('email', $email)->first();
        $rateLimitKey = $this->loginRateLimitKey($request, $email);

        if ($usuario?->estaBloqueado()) {
            return back()
                ->withErrors([
                    'email' => 'Tu cuenta está bloqueada temporalmente por seguridad. Coordinación puede ayudarte a recuperar el acceso.',
                    'cuenta_bloqueada' => true,
                ])
                ->onlyInput('email');
        }

        if (RateLimiter::tooManyAttempts($rateLimitKey, self::LOGIN_MAX_ATTEMPTS)) {
            $segundosRestantes = RateLimiter::availableIn($rateLimitKey);
            $espera = $segundosRestantes >= 60
                ? ceil($segundosRestantes / 60).' minutos'
                : $segundosRestantes.' segundos';

            return back()
                ->withErrors([
                    'email' => "Por seguridad, pausamos temporalmente los intentos desde este dispositivo. Inténtalo de nuevo en {$espera}.",
                    'intentos_restantes' => 0,
                    'intentos_maximos' => self::LOGIN_MAX_ATTEMPTS,
                    'acceso_limitado' => true,
                ])
                ->onlyInput('email');
        }

        if (! $usuario) {
            Hash::check((string) $credenciales['password'], self::FAKE_PASSWORD_HASH);
            RateLimiter::hit($rateLimitKey, self::LOGIN_DECAY_SECONDS);
            $intentosRestantes = RateLimiter::remaining($rateLimitKey, self::LOGIN_MAX_ATTEMPTS);
            $mensaje = $intentosRestantes === 0
                ? 'Por seguridad, pausamos temporalmente los intentos desde este dispositivo. Espera 15 minutos o contacta a Coordinación.'
                : '¡Hola! Las credenciales ingresadas no coinciden con nuestros registros. Por favor, verifica que tu correo y contraseña estén escritos correctamente.';

            return $this->loginFallido(
                $intentosRestantes,
                $mensaje,
                false,
                $intentosRestantes === 0
            );
        }

        $hashContrasena = (string) $usuario->contrasena_hash;
        $informacionContrasena = password_get_info($hashContrasena);
        $esHash = $informacionContrasena['algoName'] !== 'unknown'
            || str_starts_with($hashContrasena, '$2b$');
        $autenticado = $esHash
            ? Auth::validate([
                'email' => $email,
                'password' => $credenciales['password'],
            ])
            : hash_equals((string) $usuario->contrasena_hash, $credenciales['password']);

        if (! $autenticado) {
            $usuario->increment('intentos_fallidos');
            RateLimiter::hit($rateLimitKey, self::LOGIN_DECAY_SECONDS);
            if ($usuario->intentos_fallidos >= 5) {
                $usuario->update([
                    'estatus' => Usuario::ESTATUS_BLOQUEADO,
                    'fecha_bloqueo_temporal' => now(),
                ]);
                app(NotificacionService::class)->cuentaBloqueada(
                    (int) $usuario->id_usuario,
                    trim($usuario->nombre.' '.$usuario->apellido),
                    (string) $usuario->email
                );
            }
            HistorialAcceso::create([
                'id_usuario' => $usuario->id_usuario,
                'tipo_accion' => 'fallo_login',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'exitoso' => false,
            ]);

            $intentosRestantes = min(
                max(0, self::LOGIN_MAX_ATTEMPTS - $usuario->intentos_fallidos),
                RateLimiter::remaining($rateLimitKey, self::LOGIN_MAX_ATTEMPTS)
            );
            $mensaje = $intentosRestantes === 0
                ? 'Se alcanzó el límite de intentos. Tu cuenta quedó bloqueada temporalmente por seguridad. Coordinación puede ayudarte a recuperar el acceso.'
                : '¡Hola! Las credenciales ingresadas no coinciden con nuestros registros. Por favor, verifica que tu correo y contraseña estén escritos correctamente.';

            return $this->loginFallido(
                $intentosRestantes,
                $mensaje,
                $usuario->estaBloqueado(),
                false
            );
        }

        if ($usuario->estaPendiente()) {
            return back()
                ->withErrors(['email' => 'Tu cuenta está pendiente de aprobación por la Directiva.'])
                ->onlyInput('email');
        }

        if ($usuario->estaInactivo()) {
            return back()
                ->withErrors(['email' => 'Tu cuenta está desactivada. Contacta al administrador.'])
                ->onlyInput('email');
        }

        if (! $esHash) {
            $usuario->contrasena_hash = Hash::make($credenciales['password']);
        }
        Auth::login($usuario);
        RateLimiter::clear($rateLimitKey);
        $usuario->intentos_fallidos = 0;
        $usuario->ultimo_acceso = now();
        $usuario->save();

        HistorialAcceso::create([
            'id_usuario' => $usuario->id_usuario,
            'tipo_accion' => 'login',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'exitoso' => true,
        ]);

        $request->session()->regenerate();

        if ($usuario->esRol('donador')) {
            return redirect()->route('donador.portal');
        }

        if (! $usuario->tienePermiso('dashboard.view')) {
            if ($usuario->tienePermiso('points.view')) {
                return redirect()->route('portal.voluntario');
            }

            if ($usuario->tienePermiso('donations.view_own')) {
                return redirect()->route('portal.donador');
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    private function loginFallido(
        int $intentosRestantes,
        string $mensaje,
        bool $cuentaBloqueada,
        bool $accesoLimitado = false
    ): RedirectResponse
    {
        if ($intentosRestantes > 0) {
            $mensaje .= " Te quedan {$intentosRestantes} de ".self::LOGIN_MAX_ATTEMPTS.' intentos antes de pausar temporalmente el acceso.';
        }

        $errores = [
            'email' => $mensaje,
            'intentos_restantes' => $intentosRestantes,
            'intentos_maximos' => self::LOGIN_MAX_ATTEMPTS,
        ];

        if ($cuentaBloqueada) {
            $errores['cuenta_bloqueada'] = true;
        }
        if ($accesoLimitado) {
            $errores['acceso_limitado'] = true;
        }

        return back()->withErrors($errores)->onlyInput('email');
    }

    private function loginRateLimitKey(Request $request, string $email): string
    {
        return 'login-attempts:'.hash('sha256', $email.'|'.$request->ip());
    }

    public function logout(Request $request): RedirectResponse
    {
        if ($request->user()) {
            HistorialAcceso::create([
                'id_usuario' => $request->user()->id_usuario,
                'tipo_accion' => 'logout',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'exitoso' => true,
            ]);
        }

        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function registro(Request $request): View
    {
        $verificacion = $request->session()->get('registro.verificacion');
        $rol = $request->query('tipo', $request->query('rol', $request->old('rol')));
        if (! in_array((string) $rol, ['voluntario', 'donador'], true)) {
            $rol = is_array($verificacion) ? ($verificacion['rol'] ?? null) : null;
        }

        return view('registro', [
            'rolInicial' => $rol,
            'verificacion' => is_array($verificacion) ? $verificacion : null,
            'registroFinal' => $request->session()->get('registro.final'),
            'codigoError' => $request->session()->get('registro.codigo_error'),
            'envioFallido' => $request->session()->get('registro.envio_fallido', false),
        ]);
    }

    public function register(Request $request): RedirectResponse
    {
        return $this->crearCuenta($request);
    }

    public function crearCuenta(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);

        $rol = $request->input('rol', 'voluntario');
        if (! in_array($rol, ['voluntario', 'donador'], true)) {
            return back()->withInput($request->except(['password', 'confirmar']))
                ->withErrors(['rol' => 'El tipo de cuenta seleccionado no es válido.']);
        }
        $request->merge(['rol' => $rol]);

        $donador = $rol === 'donador';
        $tipo = $request->input('tipo');
        $request->merge([
            'tipo' => $tipo,
            'curp' => strtoupper(trim((string) $request->input('curp'))) ?: null,
            'rfc' => strtoupper(trim((string) $request->input('rfc'))) ?: null,
        ]);

        $reglas = [
            'rol' => ['required', Rule::in(['voluntario', 'donador'])],
            'tipo' => [$donador ? 'required' : 'nullable', Rule::in(['fisica', 'moral', 'grupo'])],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')],
            'telefono' => ['required', 'regex:/^\d{10}$/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/\d/'],
            'confirmar' => ['required', 'same:password'],
            'acepto' => ['accepted'],
            'nombre' => [! $donador || $tipo === 'fisica' ? 'required' : 'nullable', 'string', 'min:2', 'max:100'],
            'apellido' => [! $donador || $tipo === 'fisica' ? 'required' : 'nullable', 'string', 'min:2', 'max:100'],
            'nacimiento' => [$donador ? 'nullable' : 'required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'tutor' => ['nullable', 'string', 'max:150'],
            'tutorCel' => ['nullable', 'regex:/^\d{10}$/'],
            'zona' => [$donador ? 'nullable' : 'required', Rule::in(['san_martin', 'tlaxcala', 'ambas'])],
            'disponibilidad' => [$donador ? 'nullable' : 'required', Rule::in(['fines_semana', 'entre_semana', 'bajo_demanda'])],
            'curp' => ['nullable', 'string', 'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/', Rule::unique('donadores_fisicos', 'curp')],
            'razon' => [$donador && $tipo === 'moral' ? 'required' : 'nullable', 'string', 'min:3', 'max:200'],
            'rfc' => ['nullable', 'string', 'regex:/^[A-ZÑ&]{3}\d{6}[A-Z0-9]{3}$/u', Rule::unique('donadores_morales', 'rfc')],
            'representante' => [$donador && in_array($tipo, ['moral', 'grupo'], true) ? 'required' : 'nullable', 'string', 'max:150'],
            'giro' => ['nullable', 'string', 'max:150'],
            'grupo' => [$donador && $tipo === 'grupo' ? 'required' : 'nullable', 'string', 'min:2', 'max:150'],
        ];
        if ($donador) {
            $reglas['email'][] = Rule::unique('donadores', 'email');
        }

        $validador = Validator::make($request->all(), $reglas, [
            'acepto.accepted' => 'Acepta el aviso de privacidad para continuar.',
            'nombre.required' => 'Escribe tu nombre.',
            'apellido.required' => 'Escribe tus apellidos.',
            'tipo.required' => 'Elige quién va a donar.',
            'razon.required' => 'Escribe la razón social.',
            'representante.required' => 'Escribe el nombre del representante.',
            'grupo.required' => 'Escribe el nombre del grupo.',
            'email.required' => 'Escribe tu correo.',
            'email.email' => 'Revisa el formato de tu correo.',
            'telefono.required' => 'Escribe un celular de contacto.',
            'telefono.regex' => 'El celular debe tener 10 dígitos.',
            'tutorCel.regex' => 'El celular del tutor debe tener 10 dígitos.',
            'email.unique' => 'Este correo ya está registrado.',
            'nacimiento.required' => 'Elige tu fecha de nacimiento.',
            'zona.required' => 'Elige la sede donde quieres participar.',
            'zona.in' => 'Elige una sede válida.',
            'disponibilidad.required' => 'Elige cuándo puedes participar.',
            'disponibilidad.in' => 'Elige una disponibilidad válida.',
            'curp.regex' => 'La CURP debe tener 18 caracteres válidos.',
            'curp.unique' => 'La CURP ya está registrada.',
            'rfc.regex' => 'El RFC debe tener 12 caracteres válidos.',
            'rfc.unique' => 'El RFC ya está registrado.',
            'password.regex' => 'La contraseña debe incluir una mayúscula y un número.',
            'password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'confirmar.same' => 'Las contraseñas no coinciden.',
            'nacimiento.before_or_equal' => 'La fecha de nacimiento no puede ser futura.',
        ]);
        $validador->after(function ($validador) use ($request, $donador): void {
            if ($donador || ! $request->filled('nacimiento')) {
                return;
            }

            if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', (string) $request->input('nacimiento'), $partes)
                || ! checkdate((int) $partes[2], (int) $partes[3], (int) $partes[1])) {
                return;
            }

            $nacimiento = Carbon::create((int) $partes[1], (int) $partes[2], (int) $partes[3]);
            $edad = $nacimiento->age;
            if ($edad < 15) {
                $validador->errors()->add('nacimiento', 'Para participar necesitas tener 15 años o más.');
            }
            if ($edad >= 15 && $edad < 18) {
                if (! $request->filled('tutor')) {
                    $validador->errors()->add('tutor', 'Escribe el nombre de tu mamá, papá o tutor.');
                }
                if (! preg_match('/^\d{10}$/', (string) $request->input('tutorCel'))) {
                    $validador->errors()->add('tutorCel', 'Escribe un celular de 10 dígitos para tu tutor.');
                }
            }
        });

        if ($validador->fails()) {
            return redirect()->route('registro', ['tipo' => $rol])
                ->withErrors($validador)
                ->withInput($request->except(['password', 'confirmar']));
        }

        $datos = $validador->validated();
        if ($donador) {
            $idRol = DB::table('roles')->where('slug', 'donador')->value('id_rol');
            if ($idRol === null) {
                return redirect()->route('registro', ['tipo' => $rol])
                    ->withInput($request->except(['password', 'confirmar']))
                    ->withErrors(['email' => 'No se pudo crear la cuenta porque falta configurar el rol Donador.']);
            }

            $datosDonador = array_merge($datos, [
                'tipo_persona' => $datos['tipo'],
                'fecha_nacimiento' => $datos['nacimiento'] ?? null,
                'razon_social' => $datos['razon'] ?? null,
                'representante_legal' => $datos['representante'] ?? null,
                'giro_comercial' => $datos['giro'] ?? null,
                'nombre_grupo' => $datos['grupo'] ?? null,
            ]);
            $usuario = app(RegistrarDonadorPublico::class)->ejecutar($datosDonador, (int) $idRol);
        } else {
            $idRol = DB::table('roles')->where('slug', 'voluntario')->value('id_rol');
            if ($idRol === null) {
                return redirect()->route('registro', ['tipo' => $rol])
                    ->withInput($request->except(['password', 'confirmar']))
                    ->withErrors(['email' => 'No se pudo crear la cuenta porque falta configurar el rol Voluntario.']);
            }

            $usuario = DB::transaction(function () use ($datos, $idRol): Usuario {
                $usuario = Usuario::create([
                    'id_rol' => $idRol,
                    'nombre' => trim($datos['nombre']),
                    'apellido' => trim($datos['apellido']),
                    'email' => $datos['email'],
                    'contrasena_hash' => Hash::make($datos['password']),
                    'estatus' => Usuario::ESTATUS_PENDIENTE,
                    'intentos_fallidos' => 0,
                ]);

                DB::table('voluntarios')->insert([
                    'id_usuario' => $usuario->id_usuario,
                    'telefono_contacto' => $datos['telefono'],
                    'fecha_nacimiento' => $datos['nacimiento'],
                    'zona_asignada' => $datos['zona'],
                    'disponibilidad' => $datos['disponibilidad'],
                    'activo' => false,
                    'fecha_ingreso' => null,
                    'tutor_nombre' => $datos['tutor'] ?? null,
                    'tutor_telefono' => $datos['tutorCel'] ?? null,
                ]);

                DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)
                    ->update(['acepto_privacidad_en' => now()]);

                return $usuario;
            });
        }

        if ($donador) {
            DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)
                ->update(['acepto_privacidad_en' => now()]);
        }

        $codigo = $this->crearCodigoVerificacionCorreo($usuario);
        RateLimiter::clear($this->registroEnviosKey($usuario->email));
        RateLimiter::clear($this->registroEsperaKey($usuario->email));
        RateLimiter::hit($this->registroEnviosKey($usuario->email), 3600);
        RateLimiter::hit($this->registroEsperaKey($usuario->email), 60);
        $enviado = $this->enviarCodigoVerificacionCorreo($usuario, $codigo);
        $request->session()->put('registro.verificacion', [
            'id_usuario' => (int) $usuario->id_usuario,
            'email' => (string) $usuario->email,
            'rol' => $rol,
            'menor' => ! $donador && Carbon::parse($datos['nacimiento'])->age < 18,
            'reintentar_en' => now()->addSeconds(60)->timestamp,
            'envios_restantes' => 2,
        ]);

        return redirect()->route('registro', ['tipo' => $rol])
            ->with('registro.envio_fallido', ! $enviado);
    }

    public function reenviarCodigoRegistro(Request $request): RedirectResponse
    {
        $verificacion = $request->session()->get('registro.verificacion');
        if (! is_array($verificacion) || empty($verificacion['id_usuario'])) {
            return redirect()->route('registro');
        }

        $usuario = Usuario::find((int) $verificacion['id_usuario']);
        if (! $usuario || $usuario->email !== ($verificacion['email'] ?? null)) {
            $request->session()->forget('registro.verificacion');

            return redirect()->route('registro');
        }

        $enviosKey = $this->registroEnviosKey($usuario->email);
        $esperaKey = $this->registroEsperaKey($usuario->email);
        $espera = max(
            RateLimiter::tooManyAttempts($esperaKey, 1) ? RateLimiter::availableIn($esperaKey) : 0,
            RateLimiter::tooManyAttempts($enviosKey, 3) ? RateLimiter::availableIn($enviosKey) : 0
        );
        if ($espera > 0) {
            $verificacion['reintentar_en'] = now()->addSeconds($espera)->timestamp;
            $verificacion['envios_restantes'] = max(0, RateLimiter::remaining($enviosKey, 3));
            $request->session()->put('registro.verificacion', $verificacion);

            return redirect()->route('registro', ['tipo' => $verificacion['rol']])
                ->withErrors(['codigo' => $espera >= 3600
                    ? 'Ya pediste el máximo de códigos. Inténtalo de nuevo dentro de una hora.'
                    : 'Espera un momento antes de pedir otro código.']);
        }

        RateLimiter::hit($enviosKey, 3600);
        RateLimiter::hit($esperaKey, 60);
        $codigo = $this->crearCodigoVerificacionCorreo($usuario);
        $enviado = $this->enviarCodigoVerificacionCorreo($usuario, $codigo);
        $verificacion['reintentar_en'] = now()->addSeconds(60)->timestamp;
        $verificacion['envios_restantes'] = max(0, RateLimiter::remaining($enviosKey, 3));
        $request->session()->put('registro.verificacion', $verificacion);

        return redirect()->route('registro', ['tipo' => $verificacion['rol']])
            ->with('registro.envio_fallido', ! $enviado)
            ->with('registro.codigo_enviado', $enviado);
    }

    public function verificarCorreoRegistro(Request $request): RedirectResponse
    {
        $verificacion = $request->session()->get('registro.verificacion');
        if (! is_array($verificacion) || empty($verificacion['id_usuario'])) {
            return redirect()->route('registro');
        }

        $validador = Validator::make($request->all(), [
            'codigo' => ['required', 'string', 'regex:/^\d{6}$/D'],
        ], [
            'codigo.required' => 'Escribe los 6 dígitos.',
            'codigo.regex' => 'Escribe los 6 dígitos.',
        ]);
        if ($validador->fails()) {
            return redirect()->route('registro', ['tipo' => $verificacion['rol']])
                ->withErrors($validador);
        }

        $resultado = DB::transaction(function () use ($request, $verificacion): string {
            $usuario = Usuario::where('id_usuario', $verificacion['id_usuario'])
                ->lockForUpdate()
                ->first();
            if (! $usuario || $usuario->email !== $verificacion['email']) {
                return 'invalido';
            }

            $codigoGuardado = DB::table('recuperacion_contrasena')
                ->where('id_usuario', $usuario->id_usuario)
                ->where('proposito', 'verificar_correo')
                ->where('usado', false)
                ->orderByDesc('id_recuperacion')
                ->lockForUpdate()
                ->first();
            if (! $codigoGuardado) {
                return 'invalido';
            }

            if (now()->greaterThanOrEqualTo($codigoGuardado->fecha_expiracion)) {
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $codigoGuardado->id_recuperacion)
                    ->update(['usado' => true]);

                return 'vencido';
            }

            if ((int) $codigoGuardado->intentos >= 5) {
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $codigoGuardado->id_recuperacion)
                    ->update(['usado' => true]);

                return 'agotado';
            }

            if (! Hash::check($request->input('codigo'), $codigoGuardado->token)) {
                $intentos = (int) $codigoGuardado->intentos + 1;
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $codigoGuardado->id_recuperacion)
                    ->update([
                        'intentos' => $intentos,
                        'usado' => $intentos >= 5,
                    ]);

                return $intentos >= 5 ? 'agotado' : 'incorrecto';
            }

            DB::table('recuperacion_contrasena')
                ->where('id_recuperacion', $codigoGuardado->id_recuperacion)
                ->update(['usado' => true]);
            DB::table('usuarios')->where('id_usuario', $usuario->id_usuario)
                ->update(['email_verificado_en' => now()]);

            if ($usuario->esRol('donador')) {
                $usuario->update(['estatus' => Usuario::ESTATUS_ACTIVO]);
                DB::table('donadores')->where('id_usuario', $usuario->id_usuario)
                    ->update(['activo' => true]);
            } else {
                $directivos = DB::table('usuarios')
                    ->where('estatus', Usuario::ESTATUS_ACTIVO)
                    ->whereIn('id_rol', function ($query): void {
                        $query->select('id_rol')->from('roles')->where('slug', 'directiva');
                    })
                    ->pluck('id_usuario');
                app(NotificacionService::class)->notificarUsuarios(
                    $directivos,
                    'sistema',
                    'Nueva solicitud de voluntariado',
                    'La solicitud de '.trim($usuario->nombre.' '.$usuario->apellido).' tiene su correo confirmado y está pendiente de aprobación.'
                );
            }

            return 'correcto';
        });

        if ($resultado === 'correcto') {
            $request->session()->forget('registro.verificacion');
            RateLimiter::clear($this->registroEnviosKey((string) $verificacion['email']));
            RateLimiter::clear($this->registroEsperaKey((string) $verificacion['email']));

            return redirect()->route('registro')->with('registro.final', [
                'email' => $verificacion['email'],
                'rol' => $verificacion['rol'],
                'menor' => (bool) ($verificacion['menor'] ?? false),
            ]);
        }

        $mensaje = match ($resultado) {
            'vencido' => 'El código venció. Pide uno nuevo para continuar.',
            'agotado' => 'Se agotaron los 5 intentos. Pide un código nuevo.',
            default => 'El código no coincide. Revisa los 6 dígitos.',
        };

        return redirect()->route('registro', ['tipo' => $verificacion['rol']])
            ->with('registro.codigo_error', $mensaje);
    }

    private function crearCodigoVerificacionCorreo(Usuario $usuario): string
    {
        $codigo = (string) random_int(100000, 999999);
        DB::transaction(function () use ($usuario, $codigo): void {
            DB::table('recuperacion_contrasena')
                ->where('id_usuario', $usuario->id_usuario)
                ->where('proposito', 'verificar_correo')
                ->where('usado', false)
                ->update(['usado' => true]);
            DB::table('recuperacion_contrasena')->insert([
                'id_usuario' => $usuario->id_usuario,
                'token' => Hash::make($codigo),
                'fecha_solicitud' => now(),
                'fecha_expiracion' => now()->addMinutes(10),
                'usado' => false,
                'intentos' => 0,
                'proposito' => 'verificar_correo',
            ]);
        });

        return $codigo;
    }

    private function enviarCodigoVerificacionCorreo(Usuario $usuario, string $codigo): bool
    {
        try {
            Mail::to($usuario->email)->send(new VerificacionCorreoMail(
                trim($usuario->nombre.' '.$usuario->apellido),
                $codigo
            ));

            return true;
        } catch (Throwable $exception) {
            Log::error('No se pudo enviar el código de verificación de correo.', [
                'id_usuario' => (int) $usuario->id_usuario,
                'exception' => $exception,
            ]);

            return false;
        }
    }

    private function registroEnviosKey(string $email): string
    {
        return 'registro:verificacion:envios:'.hash('sha256', mb_strtolower(trim($email)));
    }

    private function registroEsperaKey(string $email): string
    {
        return 'registro:verificacion:espera:'.hash('sha256', mb_strtolower(trim($email)));
    }

    public function recuperarPassword(): View
    {
        return view('recuperar_password');
    }

    public function solicitarRecuperacion(Request $request): RedirectResponse
    {
        $reenvio = $request->boolean('reenvio');
        if ($reenvio) {
            $email = (string) $request->session()->get('recuperacion.email', '');
        } else {
            $request->session()->put('recuperacion.paso', 'solicitar');
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
            $datos = $request->validate([
                'email' => ['required', 'email', 'max:150'],
            ]);
            $email = $datos['email'];
        }

        if ($email === '') {
            return redirect()->route('recuperar_password');
        }

        $enviosKey = $this->recuperacionEnviosKey($email);
        $esperaKey = $this->recuperacionEsperaKey($email);
        $espera = max(
            RateLimiter::tooManyAttempts($esperaKey, 1) ? RateLimiter::availableIn($esperaKey) : 0,
            RateLimiter::tooManyAttempts($enviosKey, 3) ? RateLimiter::availableIn($enviosKey) : 0
        );

        if ($espera > 0) {
            $request->session()->put([
                'recuperacion.paso' => 'codigo',
                'recuperacion.email' => $email,
                'recuperacion.reintentar_en' => now()->timestamp + $espera,
                'recuperacion.envios_restantes' => max(0, 3 - RateLimiter::attempts($enviosKey)),
            ]);

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'limite');
        }

        RateLimiter::hit($enviosKey, 3600);
        RateLimiter::hit($esperaKey, 60);
        $usuario = Usuario::where('email', $email)->first();

        if ($usuario && $usuario->estaActivo() && ! $usuario->estaBloqueado() && ! $usuario->estaInactivo()) {
            $codigo = (string) random_int(100000, 999999);
            DB::transaction(function () use ($usuario, $codigo): void {
                DB::table('recuperacion_contrasena')
                    ->where('id_usuario', $usuario->id_usuario)
                    ->where('proposito', 'recuperar')
                    ->where('usado', false)
                    ->update(['usado' => true]);
                DB::table('recuperacion_contrasena')->insert([
                    'id_usuario' => $usuario->id_usuario,
                    'token' => Hash::make($codigo),
                    'fecha_solicitud' => now(),
                    'fecha_expiracion' => now()->addMinutes(10),
                    'usado' => false,
                    'intentos' => 0,
                    'proposito' => 'recuperar',
                ]);
            });

            HistorialAcceso::create([
                'id_usuario' => $usuario->id_usuario,
                'tipo_accion' => 'recuperacion',
                'ip_address' => $request->ip(),
                'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
                'exitoso' => true,
            ]);

            try {
                Mail::to($usuario->email)->send(new RecuperacionPasswordMail(
                    trim($usuario->nombre.' '.$usuario->apellido),
                    $codigo
                ));
            } catch (Throwable $exception) {
                Log::error('No se pudo enviar el código de recuperación de contraseña.', [
                    'id_usuario' => (int) $usuario->id_usuario,
                    'exception' => $exception,
                ]);
            }
        }

        RateLimiter::clear($this->recuperacionCodigoKey($email));
        $request->session()->put([
            'recuperacion.paso' => 'codigo',
            'recuperacion.email' => $email,
            'recuperacion.reintentar_en' => now()->timestamp + 60,
            'recuperacion.envios_restantes' => max(0, 3 - RateLimiter::attempts($enviosKey)),
        ]);

        return redirect()->route('recuperar_password')
            ->with('recuperacion_enviado', true)
            ->with('recuperacion_toast', $reenvio ? 'Te enviamos otro código.' : null);
    }

    public function verificarCodigo(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'codigo' => ['required', 'string', 'regex:/^\d{6}$/D'],
        ], [
            'codigo.required' => 'Escribe los 6 dígitos.',
            'codigo.regex' => 'Escribe los 6 dígitos.',
        ]);
        $email = (string) $request->session()->get('recuperacion.email', '');
        if ($email === '') {
            return redirect()->route('recuperar_password');
        }
        $claveIntentos = $this->recuperacionCodigoKey($email);
        if (RateLimiter::tooManyAttempts($claveIntentos, 5)) {
            $request->session()->put('recuperacion.paso', 'solicitar');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'codigo');
        }

        $usuario = Usuario::where('email', $email)->first();
        $resultado = DB::transaction(function () use ($usuario, $datos): array {
            $recuperacion = null;
            if ($usuario && $usuario->estaActivo() && ! $usuario->estaBloqueado() && ! $usuario->estaInactivo()) {
                $recuperacion = DB::table('recuperacion_contrasena')
                    ->where('id_usuario', $usuario->id_usuario)
                    ->where('proposito', 'recuperar')
                    ->where('usado', false)
                    ->orderByDesc('id_recuperacion')
                    ->lockForUpdate()
                    ->first();
            }

            $coincide = Hash::check($datos['codigo'], $recuperacion?->token ?? self::FAKE_PASSWORD_HASH);
            if (! $recuperacion) {
                return ['estado' => 'invalido'];
            }
            if (now()->greaterThanOrEqualTo($recuperacion->fecha_expiracion)) {
                $intentos = (int) $recuperacion->intentos + 1;
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $recuperacion->id_recuperacion)
                    ->update([
                        'intentos' => $intentos,
                        'usado' => $intentos >= 5,
                    ]);

                return ['estado' => $intentos >= 5 ? 'agotado' : 'incorrecto', 'intentos' => $intentos];
            }
            if ((int) $recuperacion->intentos >= 5) {
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $recuperacion->id_recuperacion)
                    ->update(['usado' => true]);

                return ['estado' => 'agotado'];
            }
            if (! $coincide) {
                $intentos = (int) $recuperacion->intentos + 1;
                DB::table('recuperacion_contrasena')
                    ->where('id_recuperacion', $recuperacion->id_recuperacion)
                    ->update([
                        'intentos' => $intentos,
                        'usado' => $intentos >= 5,
                    ]);

                return ['estado' => $intentos >= 5 ? 'agotado' : 'incorrecto', 'intentos' => $intentos];
            }

            DB::table('recuperacion_contrasena')
                ->where('id_recuperacion', $recuperacion->id_recuperacion)
                ->update(['usado' => true]);

            return [
                'estado' => 'correcto',
                'id' => (int) $recuperacion->id_recuperacion,
                'vence' => $recuperacion->fecha_expiracion,
            ];
        });

        if ($resultado['estado'] === 'correcto') {
            $pase = bin2hex(random_bytes(32));
            $vence = min(now()->addMinutes(10)->timestamp, now()->parse($resultado['vence'])->timestamp);
            $request->session()->put([
                'recuperacion.paso' => 'nueva',
                'recuperacion.intentos_codigo' => 0,
                'recuperacion.pase' => [
                    'valor' => $pase,
                    'hash' => hash('sha256', $pase),
                    'recuperacion_id' => $resultado['id'],
                    'vence' => $vence,
                ],
            ]);
            RateLimiter::clear($this->recuperacionCodigoKey($email));

            return redirect()->route('recuperar_password.reset');
        }

        RateLimiter::hit($claveIntentos, 600);
        $intentos = max((int) ($resultado['intentos'] ?? 0), RateLimiter::attempts($claveIntentos));

        if ($resultado['estado'] === 'agotado' || $intentos >= 5) {
            $request->session()->put('recuperacion.paso', 'solicitar');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'codigo');
        }

        $request->session()->put([
            'recuperacion.paso' => 'codigo',
            'recuperacion.intentos_codigo' => $intentos,
        ]);

        return redirect()->route('recuperar_password')
            ->with('recuperacion_codigo_error', true);
    }

    public function formularioRestablecer(): View|RedirectResponse
    {
        $pase = session('recuperacion.pase');
        if (! is_array($pase) || (int) ($pase['vence'] ?? 0) <= now()->timestamp) {
            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'pase');
        }

        $recuperacion = DB::table('recuperacion_contrasena')
            ->where('id_recuperacion', $pase['recuperacion_id'] ?? 0)
            ->where('proposito', 'recuperar')
            ->where('usado', true)
            ->where('fecha_expiracion', '>', now())
            ->first();
        if (! $recuperacion) {
            session()->forget('recuperacion.pase');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'pase');
        }

        $usuario = Usuario::find($recuperacion->id_usuario);
        if (! $usuario || ! $usuario->estaActivo() || $usuario->estaBloqueado() || $usuario->estaInactivo()) {
            session()->forget('recuperacion.pase');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'pase');
        }

        return view('restablecer_password', [
            'pase' => $pase['valor'],
            'email' => (string) session('recuperacion.email', ''),
        ]);
    }

    public function restablecerContrasena(RestablecerContrasenaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $pase = $request->session()->get('recuperacion.pase');
        if (! is_array($pase)
            || (int) ($pase['vence'] ?? 0) <= now()->timestamp
            || ! hash_equals((string) ($pase['hash'] ?? ''), hash('sha256', $datos['pase']))) {
            $request->session()->forget('recuperacion.pase');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'pase');
        }

        $actualizada = DB::transaction(function () use ($pase, $datos): bool {
            $recuperacion = DB::table('recuperacion_contrasena')
                ->where('id_recuperacion', $pase['recuperacion_id'])
                ->where('proposito', 'recuperar')
                ->where('usado', true)
                ->where('fecha_expiracion', '>', now())
                ->lockForUpdate()
                ->first();
            if (! $recuperacion) {
                return false;
            }

            $usuario = Usuario::where('id_usuario', $recuperacion->id_usuario)->lockForUpdate()->first();
            if (! $usuario || ! $usuario->estaActivo() || $usuario->estaBloqueado() || $usuario->estaInactivo()) {
                return false;
            }

            $usuario->update(['contrasena_hash' => Hash::make($datos['password'])]);

            return true;
        });

        if (! $actualizada) {
            $request->session()->forget('recuperacion.pase');

            return redirect()->route('recuperar_password')
                ->with('recuperacion_aviso', 'pase');
        }

        $request->session()->forget([
            'recuperacion.pase',
            'recuperacion.paso',
            'recuperacion.email',
            'recuperacion.reintentar_en',
            'recuperacion.intentos_codigo',
            'recuperacion.envios_restantes',
        ]);

        return redirect()->route('recuperar_password')
            ->with('contrasena_actualizada', true);
    }

    private function recuperacionEnviosKey(string $email): string
    {
        return 'recuperacion:envios:'.hash('sha256', mb_strtolower(trim($email)));
    }

    private function recuperacionEsperaKey(string $email): string
    {
        return 'recuperacion:espera:'.hash('sha256', mb_strtolower(trim($email)));
    }

    private function recuperacionCodigoKey(string $email): string
    {
        return 'recuperacion:codigo:'.hash('sha256', mb_strtolower(trim($email)));
    }
}

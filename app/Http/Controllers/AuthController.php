<?php

namespace App\Http\Controllers;

use App\Actions\RegistrarDonadorPublico;
use App\Http\Requests\RestablecerContrasenaRequest;
use App\Mail\RecuperacionPasswordMail;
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
        $rol = in_array((string) $request->query('rol'), ['voluntario', 'donador'], true)
            ? (string) $request->query('rol')
            : null;

        return view('registro', ['rolInicial' => $rol]);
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
            return back()->withInput()->withErrors(['rol' => 'El tipo de cuenta seleccionado no es válido.']);
        }

        if ($rol === 'donador') {
            return $this->crearCuentaDonador($request);
        }

        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email')],
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/\d/'],
            'password_confirm' => ['required', 'same:password'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before:today'],
            'telefono_contacto' => ['nullable', 'string', 'max:20'],
            'zona_asignada' => ['required', Rule::in(['san_martin', 'tlaxcala'])],
        ]);

        $rolVoluntario = DB::table('roles')->where('slug', 'voluntario')->value('id_rol');
        if ($rolVoluntario === null) {
            return back()->withInput($request->only(
                'nombre',
                'apellido',
                'email',
                'fecha_nacimiento',
                'telefono_contacto',
                'zona_asignada'
            ))
                ->withErrors(['email' => 'No se pudo solicitar el acceso. El rol Voluntario no está configurado.']);
        }

        $usuario = DB::transaction(function () use ($datos, $rolVoluntario): Usuario {
            $usuario = Usuario::create([
                'id_rol' => $rolVoluntario,
                'nombre' => trim($datos['nombre']),
                'apellido' => trim($datos['apellido']),
                'email' => $datos['email'],
                'contrasena_hash' => Hash::make($datos['password']),
                'estatus' => Usuario::ESTATUS_PENDIENTE,
                'intentos_fallidos' => 0,
            ]);

            DB::table('voluntarios')->insert([
                'id_usuario' => $usuario->id_usuario,
                'telefono_contacto' => $datos['telefono_contacto'] ?? null,
                'fecha_nacimiento' => $datos['fecha_nacimiento'],
                'zona_asignada' => $datos['zona_asignada'],
                'disponibilidad' => 'bajo_demanda',
                'activo' => false,
                'fecha_ingreso' => null,
            ]);

            return $usuario;
        });

        $directivos = DB::table('usuarios')
            ->whereIn('id_rol', function ($query): void {
                $query->select('id_rol')
                    ->from('roles')
                    ->where('slug', 'directiva');
            })
            ->pluck('id_usuario');
        app(NotificacionService::class)->notificarUsuarios(
            $directivos,
            'sistema',
            'Nueva solicitud de voluntariado',
            'La solicitud de '.trim($usuario->nombre.' '.$usuario->apellido).' está pendiente de aprobación.'
        );

        return redirect()->route('registro')->with('success', 'Tu solicitud fue enviada correctamente. Un administrador revisará tu acceso.');
    }

    private function crearCuentaDonador(Request $request): RedirectResponse
    {
        $tipo = $request->input('tipo_persona');
        $curp = strtoupper(trim((string) $request->input('curp'))) ?: null;
        $rfc = strtoupper(trim((string) $request->input('rfc'))) ?: null;
        $request->merge([
            'tipo_persona' => $tipo,
            'curp' => $curp,
            'rfc' => $rfc,
        ]);

        $datos = $request->validate([
            'tipo_persona' => ['required', Rule::in(['fisica', 'moral', 'grupo'])],
            'nombre' => [Rule::requiredIf($tipo === 'fisica'), 'nullable', 'string', 'min:2', 'max:100'],
            'apellido' => [Rule::requiredIf($tipo === 'fisica'), 'nullable', 'string', 'min:2', 'max:100'],
            'curp' => ['nullable', 'string', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[A-Z0-9][0-9]$/', Rule::unique('donadores_fisicos', 'curp')],
            'fecha_nacimiento' => [Rule::requiredIf($tipo === 'fisica'), 'nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'razon_social' => [Rule::requiredIf($tipo === 'moral'), 'nullable', 'string', 'min:3', 'max:200'],
            'rfc' => ['nullable', 'string', 'regex:/^[A-Z&Ñ]{3}[0-9]{6}[A-Z0-9]{3}$/u', Rule::unique('donadores_morales', 'rfc')],
            'representante_legal' => ['nullable', 'string', 'max:150'],
            'giro_comercial' => ['nullable', 'string', 'max:150'],
            'nombre_grupo' => [Rule::requiredIf($tipo === 'grupo'), 'nullable', 'string', 'min:2', 'max:150'],
            'representante' => ['nullable', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('usuarios', 'email'), Rule::unique('donadores', 'email')],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^(?=(?:\D*\d){10}\D*$)[0-9()+\-\s]+$/'],
            'password' => ['required', 'string', 'min:8', 'regex:/[A-Z]/', 'regex:/\d/'],
            'password_confirm' => ['required', 'same:password'],
        ], [
            'tipo_persona.in' => 'El tipo de donador seleccionado no es válido.',
            'curp.regex' => 'La CURP debe tener 18 caracteres y un formato válido.',
            'curp.unique' => 'La CURP ya está registrada.',
            'rfc.regex' => 'El RFC debe tener 12 caracteres y un formato válido.',
            'rfc.unique' => 'El RFC ya está registrado.',
            'email.unique' => 'Este correo ya está registrado.',
            'telefono.regex' => 'El teléfono debe contener 10 dígitos.',
        ]);

        $idRol = DB::table('roles')->where('slug', 'donador')->value('id_rol');
        if ($idRol === null) {
            return back()->withInput()->withErrors(['email' => 'No se pudo solicitar el acceso. El rol Donador no está configurado.']);
        }

        $usuario = app(RegistrarDonadorPublico::class)->ejecutar($datos, (int) $idRol);

        $directivos = DB::table('usuarios')
            ->whereIn('id_rol', function ($query): void {
                $query->select('id_rol')->from('roles')->where('slug', 'directiva');
            })
            ->pluck('id_usuario');
        app(NotificacionService::class)->notificarUsuarios(
            $directivos,
            'sistema',
            'Nueva solicitud de donador',
            'La solicitud de '.trim($usuario->nombre.' '.$usuario->apellido).' está pendiente de aprobación.'
        );

        return redirect()->route('registro')->with('success', 'Tu solicitud fue enviada correctamente. Un administrador revisará tu acceso.');
    }

    public function recuperarPassword(): View
    {
        return view('recuperar_password');
    }

    public function solicitarRecuperacion(Request $request): RedirectResponse
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $datos = $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ]);
        $usuario = Usuario::where('email', $datos['email'])->first();

        $redirect = redirect()->route('recuperar_password')
            ->with('success', 'Si el correo está asociado a una cuenta activa, te enviamos un enlace para restablecer tu contraseña (válido por 60 minutos).');

        if ($usuario && $usuario->estatus === Usuario::ESTATUS_ACTIVO) {
            $token = bin2hex(random_bytes(32));
            DB::transaction(function () use ($usuario, $token): void {
                DB::table('recuperacion_contrasena')
                    ->where('id_usuario', $usuario->id_usuario)
                    ->where('usado', false)
                    ->update(['usado' => true]);
                DB::table('recuperacion_contrasena')->insert([
                    'id_usuario' => $usuario->id_usuario,
                    'token' => $token,
                    'fecha_solicitud' => now(),
                    'fecha_expiracion' => now()->addMinutes(60),
                    'usado' => false,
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
                    $token
                ));
            } catch (Throwable $exception) {
                Log::error('No se pudo enviar el correo de recuperación de contraseña.', [
                    'id_usuario' => (int) $usuario->id_usuario,
                    'exception' => $exception,
                ]);
            }
        }

        return $redirect->with('email_enviado', $datos['email']);
    }

    public function formularioRestablecer(string $token): View|RedirectResponse
    {
        if (! $this->tokenRecuperacionValido($token)) {
            return redirect()->route('recuperar_password')
                ->withErrors(['token' => 'El enlace de recuperación no es válido o ya expiró.']);
        }

        return view('restablecer_password', compact('token'));
    }

    public function restablecerContrasena(RestablecerContrasenaRequest $request, string $token): RedirectResponse
    {
        $datos = $request->validated();
        $actualizada = DB::transaction(function () use ($token, $datos): bool {
            $recuperacion = DB::table('recuperacion_contrasena')
                ->where('token', $token)
                ->where('usado', false)
                ->where('fecha_expiracion', '>', now())
                ->lockForUpdate()
                ->first();

            if (! $recuperacion) {
                return false;
            }

            Usuario::where('id_usuario', $recuperacion->id_usuario)
                ->update(['contrasena_hash' => Hash::make($datos['password'])]);

            DB::table('recuperacion_contrasena')
                ->where('id_usuario', $recuperacion->id_usuario)
                ->where('usado', false)
                ->update(['usado' => true]);

            return true;
        });

        if (! $actualizada) {
            return redirect()->route('recuperar_password')
                ->withErrors(['token' => 'El enlace de recuperación no es válido o ya expiró.']);
        }

        return redirect()->route('login')->with('success', 'La contraseña se actualizó correctamente. Ya puedes iniciar sesión.');
    }

    private function tokenRecuperacionValido(string $token): bool
    {
        return DB::table('recuperacion_contrasena')
            ->where('token', $token)
            ->where('usado', false)
            ->where('fecha_expiracion', '>', now())
            ->exists();
    }
}

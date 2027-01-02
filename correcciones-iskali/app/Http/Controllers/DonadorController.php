<?php

namespace App\Http\Controllers;

use App\Http\Requests\DonadorRequest;
use App\Models\Donador;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use App\Mail\InvitacionDonadorMail;
use App\Models\Usuario;
use App\Models\Rol;
use Carbon\Carbon;

class DonadorController extends Controller
{
    public function __construct()
    {
        $this->middleware('permiso:donadores,ver')->only('index');
        $this->middleware('permiso:donadores,crear')->only('create', 'store');
        $this->middleware('permiso:donadores,editar')->only('edit', 'update', 'cambiarActivo');
        $this->middleware('permiso:donadores,eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $consulta = DB::table('donadores as d')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
            ->leftJoin('niveles_gamificacion as ng', 'ng.id_nivel', '=', 'd.id_nivel')
            ->select(
                'd.id_donador',
                'd.id_usuario',
                'd.tipo_donante',
                'd.email',
                'd.telefono',
                'd.puntos_acumulados',
                'd.activo',
                'd.created_at',
                'ng.nombre as nivel',
                'df.nombre',
                'df.apellido',
                'dm.razon_social',
                'dg.nombre_grupo',
                DB::raw("CASE WHEN df.id_donador IS NOT NULL THEN 'fisica' WHEN dm.id_donador IS NOT NULL THEN 'moral' WHEN dg.id_donador IS NOT NULL THEN 'grupo' ELSE d.tipo_donante END AS tipo_persona"),
                DB::raw("CASE WHEN df.id_donador IS NOT NULL THEN CONCAT_WS(' ', df.nombre, df.apellido) WHEN dm.id_donador IS NOT NULL THEN dm.razon_social WHEN dg.id_donador IS NOT NULL THEN dg.nombre_grupo ELSE 'Anónimo' END AS nombre_completo")
            );

        if ($request->filled('buscar')) {
            $buscar = mb_strtolower(trim((string) $request->input('buscar')));
            $consulta->where(function ($q) use ($buscar): void {
                $q->whereRaw('LOWER(d.email) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(df.nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(df.apellido) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(dm.razon_social) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(dg.nombre_grupo) LIKE ?', ['%'.$buscar.'%']);
            });
        }
        if ($request->filled('tipo')) {
            $tipo = (string) $request->input('tipo');
            $consulta->when($tipo === 'fisica', fn ($q) => $q->whereNotNull('df.id_donador'))
                ->when($tipo === 'moral', fn ($q) => $q->whereNotNull('dm.id_donador'))
                ->when($tipo === 'grupo', fn ($q) => $q->whereNotNull('dg.id_donador'))
                ->when($tipo === 'anonimo', fn ($q) => $q->where('d.tipo_donante', 'anonimo'));
        }
        if ($request->filled('activo')) {
            $consulta->where('d.activo', (string) $request->input('activo') === '1');
        }

        $donadores = $consulta->orderByDesc('d.id_donador')->paginate(15)->withQueryString();

        $conteos = DB::table('donadores as d')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw('SUM(CASE WHEN d.activo = 1 THEN 1 ELSE 0 END) as activos')
            ->selectRaw('SUM(CASE WHEN df.id_donador IS NOT NULL THEN 1 ELSE 0 END) as fisicos')
            ->selectRaw('SUM(CASE WHEN dm.id_donador IS NOT NULL THEN 1 ELSE 0 END) as morales')
            ->selectRaw('SUM(CASE WHEN dg.id_donador IS NOT NULL THEN 1 ELSE 0 END) as grupos')
            ->selectRaw("SUM(CASE WHEN d.tipo_donante = 'anonimo' THEN 1 ELSE 0 END) as anonimos")
            ->first();

        $datos = [
            'donadores' => $donadores,
            'totalDonadores' => (int) $conteos->total,
            'donadoresActivos' => (int) $conteos->activos,
            'donadoresInactivos' => (int) $conteos->total - (int) $conteos->activos,
            'donadoresFisicos' => (int) $conteos->fisicos,
            'donadoresMorales' => (int) $conteos->morales,
            'donadoresGrupos' => (int) $conteos->grupos,
            'donadoresAnonimos' => (int) $conteos->anonimos,
        ];
        return auth()->check() && auth()->user()->esRol('superadmin')
            ? view('panel.donadores.index', $datos)
            : view('donadores', $datos);
    }

    public function show(string $donador)
    {
        $registro = Donador::with(['fisico', 'moral', 'grupo', 'nivel'])->findOrFail($donador);
        $historico = DB::table('donaciones as d')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->where('d.id_donador', $registro->id_donador)
            ->orderByDesc('d.id_donacion')
            ->get([
                'd.id_donacion', 'd.estado', 'd.fecha_recepcion',
                'de.cantidad', 'tb.nombre as producto', 'c.nombre as campana',
            ]);
        $nombre = $registro->fisico
            ? trim($registro->fisico->nombre.' '.$registro->fisico->apellido)
            : ($registro->moral?->razon_social ?? ($registro->grupo?->nombre_grupo ?? 'Donador anónimo'));

        return view('panel.donadores.detalle', [
            'donador' => $registro,
            'nombre' => $nombre,
            'historico' => $historico,
        ]);
    }

    public function create()
    {
        return auth()->check() && auth()->user()->esRol('superadmin')
            ? view('panel.donadores.crear')
            : view('donadores_nuevo');
    }

    public function store(DonadorRequest $request)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($request, $datos): void {
            $campos = [
                'tipo_donante' => $this->tipoDonante($datos['tipo_persona']),
                'email' => $datos['email'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'puntos_acumulados' => $datos['puntos_acumulados'] ?? 0,
                'activo' => $request->boolean('activo'),
            ];
            if (Schema::hasColumn('donadores', 'id_nivel')) {
                $campos['id_nivel'] = $this->nivelParaPuntos((int) ($datos['puntos_acumulados'] ?? 0));
            }
            $donador = Donador::create($campos);

            $this->guardarSubtipo($donador, $datos);
        });

        return redirect()->route('donadores.index')->with('success', 'Donador registrado correctamente.');
    }

    public function edit(string $donador)
    {
        $datos = [
            'donador' => Donador::with(['fisico', 'moral', 'grupo'])->findOrFail($donador),
        ];
        return auth()->check() && auth()->user()->esRol('superadmin')
            ? view('panel.donadores.editar', $datos)
            : view('donadores_editar', $datos);
    }

    public function update(DonadorRequest $request, string $donador)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($request, $datos, $donador): void {
            $registro = Donador::lockForUpdate()->findOrFail($donador);
            $campos = [
                'tipo_donante' => $this->tipoDonante($datos['tipo_persona']),
                'email' => $datos['email'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'puntos_acumulados' => $datos['puntos_acumulados'] ?? 0,
                'activo' => $request->boolean('activo'),
            ];
            if (Schema::hasColumn('donadores', 'id_nivel')) {
                $campos['id_nivel'] = $this->nivelParaPuntos((int) ($datos['puntos_acumulados'] ?? 0));
            }
            $registro->update($campos);

            $registro->fisico()->delete();
            $registro->moral()->delete();
            $registro->grupo()->delete();
            $this->guardarSubtipo($registro, $datos);
        });

        return redirect()->route('donadores.index')->with('success', 'Donador actualizado correctamente.');
    }

    public function cambiarActivo(string $donador)
    {
        $registro = Donador::findOrFail($donador);
        $activo = !$registro->activo;
        $registro->update(['activo' => $activo]);

        return back()->with('success', $activo ? 'Donador activado.' : 'Donador desactivado.');
    }

    public function destroy(string $donador)
    {
        $registro = Donador::findOrFail($donador);
        if (DB::table('donaciones')->where('id_donador', $registro->id_donador)->exists()) {
            $registro->update(['activo' => false]);
            return redirect()->route('donadores.index')->with(
                'success',
                'El donador tiene donaciones y se desactivó en lugar de eliminarlo.'
            );
        }
        try {
            DB::transaction(function () use ($donador): void {
                $registro = Donador::lockForUpdate()->findOrFail($donador);
                $registro->fisico()->delete();
                $registro->moral()->delete();
                $registro->grupo()->delete();
                $registro->delete();
            });
        } catch (QueryException $exception) {
            Log::error('No se pudo eliminar el donador.', [
                'id_donador' => $donador,
                'exception' => $exception,
            ]);

            return redirect()->route('donadores.index')
                ->with('error', 'No se pudo eliminar el donador porque tiene registros relacionados.');
        }

        return redirect()->route('donadores.index')->with('success', 'Donador eliminado correctamente.');
    }

    public function enviarInvitacion(Request $request, string $donador)
    {
        $registro = Donador::findOrFail($donador);
        if ($registro->id_usuario) {
            return back()->with('error', 'Este donador ya tiene una cuenta.');
        }
        if (! $registro->email) {
            return back()->with('error', 'Este donador no tiene correo para enviarle la invitación.');
        }
        if (DB::table('invitaciones')->where('id_donador', $registro->id_donador)
            ->whereNull('usado_en')->where('expira_en', '>', now())->exists()) {
            return back()->with('error', 'Ya existe una invitación activa para este donador.');
        }

        $token = Str::random(64);
        DB::table('invitaciones')->insert([
            'id_donador' => $registro->id_donador,
            'token_hash' => hash('sha256', $token),
            'enviado_en' => now(),
            'expira_en' => now()->addDays(7),
            'id_usuario_emisor' => auth()->id(),
        ]);

        Mail::to($registro->email)->send(new InvitacionDonadorMail(
            route('donador.invitacion', ['token' => $token])
        ));

        return back()->with('success', 'Invitación enviada por correo.');
    }

    public function invitacion(string $token)
    {
        $hash = hash('sha256', $token);
        $invitacion = DB::table('invitaciones')->where('token_hash', $hash)->first();
        abort_unless($invitacion, 404);
        abort_if($invitacion->usado_en !== null, 410);
        abort_if(Carbon::parse($invitacion->expira_en)->isPast(), 410);

        $donador = DB::table('donadores')->where('id_donador', $invitacion->id_donador)->first();
        abort_unless($donador, 404);

        $nombre = DB::table('donadores_fisicos')->where('id_donador', $donador->id_donador)->value('nombre');
        if (! $nombre) {
            $nombre = DB::table('donadores_morales')->where('id_donador', $donador->id_donador)->value('razon_social');
        }
        if (! $nombre) {
            $nombre = DB::table('donadores_grupos')->where('id_donador', $donador->id_donador)->value('nombre_grupo');
        }

        return view('publico-invitacion-donador', [
            'token' => $token,
            'email' => $donador->email,
            'nombre' => $nombre ?: '',
        ]);
    }

    public function aceptarInvitacion(Request $request, string $token)
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'min:2', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'regex:/^(?=.*[A-Z])(?=.*\d).{8,}$/'],
            'confirmar_password' => ['required', 'same:password'],
            'acepto' => ['accepted'],
        ], [
            'password.regex' => 'La contraseña debe tener al menos 8 caracteres, una mayúscula y un número.',
            'confirmar_password.same' => 'Las contraseñas no coinciden.',
            'acepto.accepted' => 'Acepta el aviso de privacidad.',
        ]);

        $hash = hash('sha256', $token);
        try {
            DB::transaction(function () use ($hash, $datos): void {
            $invitacion = DB::table('invitaciones')->where('token_hash', $hash)->lockForUpdate()->first();
            if (! $invitacion || $invitacion->usado_en !== null || Carbon::parse($invitacion->expira_en)->isPast()) {
                throw new \RuntimeException('La invitación ya fue usada o venció.');
            }

            $donador = DB::table('donadores')->where('id_donador', $invitacion->id_donador)->lockForUpdate()->first();
            if (! $donador || $donador->id_usuario) {
                throw new \RuntimeException('Este donador ya tiene una cuenta.');
            }

            $rol = DB::table('roles')->where('slug', 'donador')->first();
            if (! $rol) {
                throw new \RuntimeException('Falta configurar el rol Donador.');
            }

            $partes = preg_split('/\s+/', trim($datos['nombre']), 2);
            $nombre = $partes[0] ?? $datos['nombre'];
            $apellido = $partes[1] ?? '';
            $usuario = Usuario::create([
                'id_rol' => $rol->id_rol,
                'nombre' => $nombre,
                'apellido' => $apellido,
                'email' => $donador->email,
                'contrasena_hash' => Hash::make($datos['password']),
                'estatus' => Usuario::ESTATUS_ACTIVO,
                'intentos_fallidos' => 0,
            ]);

            DB::table('donadores')->where('id_donador', $donador->id_donador)->update([
                'id_usuario' => $usuario->id_usuario,
                'activo' => true,
                'email' => $donador->email,
            ]);
            if (Schema::hasColumn('donadores', 'nombre_cambiado_en')) {
                DB::table('donadores')->where('id_donador', $donador->id_donador)->update([
                    'nombre_cambiado_en' => now(),
                ]);
            }
            if (DB::table('donadores_fisicos')->where('id_donador', $donador->id_donador)->exists()) {
                DB::table('donadores_fisicos')->where('id_donador', $donador->id_donador)->update([
                    'nombre' => $nombre,
                    'apellido' => $apellido,
                ]);
            } elseif (DB::table('donadores_morales')->where('id_donador', $donador->id_donador)->exists()) {
                DB::table('donadores_morales')->where('id_donador', $donador->id_donador)->update([
                    'razon_social' => $datos['nombre'],
                ]);
            } elseif (DB::table('donadores_grupos')->where('id_donador', $donador->id_donador)->exists()) {
                DB::table('donadores_grupos')->where('id_donador', $donador->id_donador)->update([
                    'nombre_grupo' => $datos['nombre'],
                ]);
            }
            DB::table('invitaciones')->where('id_invitacion', $invitacion->id_invitacion)->update([
                'usado_en' => now(),
            ]);
            });
        } catch (\RuntimeException $exception) {
            return back()->withInput()->withErrors(['invitacion' => $exception->getMessage()]);
        }

        return redirect()->route('login')->with('success', 'Tu cuenta quedó creada. Ya puedes iniciar sesión.');
    }

    private function nivelParaPuntos(int $puntos): ?int
    {
        if (! Schema::hasTable('niveles_gamificacion')) {
            return null;
        }
        $nivel = DB::table('niveles_gamificacion')
            ->where('puntos_minimos', '<=', $puntos)
            ->orderByDesc('puntos_minimos')
            ->first(['id_nivel']);
        return $nivel ? (int) $nivel->id_nivel : null;
    }

    private function tipoDonante(string $tipoPersona): string
    {
        return match ($tipoPersona) {
            'fisica' => 'persona',
            'moral' => 'organizacion',
            'grupo' => 'grupo',
            'anonimo' => 'anonimo',
        };
    }

    private function guardarSubtipo(Donador $donador, array $datos): void
    {
        match ($datos['tipo_persona']) {
            'fisica' => $donador->fisico()->create([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'curp' => $datos['curp'] ?? null,
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            ]),
            'moral' => $donador->moral()->create([
                'razon_social' => $datos['razon_social'],
                'rfc' => $datos['rfc'] ?? null,
                'representante_legal' => $datos['representante_legal'] ?? null,
                'giro_comercial' => $datos['giro_comercial'] ?? null,
            ]),
            'grupo' => $donador->grupo()->create([
                'nombre_grupo' => $datos['nombre_grupo'],
                'representante' => $datos['representante'] ?? null,
            ]),
            'anonimo' => null,
        };
    }
}

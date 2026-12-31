<?php

namespace App\Http\Controllers;

use App\Http\Requests\UsuarioRequest;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Voluntario;
use App\Models\Donador;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\Schema;

class UsuarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('permiso:usuarios,ver')->only('index');
        $this->middleware('permiso:usuarios,crear')->only('create', 'store');
        $this->middleware('permiso:usuarios,editar')->only('edit', 'update');
        $this->middleware('permiso:usuarios,eliminar')->only('destroy');
    }

    public function index(?Request $request = null)
    {
        $request = $request ?? request();
        $consulta = DB::table('usuarios as u')
            ->leftJoin('roles as r', 'u.id_rol', '=', 'r.id_rol');

        if (Schema::hasTable('voluntarios') && Schema::hasColumn('voluntarios', 'fecha_nacimiento')) {
            $consulta->leftJoin('voluntarios as v', 'v.id_usuario', '=', 'u.id_usuario');
        }
        if (Schema::hasTable('permisos_tutor')) {
            $consulta->leftJoin('permisos_tutor as pt', 'pt.id_voluntario', '=', 'v.id_voluntario');
        }

        $consulta
            ->select(
                'u.id_usuario',
                'u.id_rol',
                'u.nombre',
                'u.apellido',
                'u.email',
                'u.estatus',
                'u.sede',
                'u.intentos_fallidos',
                'u.fecha_bloqueo_temporal',
                'u.ultimo_acceso',
                'u.created_at',
                'r.nombre as rol',
                'r.slug as rol_slug',
            );

        if (Schema::hasTable('voluntarios') && Schema::hasColumn('voluntarios', 'fecha_nacimiento')) {
            $consulta->addSelect([
                'v.fecha_nacimiento',
                'v.tutor_nombre',
                'v.tutor_telefono',
            ]);
        }
        if (Schema::hasTable('permisos_tutor')) {
            $consulta->addSelect([
                'pt.id_permiso_tutor',
                'pt.archivo_ruta',
                'pt.estado as permiso_tutor_estado',
            ]);
        }

        if ($request->filled('buscar')) {
            $busqueda = mb_strtolower(trim((string) $request->input('buscar')));
            $consulta->where(function ($q) use ($busqueda): void {
                $q->whereRaw('LOWER(u.nombre) LIKE ?', ['%'.$busqueda.'%'])
                    ->orWhereRaw('LOWER(u.apellido) LIKE ?', ['%'.$busqueda.'%'])
                    ->orWhereRaw('LOWER(u.email) LIKE ?', ['%'.$busqueda.'%'])
                    ->orWhereRaw('LOWER(r.nombre) LIKE ?', ['%'.$busqueda.'%']);
            });
        }

        if ($request->filled('estatus')) {
            $consulta->where('u.estatus', strtoupper((string) $request->input('estatus')));
        }

        $conteos = DB::table('usuarios')
            ->selectRaw('COUNT(*) total')
            ->selectRaw("SUM(estatus = 'ACTIVO') activos")
            ->selectRaw("SUM(estatus = 'PENDIENTE') pendientes")
            ->selectRaw("SUM(estatus = 'BLOQUEADO') bloqueados")
            ->selectRaw("SUM(estatus = 'INACTIVO') inactivos")
            ->first();

        $usuarios = $consulta
            ->orderBy('u.id_usuario')
            ->paginate(15)
            ->withQueryString();

        $datos = [
            'usuarios' => $usuarios,
            'roles' => Rol::orderBy('nombre')->get(),
            'totalUsuarios' => (int) ($conteos->total ?? 0),
            'usuariosActivos' => (int) ($conteos->activos ?? 0),
            'usuariosPendientes' => (int) ($conteos->pendientes ?? 0),
            'usuariosBloqueados' => (int) ($conteos->bloqueados ?? 0),
            'usuariosInactivos' => (int) ($conteos->inactivos ?? 0),
        ];

        if (auth()->user()->esRol('superadmin') || auth()->user()->esRol('directiva')) {
            return view('panel.usuarios.index', $datos);
        }

        $datos['usuarios'] = $usuarios->getCollection()->map(fn ($u) => (object) $u);
        return view('usuarios', $datos);
    }

    public function create()
    {
        $datos = ['roles' => Rol::orderBy('nombre')->get()];
        return auth()->user()->esRol('superadmin') || auth()->user()->esRol('directiva')
            ? view('panel.usuarios.crear', $datos)
            : view('usuarios_nuevo', $datos);
    }

    public function store(UsuarioRequest $request)
    {
        $datos = $request->validated();
        $rol = Rol::findOrFail((int) $datos['id_rol']);
        if (! auth()->user()->esRol('superadmin') && $rol->slug === 'superadmin') {
            return back()->withInput()->withErrors(['id_rol' => 'Solo SuperAdmin puede asignar el rol SuperAdmin.']);
        }

        DB::transaction(function () use ($datos): void {
            $usuario = Usuario::create([
                'id_rol' => $datos['id_rol'],
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'email' => $datos['email'],
                'contrasena_hash' => Hash::make($datos['password']),
                'estatus' => $datos['estatus'],
                'sede' => $datos['sede'] ?? null,
                'intentos_fallidos' => 0,
            ]);

            $this->provisionarPerfilVoluntario($usuario, (int) $datos['id_rol']);
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuario creado correctamente.');
    }

    public function edit(string $usuario)
    {
        $datos = [
            'usuario' => Usuario::findOrFail($usuario),
            'roles' => Rol::orderBy('nombre')->get(),
        ];
        return auth()->user()->esRol('superadmin') || auth()->user()->esRol('directiva')
            ? view('panel.usuarios.editar', $datos)
            : view('usuarios_editar', $datos);
    }

    public function update(UsuarioRequest $request, string $usuario)
    {
        $usuario = Usuario::findOrFail($usuario);
        $datos = $request->validated();
        $rolNuevo = Rol::findOrFail((int) $datos['id_rol']);

        if ((int) $usuario->getKey() === (int) auth()->id()) {
            if ((int) $usuario->id_rol !== (int) $datos['id_rol']) {
                return back()->withInput()->withErrors(['id_rol' => 'No puedes quitarte tu propio rol.']);
            }
            if (in_array($datos['estatus'], [Usuario::ESTATUS_BLOQUEADO, Usuario::ESTATUS_INACTIVO], true)) {
                return back()->withInput()->withErrors(['estatus' => 'No puedes bloquear ni desactivar tu propia cuenta.']);
            }
        }

        if (! auth()->user()->esRol('superadmin') && $rolNuevo->slug === 'superadmin') {
            return back()->withInput()->withErrors(['id_rol' => 'Solo SuperAdmin puede asignar el rol SuperAdmin.']);
        }

        $this->asegurarSuperAdminActivo($usuario, $rolNuevo, $datos['estatus']);

        $actualizacion = [
            'id_rol' => $datos['id_rol'],
            'nombre' => $datos['nombre'],
            'apellido' => $datos['apellido'],
            'email' => $datos['email'],
            'estatus' => $datos['estatus'],
            'sede' => $datos['sede'] ?? null,
        ];

        if (! empty($datos['password'])) {
            $actualizacion['contrasena_hash'] = Hash::make($datos['password']);
        }

        DB::transaction(function () use ($usuario, $actualizacion, $datos): void {
            $usuario->update($actualizacion);
            $this->provisionarPerfilVoluntario($usuario, (int) $datos['id_rol']);
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuario actualizado correctamente.');
    }

    public function destroy(string $usuario)
    {
        $usuario = Usuario::findOrFail($usuario);

        if ((int) $usuario->getKey() === (int) auth()->id()) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes eliminar tu propia cuenta.');
        }

        if ($usuario->esRol('superadmin') && $usuario->estatus === Usuario::ESTATUS_ACTIVO) {
            $otrosActivos = Usuario::query()
                ->where('estatus', Usuario::ESTATUS_ACTIVO)
                ->where('id_usuario', '!=', $usuario->id_usuario)
                ->whereHas('rol', fn ($q) => $q->where('slug', 'superadmin'))
                ->exists();
            if (! $otrosActivos) {
                return redirect()->route('usuarios.index')->with('error', 'Debe quedar al menos un SuperAdmin activo.');
            }
        }

        try {
            $logico = DB::transaction(function () use ($usuario): bool {
                $idUsuario = $usuario->getKey();

                if ($this->tieneDatosCriticos($idUsuario)) {
                    $usuario->update(['estatus' => Usuario::ESTATUS_INACTIVO]);
                    DB::table('voluntarios')->where('id_usuario', $idUsuario)->update(['activo' => false]);
                    DB::table('donadores')->where('id_usuario', $idUsuario)->update(['activo' => false]);

                    return true;
                }

                $idsVoluntario = DB::table('voluntarios')
                    ->where('id_usuario', $idUsuario)
                    ->pluck('id_voluntario');

                if ($idsVoluntario->isNotEmpty()) {
                    DB::table('asignaciones_voluntario')->whereIn('id_voluntario', $idsVoluntario)->delete();
                    DB::table('asistencia_voluntarios')->whereIn('id_voluntario', $idsVoluntario)->delete();
                    DB::table('voluntarios')->whereIn('id_voluntario', $idsVoluntario)->delete();
                }

                DB::table('notificaciones')->where('id_usuario', $idUsuario)->delete();
                DB::table('historial_accesos')->where('id_usuario', $idUsuario)->delete();
                DB::table('recuperacion_contrasena')->where('id_usuario', $idUsuario)->delete();
                $usuario->delete();

                return false;
            });
        } catch (QueryException $exception) {
            Log::error('No se pudo eliminar el usuario.', [
                'id_usuario' => $usuario->getKey(),
                'exception' => $exception,
            ]);

            return redirect()->route('usuarios.index')
                ->with('error', 'No se pudo eliminar el usuario porque existen registros relacionados.');
        }

        return redirect()->route('usuarios.index')->with(
            'success',
            $logico
                ? 'El usuario tiene datos críticos y se desactivó en lugar de eliminarlo.'
                : 'Usuario eliminado correctamente.'
        );
    }

    public function desbloquear(string $usuario)
    {
        $registro = Usuario::findOrFail($usuario);
        if ((int) $registro->getKey() === (int) auth()->id()) {
            return redirect()->route('usuarios.index')->with('error', 'No puedes desbloquear ni bloquear tu propia cuenta.');
        }
        Usuario::whereKey($usuario)->where('estatus', Usuario::ESTATUS_BLOQUEADO)->update([
            'estatus' => Usuario::ESTATUS_ACTIVO,
            'intentos_fallidos' => 0,
            'fecha_bloqueo_temporal' => null,
        ]);

        return redirect()->route('usuarios.index')->with('success', 'Usuario desbloqueado correctamente.');
    }

    public function aprobar(string $usuario)
    {
        DB::transaction(function () use ($usuario): void {
            $registro = Usuario::findOrFail($usuario);
            if ($registro->estatus !== Usuario::ESTATUS_PENDIENTE) {
                return;
            }

            $perfilMenor = null;
            if (Schema::hasTable('voluntarios') && Schema::hasColumn('voluntarios', 'fecha_nacimiento')) {
                $perfilMenor = DB::table('voluntarios')
                    ->where('id_usuario', $registro->id_usuario)
                    ->whereNotNull('fecha_nacimiento')
                    ->first(['id_voluntario', 'fecha_nacimiento']);
            }

            if ($perfilMenor) {
                $edad = \Carbon\Carbon::parse($perfilMenor->fecha_nacimiento)->age;
                if ($edad < 18) {
                    $permiso = DB::table('permisos_tutor')
                        ->where('id_voluntario', $perfilMenor->id_voluntario)
                        ->orderByDesc('id_permiso_tutor')
                        ->first();
                    if (! $permiso || $permiso->estado !== 'aprobado') {
                        throw ValidationException::withMessages([
                            'permiso_tutor' => 'Primero debe revisarse y aprobarse el permiso del tutor.',
                        ]);
                    }
                }
            }

            $registro->update(['estatus' => Usuario::ESTATUS_ACTIVO]);

            $perfil = Voluntario::query()->where('id_usuario', $registro->id_usuario)->first();
            if ($perfil) {
                $perfil->update([
                    'activo' => true,
                    'fecha_ingreso' => $perfil->fecha_ingreso ?? now()->toDateString(),
                ]);
            } elseif ($registro->esRol('voluntario')) {
                $this->provisionarPerfilVoluntario($registro, (int) $registro->id_rol);
            }

            $perfilDonador = Donador::query()->where('id_usuario', $registro->id_usuario)->first();
            if ($perfilDonador) {
                $perfilDonador->update(['activo' => true]);
            }
        });

        return redirect()->route('usuarios.index')->with('success', 'Usuario aprobado correctamente.');
    }

    public function archivoPermisoTutor(string $usuario)
    {
        $registro = Usuario::findOrFail($usuario);
        $perfil = DB::table('voluntarios')->where('id_usuario', $registro->id_usuario)->first();
        abort_unless($perfil, 404);

        $permiso = DB::table('permisos_tutor')
            ->where('id_voluntario', $perfil->id_voluntario)
            ->orderByDesc('id_permiso_tutor')
            ->first();
        abort_unless($permiso, 404);

        $ruta = (string) $permiso->archivo_ruta;
        abort_unless(
            Storage::disk('local')->exists($ruta)
            && basename($ruta) === basename(str_replace('\\', '/', $ruta)),
            404
        );

        $path = Storage::disk('local')->path($ruta);
        $realPath = realpath($path);
        $root = realpath(storage_path('app/private'));
        abort_unless($realPath !== false && $root !== false && str_starts_with($realPath, $root.DIRECTORY_SEPARATOR), 404);

        return response()->file($realPath, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($realPath).'"',
        ]);
    }

    public function revisarPermisoTutor(Request $request, string $usuario)
    {
        $registro = Usuario::findOrFail($usuario);
        $perfil = DB::table('voluntarios')->where('id_usuario', $registro->id_usuario)->first();
        abort_unless($perfil, 404);

        $permiso = DB::table('permisos_tutor')
            ->where('id_voluntario', $perfil->id_voluntario)
            ->orderByDesc('id_permiso_tutor')
            ->first();
        abort_unless($permiso, 404);

        if ($request->isMethod('post')) {
            $datos = $request->validate([
                'accion' => ['required', 'in:aprobar,rechazar'],
                'motivo_rechazo' => ['required_if:accion,rechazar', 'nullable', 'string', 'max:255'],
            ], [
                'accion.required' => 'Elige qué hacer con el permiso.',
                'motivo_rechazo.required_if' => 'Escribe por qué se rechaza el permiso.',
            ]);

            $estado = $datos['accion'] === 'aprobar' ? 'aprobado' : 'rechazado';
            DB::table('permisos_tutor')->where('id_permiso_tutor', $permiso->id_permiso_tutor)->update([
                'estado' => $estado,
                'motivo_rechazo' => $estado === 'rechazado' ? $datos['motivo_rechazo'] : null,
                'id_usuario_revisor' => auth()->id(),
                'revisado_en' => now(),
            ]);

            return redirect()->route('usuarios.index')->with(
                'success',
                $estado === 'aprobado'
                    ? 'Permiso del tutor aprobado.'
                    : 'Permiso del tutor rechazado.'
            );
        }

        $ruta = (string) $permiso->archivo_ruta;
        $tieneArchivo = Storage::disk('local')->exists($ruta)
            && basename($ruta) === basename(str_replace('\\', '/', $ruta));
        if ($tieneArchivo) {
            $path = Storage::disk('local')->path($ruta);
            $realPath = realpath($path);
            $root = realpath(storage_path('app/private'));
            $tieneArchivo = $realPath !== false && $root !== false && str_starts_with($realPath, $root . DIRECTORY_SEPARATOR);
        }

        return view('panel.usuarios.revisar-permiso', [
            'usuario' => $registro,
            'perfil' => $perfil,
            'permiso' => $permiso,
            'tieneArchivo' => $tieneArchivo,
            'rutaArchivo' => $tieneArchivo ? route('usuarios.permiso-tutor.archivo', $usuario) : null,
        ]);
    }

    private function asegurarSuperAdminActivo(Usuario $usuario, Rol $rolNuevo, string $estatusNuevo): void
    {
        $seraSuperAdminActivo = $rolNuevo->slug === 'superadmin' && $estatusNuevo === Usuario::ESTATUS_ACTIVO;
        if ($seraSuperAdminActivo) {
            return;
        }

        $eraSuperAdminActivo = $usuario->estatus === Usuario::ESTATUS_ACTIVO && $usuario->esRol('superadmin');
        if (! $eraSuperAdminActivo) {
            return;
        }

        $otroSuperAdminActivo = Usuario::query()
            ->where('estatus', Usuario::ESTATUS_ACTIVO)
            ->where('id_usuario', '!=', $usuario->id_usuario)
            ->whereHas('rol', fn ($q) => $q->where('slug', 'superadmin'))
            ->exists();

        if (! $otroSuperAdminActivo) {
            throw ValidationException::withMessages([
                'estatus' => 'Debe quedar al menos un SuperAdmin activo.',
            ]);
        }
    }

    private function tieneDatosCriticos(int|string $idUsuario): bool
    {
        $relaciones = [
            ['campanas', 'id_usuario_creador'],
            ['donaciones', 'id_usuario_registrador'],
            ['beneficiarios', 'id_usuario_registrador'],
            ['entregas', 'id_usuario_responsable'],
            ['avances_campana', 'id_usuario'],
            ['movimientos_inventario', 'id_usuario'],
            ['reconocimientos', 'id_usuario_emisor'],
        ];

        foreach ($relaciones as [$tabla, $columna]) {
            if (DB::table($tabla)->where($columna, $idUsuario)->exists()) {
                return true;
            }
        }

        return DB::table('asistencia_voluntarios as av')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'av.id_voluntario')
            ->where('v.id_usuario', $idUsuario)
            ->where('av.presente', true)
            ->exists();
    }

    private function provisionarPerfilVoluntario(Usuario $usuario, int $idRol): void
    {
        $esVoluntario = Rol::query()
            ->whereKey($idRol)
            ->where('slug', 'voluntario')
            ->exists();

        if (! $esVoluntario) {
            return;
        }

        Voluntario::query()->firstOrCreate(
            ['id_usuario' => $usuario->getKey()],
            [
                'telefono_contacto' => null,
                'zona_asignada' => 'ambas',
                'disponibilidad' => 'bajo_demanda',
                'activo' => true,
                'fecha_ingreso' => now()->toDateString(),
            ]
        );
    }
}

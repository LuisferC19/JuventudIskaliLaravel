<?php

namespace App\Http\Controllers;

use App\Http\Requests\AsignacionVoluntarioRequest;
use App\Services\PuntosService;
use App\Services\VoluntarioWorkflowService;
use DomainException;
use App\Services\TarjetaCumpleanosService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class VoluntarioController extends Controller
{
    public function tarjeta(Request $request, int $voluntario, TarjetaCumpleanosService $tarjetas)
    {
        $perfil = DB::table('voluntarios')->where('id_voluntario', $voluntario)->first();
        abort_if(! $perfil, 404);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            abort_unless(in_array($perfil->zona_asignada, $zonasVisibles, true), 403);
        }

        $datos = $request->validate([
            'variante' => ['nullable', Rule::in(['voluntario', 'directivo'])],
        ]);
        $pdf = $tarjetas->generar($voluntario, $datos['variante'] ?? 'voluntario');

        return response()->stream(
            static fn () => print($pdf),
            200,
            [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="tarjeta-cumpleanos-'.$voluntario.'.pdf"',
            ]
        );
    }
    public function index(Request $request): View
    {
        $zonasVisibles = $request->user()->zonasVisibles();
        $consultaVoluntarios = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->orderBy('u.nombre')
            ->orderBy('u.apellido');
        if ($zonasVisibles !== null) {
            $consultaVoluntarios->whereIn('v.zona_asignada', $zonasVisibles);
        }
        if ($request->filled('buscar')) {
            $buscar = mb_strtolower(trim((string) $request->input('buscar')));
            $consultaVoluntarios->where(function ($q) use ($buscar): void {
                $q->whereRaw('LOWER(u.nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(u.apellido) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(u.email) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(v.telefono_contacto) LIKE ?', ['%'.$buscar.'%']);
            });
        }
        if ($request->filled('activo')) {
            $consultaVoluntarios->where('v.activo', (string) $request->input('activo') === '1');
        }
        $voluntarios = $consultaVoluntarios
            ->paginate(15)
            ->withQueryString();

        $actividades = DB::table('actividades')
            ->whereIn('estado', ['planeada', 'en_curso'])
            ->orderBy('fecha_inicio')
            ->get(['id_actividad', 'titulo', 'fecha_inicio']);

        $asignaciones = DB::table('asignaciones_voluntario as a')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'a.id_voluntario')
            ->join('usuarios as uv', 'uv.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('usuarios as ua', 'ua.id_usuario', '=', 'a.id_usuario_asignador')
            ->select([
                'a.id_asignacion as id',
                'a.*',
                'uv.nombre as voluntario_nombre',
                'uv.apellido as voluntario_apellido',
                'ua.nombre as asignador_nombre',
                'ua.apellido as asignador_apellido',
            ])
            ->orderByDesc('a.fecha_asignacion')
            ->paginate(15, ['*'], 'tareas')
            ->withQueryString();

        $voluntariosParaAsignar = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.activo', true)
            ->orderBy('u.nombre')
            ->orderBy('u.apellido')
            ->get(['v.id_voluntario', 'u.nombre', 'u.apellido']);

        $entregasParaAsignar = DB::table('entregas')
            ->whereIn('estado', ['programada', 'en_proceso'])
            ->orderBy('fecha_entrega')
            ->get(['id_entrega', 'estado']);

        $actividadSeleccionada = $request->filled('id_actividad') ? (int) $request->input('id_actividad') : null;
        $asistenciaDetalle = collect();
        if ($actividadSeleccionada) {
            $asistenciaDetalle = DB::table('voluntarios as v')
                ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
                ->leftJoin('asistencia_voluntarios as av', function ($join) use ($actividadSeleccionada): void {
                    $join->on('av.id_voluntario', '=', 'v.id_voluntario')
                        ->where('av.id_actividad', '=', $actividadSeleccionada);
                })
                ->where('v.activo', true)
                ->orderBy('u.nombre')
                ->orderBy('u.apellido')
                ->get([
                    'v.id_voluntario',
                    'u.nombre',
                    'u.apellido',
                    'v.zona_asignada',
                    'av.id_asistencia',
                    'av.presente',
                    'av.metodo',
                ]);
        }

        if ($request->user()->esRol('superadmin')) {
            return view('panel.voluntarios.index', compact('voluntarios', 'actividades', 'asignaciones', 'voluntariosParaAsignar', 'entregasParaAsignar', 'actividadSeleccionada', 'asistenciaDetalle'));
        }
        return view('voluntarios', compact('voluntarios', 'actividades', 'asignaciones', 'voluntariosParaAsignar', 'entregasParaAsignar', 'actividadSeleccionada', 'asistenciaDetalle'));
    }

    public function create(): View
    {
        return view('panel.voluntarios.crear', [
            'usuariosDisponibles' => $this->usuariosDisponibles(),
            'volver' => 'voluntarios.index',
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $datos = $this->validarPerfil($request);
        DB::table('voluntarios')->insert($datos + ['activo' => $request->boolean('activo', true)]);

        return redirect()->route('voluntarios.index')->with('success', 'Voluntario registrado correctamente.');
    }

    public function edit(Request $request, int $voluntario): View
    {
        $perfil = DB::table('voluntarios')->where('id_voluntario', $voluntario)->first();
        abort_if(!$perfil, 404);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            abort_unless(in_array($perfil->zona_asignada, $zonasVisibles, true), 403);
        }

        return view('panel.voluntarios.editar', [
            'voluntario' => $perfil,
            'usuariosDisponibles' => $this->usuariosDisponibles($perfil->id_usuario),
            'volver' => 'voluntarios.index',
        ]);
    }

    public function update(Request $request, int $voluntario): RedirectResponse
    {
        $perfil = DB::table('voluntarios')->where('id_voluntario', $voluntario)->first();
        abort_if(!$perfil, 404);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            abort_unless(in_array($perfil->zona_asignada, $zonasVisibles, true), 403);
        }
        $datos = $this->validarPerfil($request, $voluntario);
        $datos['activo'] = $request->boolean('activo');
        DB::table('voluntarios')->where('id_voluntario', $voluntario)->update($datos);

        return redirect()->route('voluntarios.index')->with('success', 'Voluntario actualizado correctamente.');
    }

    public function destroy(Request $request, int $voluntario): RedirectResponse
    {
        $perfil = DB::table('voluntarios')->where('id_voluntario', $voluntario)->first();
        abort_if(!$perfil, 404);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            abort_unless(in_array($perfil->zona_asignada, $zonasVisibles, true), 403);
        }
        $actualizado = DB::table('voluntarios')
            ->where('id_voluntario', $voluntario)
            ->update(['activo' => false]);
        abort_unless($actualizado > 0, 404);

        return redirect()->route('voluntarios.index')->with('success', 'Voluntario desactivado correctamente.');
    }

    public function storeAsignacion(AsignacionVoluntarioRequest $request): RedirectResponse
    {
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $zonaAsignada = DB::table('voluntarios')
                ->where('id_voluntario', $request->validated('id_voluntario'))
                ->value('zona_asignada');
            abort_unless(in_array($zonaAsignada, $zonasVisibles, true), 403);
        }

        app(VoluntarioWorkflowService::class)->crearAsignacion(
            $request->validated(),
            (int) $request->user()->id_usuario
        );

        return redirect()->route('voluntarios.index')->with('success', 'Asignación registrada correctamente.');
    }

    public function updateAsignacion(AsignacionVoluntarioRequest $request, int $asignacion): RedirectResponse
    {
        app(VoluntarioWorkflowService::class)->actualizarAsignacion($asignacion, $request->validated());

        return redirect()->route('voluntarios.index')->with('success', 'Asignación actualizada correctamente.');
    }

    public function destroyAsignacion(int $asignacion): RedirectResponse
    {
        app(VoluntarioWorkflowService::class)->eliminarAsignacion($asignacion);

        return redirect()->route('voluntarios.index')->with('success', 'Asignación eliminada correctamente.');
    }

    public function asistencia(Request $request, int $actividad): JsonResponse
    {
        abort_unless(
            DB::table('actividades')->where('id_actividad', $actividad)->exists(),
            404
        );

        $zonasVisibles = $request->user()->zonasVisibles();
        $consultaAsistencia = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('asistencia_voluntarios as a', function ($join) use ($actividad): void {
                $join->on('a.id_voluntario', '=', 'v.id_voluntario')
                    ->where('a.id_actividad', '=', $actividad);
            })
            ->where('v.activo', true)
            ->orderBy('u.nombre');
        if ($zonasVisibles !== null) {
            $consultaAsistencia->whereIn('v.zona_asignada', $zonasVisibles);
        }
        $asistencia = $consultaAsistencia->get([
                'a.id_asistencia',
                'v.id_voluntario',
                'u.nombre',
                'u.apellido',
                'v.zona_asignada',
                'a.presente',
                'a.metodo',
            ])
            ->map(fn ($fila): array => [
                'id_asistencia' => $fila->id_asistencia,
                'id_voluntario' => (int) $fila->id_voluntario,
                'nombre_voluntario' => trim($fila->nombre.' '.$fila->apellido),
                'zona_asignada' => $fila->zona_asignada,
                'presente' => (bool) $fila->presente,
                'metodo' => $fila->metodo,
            ]);

        return response()->json(['success' => true, 'asistencia' => $asistencia]);
    }

    public function registrarAsistencia(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'id_voluntario' => ['required', 'integer', 'exists:voluntarios,id_voluntario'],
            'id_actividad' => ['required', 'integer', 'exists:actividades,id_actividad'],
        ]);

        DB::transaction(function () use ($datos): void {
            $voluntario = DB::table('voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->where('activo', true)
                ->lockForUpdate()
                ->first();
            $actividad = DB::table('actividades')
                ->where('id_actividad', $datos['id_actividad'])
                ->whereIn('estado', ['planeada', 'en_curso'])
                ->lockForUpdate()
                ->first();

            if (!$voluntario || !$actividad) {
                throw ValidationException::withMessages([
                    'asistencia' => 'El voluntario o la actividad no están activos.',
                ]);
            }

            $registro = DB::table('asistencia_voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->where('id_actividad', $datos['id_actividad'])
                ->lockForUpdate()
                ->first();
            if ($registro) {
                DB::table('asistencia_voluntarios')
                    ->where('id_asistencia', $registro->id_asistencia)
                    ->update(['presente' => true, 'metodo' => 'manual', 'token_qr' => null]);
                if (! $registro->presente) {
                    app(PuntosService::class)->otorgarPorAsistencia(
                        (int) $datos['id_voluntario'],
                        (int) $datos['id_actividad'],
                        auth()->id()
                    );
                }

                return;
            }

            DB::table('asistencia_voluntarios')->insert([
                'id_voluntario' => $datos['id_voluntario'],
                'id_actividad' => $datos['id_actividad'],
                'metodo' => 'manual',
                'presente' => true,
            ]);
            app(PuntosService::class)->otorgarPorAsistencia(
                (int) $datos['id_voluntario'],
                (int) $datos['id_actividad'],
                auth()->id()
            );
        });

        return response()->json(['success' => true, 'message' => 'Asistencia registrada correctamente.']);
    }

    public function registrarAsistenciaPin(Request $request, VoluntarioWorkflowService $workflow): RedirectResponse
    {
        $datos = $request->validate([
            'id_actividad' => ['required', 'integer', 'exists:actividades,id_actividad'],
            'pin' => ['required', 'regex:/^\d{6}$/'],
        ], [
            'pin.regex' => 'El PIN debe contener seis dígitos.',
        ]);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $zona = DB::table('asistencia_voluntarios as av')
                ->join('voluntarios as v', 'v.id_voluntario', '=', 'av.id_voluntario')
                ->where('av.id_actividad', $datos['id_actividad'])
                ->where('av.pin', $datos['pin'])
                ->value('v.zona_asignada');
            abort_unless($zona !== null && in_array($zona, $zonasVisibles, true), 403);
        }

        try {
            $nombre = $workflow->validarPin((int) $datos['id_actividad'], $datos['pin']);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with('success', "Asistencia registrada para {$nombre}.");
    }

    public function generarQr(Request $request, ?int $actividad = null): JsonResponse
    {
        if ($actividad !== null) {
            return response()->json([
                'success' => true,
                'tokens' => app(VoluntarioWorkflowService::class)->generarTokens($actividad),
            ]);
        }

        $datos = $request->validate([
            'id_voluntario' => ['required', 'integer', 'exists:voluntarios,id_voluntario'],
            'id_actividad' => ['required', 'integer', 'exists:actividades,id_actividad'],
        ]);
        $token = bin2hex(random_bytes(32));

        DB::transaction(function () use ($datos, $token): void {
            $voluntario = DB::table('voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->where('activo', true)
                ->lockForUpdate()
                ->first();
            $actividad = DB::table('actividades')
                ->where('id_actividad', $datos['id_actividad'])
                ->whereIn('estado', ['planeada', 'en_curso'])
                ->lockForUpdate()
                ->first();
            if (!$voluntario || !$actividad) {
                throw ValidationException::withMessages([
                    'qr' => 'El voluntario o la actividad no están activos.',
                ]);
            }

            $registro = DB::table('asistencia_voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->where('id_actividad', $datos['id_actividad'])
                ->lockForUpdate()
                ->first();
            if ($registro && $registro->presente) {
                throw ValidationException::withMessages([
                    'qr' => 'La asistencia de este voluntario ya está registrada.',
                ]);
            }

            if ($registro) {
                DB::table('asistencia_voluntarios')
                    ->where('id_asistencia', $registro->id_asistencia)
                    ->update(['metodo' => 'qr', 'token_qr' => $token]);
            } else {
                DB::table('asistencia_voluntarios')->insert([
                    'id_voluntario' => $datos['id_voluntario'],
                    'id_actividad' => $datos['id_actividad'],
                    'metodo' => 'qr',
                    'presente' => false,
                    'token_qr' => $token,
                ]);
            }
        });

        return response()->json(['success' => true, 'token' => $token]);
    }

    public function validarQr(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'token_qr' => ['required', 'string', 'size:64'],
        ]);
        try {
            $registrado = app(VoluntarioWorkflowService::class)->validarToken($datos['token_qr']);
        } catch (DomainException $exception) {
            return response()->json([
                'success' => false,
                'error' => $exception->getMessage(),
            ], 422);
        }

        if (! $registrado) {
            return response()->json([
                'success' => false,
                'error' => 'El código QR no es válido o ya fue utilizado.',
            ], 422);
        }

        return response()->json(['success' => true, 'message' => 'Asistencia confirmada por QR.']);
    }

    public function generarQrActividad(int $actividad): JsonResponse
    {
        return response()->json([
            'success' => true,
            'tokens' => app(VoluntarioWorkflowService::class)->generarTokens($actividad),
        ]);
    }

    public function cambiarActivo(Request $request, int $voluntario): RedirectResponse
    {
        $perfil = DB::table('voluntarios')->where('id_voluntario', $voluntario)->first();
        abort_if(!$perfil, 404);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            abort_unless(in_array($perfil->zona_asignada, $zonasVisibles, true), 403);
        }
        $activo = !$perfil->activo;
        DB::table('voluntarios')->where('id_voluntario', $voluntario)->update(['activo' => $activo]);

        return back()->with('success', $activo ? 'Voluntario activado.' : 'Voluntario desactivado.');
    }

    private function usuariosDisponibles(?int $idActual = null): \Illuminate\Support\Collection
    {
        return DB::table('usuarios')
            ->where('estatus', 'ACTIVO')
            ->where(function ($query) use ($idActual): void {
                $query->whereNotIn('id_usuario', DB::table('voluntarios')->select('id_usuario'));
                if ($idActual !== null) {
                    $query->orWhere('id_usuario', $idActual);
                }
            })
            ->orderBy('nombre')
            ->get(['id_usuario', 'nombre', 'apellido', 'email']);
    }

    private function validarPerfil(Request $request, ?int $idActual = null): array
    {
        $unicoUsuario = Rule::unique('voluntarios', 'id_usuario');
        if ($idActual !== null) {
            $unicoUsuario->ignore($idActual, 'id_voluntario');
        }

        return $request->validate([
            'id_usuario' => [
                'required',
                'integer',
                'exists:usuarios,id_usuario',
                $unicoUsuario,
            ],
            'telefono_contacto' => ['nullable', 'string', 'max:20'],
            'fecha_nacimiento' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.now()->subYears(15)->toDateString(), 'after:1900-01-01'],
            'zona_asignada' => ['required', Rule::in(['san_martin', 'tlaxcala', 'ambas', 'otra'])],
            'disponibilidad' => ['required', Rule::in(['tiempo_completo', 'medio_tiempo', 'fines_semana', 'bajo_demanda'])],
            'fecha_ingreso' => ['required', 'date_format:Y-m-d'],
            'notas' => ['nullable', 'string'],
        ]);
    }
}

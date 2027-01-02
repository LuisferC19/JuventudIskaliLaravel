<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActividadRequest;
use App\Models\Actividad;
use App\Services\CmsService;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ActividadController extends Controller
{
    public function __construct()
    {
        $this->middleware('permiso:planning,ver')->only(['index', 'show', 'actividadesMes']);
        $this->middleware('permiso:planning,crear')->only(['create', 'store']);
        $this->middleware('permiso:planning,editar')->only(['edit', 'update', 'actualizarEstado']);
        $this->middleware('permiso:planning,eliminar')->only('destroy');
    }

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'mes' => ['sometimes', 'integer', 'between:1,12'],
            'anio' => ['sometimes', 'integer', 'between:2000,2100'],
        ]);
        $fechaCalendario = CarbonImmutable::create(
            (int) ($filtros['anio'] ?? now()->year),
            (int) ($filtros['mes'] ?? now()->month),
            1
        );
        $inicio = $fechaCalendario->startOfMonth();
        $fin = $fechaCalendario->endOfMonth();
        $inicioSemana = now()->startOfWeek();
        $finSemana = now()->endOfWeek();
        $zonas = $this->zonasDe($request);

        return view('panel.planning.index', [
            'siguiente' => DB::table('actividades')
                ->where('estado', 'planeada')
                ->where('fecha_inicio', '>=', now()->startOfDay())
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->orderBy('fecha_inicio')
                ->first(),
            'fechaCalendario' => $fechaCalendario,
            'actividades' => DB::table('actividades as a')
                ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'a.id_responsable')
                ->leftJoinSub(
                    DB::table('actividad_inscripciones')
                        ->where('estado', 'inscrito')
                        ->select('id_actividad')
                        ->selectRaw('COUNT(*) as inscritos')
                        ->groupBy('id_actividad'),
                    'i',
                    'i.id_actividad',
                    '=',
                    'a.id_actividad'
                )
                ->whereBetween('a.fecha_inicio', [$inicio, $fin])
                ->when($zonas !== null, fn ($query) => $query->whereIn('a.zona', $zonas))
                ->orderBy('a.fecha_inicio')
                ->get(['a.*', 'u.nombre as responsable_nombre', 'u.apellido as responsable_apellido', DB::raw('COALESCE(i.inscritos, 0) as inscritos')]),
            'totalActividades' => DB::table('actividades')
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->count(),
            'actividadesSemana' => DB::table('actividades')
                ->whereBetween('fecha_inicio', [$inicioSemana, $finSemana])
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->count(),
            'actividadesSanMartin' => DB::table('actividades')
                ->whereIn('zona', ['san_martin', 'ambas'])
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->count(),
            'actividadesTlaxcala' => DB::table('actividades')
                ->whereIn('zona', ['tlaxcala', 'ambas'])
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->count(),
        ]);
    }

    public function show(Request $request, string $actividad): View
    {
        return view('panel.planning.ver', [
            'actividad' => $this->actividadVisible($request, $actividad),
            'inscritos' => DB::table('actividad_inscripciones')
                ->where('id_actividad', $actividad)
                ->where('estado', 'inscrito')
                ->count(),
            'asistentes' => DB::table('asistencia_voluntarios as av')
                ->join('voluntarios as v', 'v.id_voluntario', '=', 'av.id_voluntario')
                ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
                ->where('av.id_actividad', $actividad)
                ->where('av.presente', true)
                ->orderBy('u.nombre')
                ->get(['u.nombre', 'u.apellido', 'av.metodo']),
        ]);
    }

    public function create(Request $request): View
    {
        $filtros = $request->validate(['fecha' => ['sometimes', 'date_format:Y-m-d']]);

        return view('panel.planning.crear', [
            'dia' => $filtros['fecha'] ?? null,
        ]);
    }

    public function store(ActividadRequest $request): RedirectResponse
    {
        $datos = $this->datosActividad(
            $request->validated(),
            (int) $request->user()->getAuthIdentifier()
        );
        $datos['publicar_en_web'] = $request->boolean('publicar_en_web');
        $actividad = Actividad::create($datos);
        if ($actividad->publicar_en_web) app(CmsService::class)->invalidar();

        return redirect()->route('planning.index', [
            'mes' => $actividad->fecha_inicio->month,
            'anio' => $actividad->fecha_inicio->year,
        ])->with('success', 'Actividad creada correctamente.');
    }

    public function edit(Request $request, string $actividad): View
    {
        return view('panel.planning.editar', [
            'actividad' => $this->actividadVisible($request, $actividad),
        ]);
    }

    public function update(ActividadRequest $request, string $actividad): RedirectResponse
    {
        $registro = $this->actividadVisible($request, $actividad);
        $datos = $this->datosActividad(
            $request->validated(),
            (int) ($registro->id_responsable ?: $request->user()->getAuthIdentifier())
        );
        $datos['publicar_en_web'] = $request->boolean('publicar_en_web');
        $cambiosCms = ['titulo','fecha_inicio','zona','estado','publicar_en_web'];
        $cambio = collect($cambiosCms)->contains(fn (string $campo): bool => $registro->{$campo} != ($datos[$campo] ?? $registro->{$campo}));
        $registro->update($datos);
        if ($cambio) app(CmsService::class)->invalidar();

        return redirect()->route('planning.index', [
            'mes' => $registro->fecha_inicio->month,
            'anio' => $registro->fecha_inicio->year,
        ])->with('success', 'Actividad actualizada correctamente.');
    }

    public function destroy(Request $request, string $actividad): RedirectResponse
    {
        $this->actividadVisible($request, $actividad);
        DB::transaction(function () use ($actividad): void {
            $existe = DB::table('actividades')
                ->where('id_actividad', $actividad)
                ->lockForUpdate()
                ->exists();
            abort_unless($existe, 404);

            if (DB::table('asistencia_voluntarios')->where('id_actividad', $actividad)->exists()) {
                throw ValidationException::withMessages([
                    'actividad' => 'No se puede eliminar una actividad que ya tiene registros de asistencia.',
                ]);
            }

            Actividad::where('id_actividad', $actividad)->delete();
        });

        return redirect()->route('planning.index')->with('success', 'Actividad eliminada correctamente.');
    }

    public function calendario(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'mes' => ['required', 'integer', 'between:1,12'],
            'anio' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $inicio = CarbonImmutable::create((int) $filtros['anio'], (int) $filtros['mes'], 1)->startOfMonth();
        $zonas = $this->zonasDe($request);

        return response()->json([
            'success' => true,
            'actividades' => DB::table('actividades')
                ->whereBetween('fecha_inicio', [$inicio, $inicio->endOfMonth()])
                ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
                ->orderBy('fecha_inicio')
                ->get([
                    'id_actividad',
                    'titulo',
                    'descripcion',
                    'fecha_inicio',
                    'fecha_fin',
                    'zona',
                    'estado',
                    'puntos',
                ])
                ->map(fn ($actividad): array => [
                    'id_actividad' => (int) $actividad->id_actividad,
                    'titulo' => $actividad->titulo,
                    'descripcion' => $actividad->descripcion,
                    'fecha_inicio' => $actividad->fecha_inicio,
                    'fecha_fin' => $actividad->fecha_fin,
                    'zona' => $actividad->zona,
                    'estado' => $actividad->estado,
                    'puntos' => (int) $actividad->puntos,
                ]),
        ]);
    }

    public function actualizarEstado(Request $request, string $actividad): JsonResponse
    {
        $datos = $request->validate([
            'estado' => ['required', 'in:planeada,en_curso,completada,cancelada'],
        ], [
            'estado.required' => 'Selecciona el estado de la actividad.',
            'estado.in' => 'El estado seleccionado no es válido.',
        ]);

        $registro = $this->actividadVisible($request, $actividad);
        $registro->update($datos);
        if ($registro->publicar_en_web) app(CmsService::class)->invalidar();

        return response()->json([
            'success' => true,
            'message' => 'Estado actualizado correctamente.',
        ]);
    }

    public function actividadesMes(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'mes' => ['required', 'integer', 'between:1,12'],
            'anio' => ['required', 'integer', 'between:2000,2100'],
        ]);
        $zonas = $this->zonasDe($request);
        $actividades = $this->consultaMes((int) $filtros['mes'], (int) $filtros['anio'])
            ->when($zonas !== null, fn ($query) => $query->whereIn('zona', $zonas))
            ->get()
            ->groupBy(fn (Actividad $actividad): int => (int) $actividad->fecha_inicio->day)
            ->map(fn ($registros) => $registros->map(fn (Actividad $actividad): array => [
                'id_actividad' => (int) $actividad->id_actividad,
                'titulo' => $actividad->titulo,
                'descripcion' => $actividad->descripcion,
                'fecha_inicio' => $actividad->fecha_inicio->toDateTimeString(),
                'fecha_fin' => $actividad->fecha_fin->toDateTimeString(),
                'zona' => $actividad->zona,
                'estado' => $actividad->estado,
                'puntos' => (int) $actividad->puntos,
                'id_responsable' => (int) $actividad->id_responsable,
                'dia' => (int) $actividad->fecha_inicio->day,
                'nombre' => $actividad->responsable?->nombre,
                'apellido' => $actividad->responsable?->apellido,
            ]));

        return response()->json([
            'success' => true,
            'actividades' => $actividades,
        ]);
    }

    private function zonasDe(Request $request): ?array
    {
        return $request->user()->zonasVisibles();
    }

    private function actividadVisible(Request $request, string $id): Actividad
    {
        $actividad = Actividad::findOrFail($id);
        $zonas = $this->zonasDe($request);
        abort_if($zonas !== null && ! in_array($actividad->zona, $zonas, true), 403);

        return $actividad;
    }

    private function consultaMes(int $mes, int $anio)
    {
        return $this->actividadesFiltradas('todas')
            ->with('responsable:id_usuario,nombre,apellido')
            ->whereMonth('fecha_inicio', $mes)
            ->whereYear('fecha_inicio', $anio)
            ->orderBy('fecha_inicio');
    }

    private function actividadesFiltradas(string $zona)
    {
        return Actividad::query()
            ->with('responsable:id_usuario,nombre,apellido')
            ->when($zona !== 'todas', function ($query) use ($zona): void {
                if ($zona === 'ambas') {
                    $query->whereIn('zona', ['san_martin', 'tlaxcala', 'ambas']);
                } else {
                    $query->where(function ($filtro) use ($zona): void {
                        $filtro->where('zona', $zona)->orWhere('zona', 'ambas');
                    });
                }
            });
    }

    private function datosActividad(array $datos, int $idUsuario): array
    {
        $datos['fecha_fin'] = $datos['fecha_fin'] ?: $datos['fecha_inicio'];
        $datos['id_responsable'] = ($datos['id_usuario_responsable'] ?? null) ?: $idUsuario;
        unset($datos['id_usuario_responsable']);

        return $datos;
    }

}

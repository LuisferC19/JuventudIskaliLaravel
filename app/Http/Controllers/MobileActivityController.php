<?php

namespace App\Http\Controllers;

use App\Models\Voluntario;
use App\Services\VoluntarioWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MobileActivityController extends Controller
{
    private const AVAILABLE_STATES = ['planeada', 'programada', 'en_curso', 'en_proceso'];

    public function index(Request $request): JsonResponse
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $inscritos = DB::table('actividad_inscripciones')
            ->where('estado', 'inscrito')
            ->select('id_actividad')
            ->selectRaw('COUNT(*) as confirmados')
            ->groupBy('id_actividad');
        $asistencias = DB::table('asistencia_voluntarios')
            ->where('id_voluntario', $voluntario->id_voluntario)
            ->where('presente', true)
            ->select('id_actividad')
            ->selectRaw('COUNT(*) as registradas')
            ->groupBy('id_actividad');

        $activities = DB::table('actividades as a')
            ->leftJoinSub($inscritos, 'i', 'i.id_actividad', '=', 'a.id_actividad')
            ->leftJoinSub($asistencias, 'av', 'av.id_actividad', '=', 'a.id_actividad')
            ->leftJoin('actividad_inscripciones as mi', function ($join) use ($voluntario): void {
                $join->on('mi.id_actividad', '=', 'a.id_actividad')
                    ->where('mi.id_voluntario', '=', $voluntario->id_voluntario);
            })
            ->whereIn('a.estado', self::AVAILABLE_STATES)
            ->where(function ($query): void {
                $query->where('a.fecha_inicio', '>=', now())
                    ->orWhere(function ($enCurso): void {
                        $enCurso->whereIn('a.estado', ['en_curso', 'en_proceso'])
                            ->where(function ($vigente): void {
                                $vigente->whereNull('a.fecha_fin')
                                    ->orWhere('a.fecha_fin', '>=', now());
                            });
                    });
            })
            ->orderBy('a.fecha_inicio')
            ->get([
                'a.id_actividad',
                'a.titulo',
                'a.descripcion',
                'a.fecha_inicio',
                'a.fecha_fin',
                'a.zona',
                'a.estado',
                'a.puntos',
                'mi.estado as estado_inscripcion',
                DB::raw('COALESCE(i.confirmados, 0) as confirmados'),
                DB::raw('COALESCE(av.registradas, 0) as asistencias_registradas'),
            ])
            ->map(fn (object $activity): array => $this->activityPayload($activity));

        return response()->json(['activities' => $activities]);
    }

    public function inscribir(
        Request $request,
        int $actividad,
        VoluntarioWorkflowService $workflow
    ): JsonResponse {
        $voluntario = $this->voluntarioAutenticado($request);

        try {
            $workflow->inscribir((int) $voluntario->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Te inscribiste correctamente en la actividad.',
            'registered' => true,
        ], 201);
    }

    public function cancelarInscripcion(
        Request $request,
        int $actividad,
        VoluntarioWorkflowService $workflow
    ): JsonResponse {
        $voluntario = $this->voluntarioAutenticado($request);

        try {
            $workflow->cancelarInscripcion((int) $voluntario->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'message' => 'Cancelaste tu inscripción.',
            'registered' => false,
        ]);
    }

    public function credencial(
        Request $request,
        int $actividad,
        VoluntarioWorkflowService $workflow
    ): JsonResponse {
        $voluntario = $this->voluntarioAutenticado($request);

        try {
            $credential = $workflow->emitirCredencial((int) $voluntario->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            return response()->json(['message' => $exception->getMessage()], 422);
        }

        return response()->json([
            'credential' => [
                'token' => $credential['token'],
                'pin' => $credential['pin'],
                'expiresAt' => $credential['expira_en'],
                'qrImage' => qr_base64($credential['token']),
            ],
        ])->header('Cache-Control', 'no-store, private');
    }

    private function voluntarioAutenticado(Request $request): Voluntario
    {
        $usuario = $request->user();
        abort_unless($usuario?->esRol('voluntario'), 403, 'Solo los voluntarios pueden acceder a estas actividades.');

        $voluntario = Voluntario::query()
            ->where('id_usuario', $usuario->id_usuario)
            ->where('activo', true)
            ->first();

        abort_unless($voluntario, 403, 'No se encontró un perfil de voluntario activo para esta cuenta.');

        return $voluntario;
    }

    private function activityPayload(object $activity): array
    {
        $inicio = Carbon::parse($activity->fecha_inicio);
        $disponibleDesde = $inicio->copy()->subMinutes(
            (int) config('iskali.credencial.apertura_minutos', 30)
        );
        $vence = $inicio->copy()->addHours(
            (int) config('iskali.credencial.vigencia_horas', 2)
        );
        $location = match ($activity->zona) {
            'san_martin' => 'San Martín',
            'tlaxcala' => 'Tlaxcala',
            default => 'Ambas sedes',
        };
        $status = in_array($activity->estado, ['en_curso', 'en_proceso'], true)
            ? 'en_curso'
            : 'planeada';

        return [
            'id' => (int) $activity->id_actividad,
            'title' => $activity->titulo,
            'type' => 'Actividad',
            'status' => $status,
            'location' => $location,
            'place' => 'Sede '.$location,
            'date' => substr((string) $activity->fecha_inicio, 0, 10),
            'time' => substr((string) $activity->fecha_inicio, 11, 5),
            'endTime' => $activity->fecha_fin
                ? substr((string) $activity->fecha_fin, 11, 5)
                : '',
            'capacity' => null,
            'points' => (int) $activity->puntos,
            'confirmed' => (int) $activity->confirmados,
            'registered' => $activity->estado_inscripcion === 'inscrito',
            'attendanceRegistered' => (int) $activity->asistencias_registradas > 0,
            'credentialAvailable' => $activity->estado_inscripcion === 'inscrito'
                && (int) $activity->asistencias_registradas === 0
                && now()->greaterThanOrEqualTo($disponibleDesde)
                && now()->lessThanOrEqualTo($vence),
            'description' => $activity->descripcion ?? '',
            'whatToBring' => '',
        ];
    }
}

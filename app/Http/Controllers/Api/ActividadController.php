<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Actividad;
use App\Models\Usuario;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ActividadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless(
            $usuario->tienePermiso('events.subscribe')
                || $usuario->tienePermiso('events.create')
                || $usuario->tienePermiso('events.edit'),
            403,
            'No tienes permiso para consultar actividades.'
        );

        $actividades = Actividad::query()
            ->withCount(['asistencias as confirmadas' => fn ($query) => $query->where('presente', true)])
            ->orderBy('fecha_inicio')
            ->get()
            ->map(fn (Actividad $actividad): array => $this->presentar($actividad));

        return response()->json(['activities' => $actividades]);
    }

    public function store(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->tienePermiso('events.create'), 403, 'No tienes permiso para crear actividades.');

        $datos = $this->validarActividad($request, $usuario);
        $actividad = Actividad::create($datos + [
            'id_responsable' => $usuario->id_usuario,
            'creado_en' => now(),
        ]);
        $actividad->loadCount(['asistencias as confirmadas' => fn ($query) => $query->where('presente', true)]);

        return response()->json(['activity' => $this->presentar($actividad)], 201);
    }

    public function update(Request $request, string $actividad): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario->tienePermiso('events.edit'), 403, 'No tienes permiso para editar actividades.');

        $registro = Actividad::findOrFail($actividad);
        $registro->update($this->validarActividad($request, $usuario));
        $registro->loadCount(['asistencias as confirmadas' => fn ($query) => $query->where('presente', true)]);

        return response()->json(['activity' => $this->presentar($registro)]);
    }

    public function destroy(Request $request, string $actividad): JsonResponse
    {
        abort_unless(
            $request->user()->tienePermiso('events.edit'),
            403,
            'No tienes permiso para eliminar actividades.'
        );

        DB::transaction(function () use ($actividad): void {
            $registro = Actividad::query()
                ->whereKey($actividad)
                ->lockForUpdate()
                ->firstOrFail();

            if ($registro->asistencias()->exists()) {
                throw ValidationException::withMessages([
                    'actividad' => 'No se puede eliminar una actividad que ya tiene registros de asistencia.',
                ]);
            }

            $registro->delete();
        });

        return response()->json(['message' => 'Actividad eliminada correctamente.']);
    }

    private function validarActividad(Request $request, Usuario $usuario): array
    {
        $datos = $request->validate([
            'titulo' => ['required', 'string', 'max:150'],
            'tipo' => ['required', 'string', 'max:50'],
            'descripcion' => ['nullable', 'string'],
            'lugar' => ['required', 'string', 'max:200'],
            'que_llevar' => ['nullable', 'string'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['nullable', 'date', 'after_or_equal:fecha_inicio'],
            'zona' => ['required', 'in:san_martin,tlaxcala,ambas'],
            'estado' => ['required', 'in:planeada,en_curso,completada,cancelada'],
            'cupo' => ['required', 'integer', 'between:1,65535'],
            'puntos' => ['required', 'integer', 'between:5,20'],
        ]);

        if (
            $usuario->esRol('coordinador')
            && in_array($usuario->sede, ['san_martin', 'tlaxcala'], true)
            && $datos['zona'] !== $usuario->sede
        ) {
            throw ValidationException::withMessages([
                'zona' => 'Solo puedes programar actividades en tu sede asignada.',
            ]);
        }

        $datos['fecha_fin'] = $datos['fecha_fin'] ?? $datos['fecha_inicio'];

        return $datos;
    }

    private function presentar(Actividad $actividad): array
    {
        return [
            'id' => (string) $actividad->id_actividad,
            'title' => $actividad->titulo,
            'type' => $actividad->tipo,
            'location' => match ($actividad->zona) {
                'san_martin' => 'San Martín',
                'tlaxcala' => 'Tlaxcala',
                default => 'Ambas sedes',
            },
            'status' => $actividad->estado,
            'place' => $actividad->lugar ?? 'Centro Iskali',
            'date' => $actividad->fecha_inicio->format('Y-m-d'),
            'time' => $actividad->fecha_inicio->format('H:i'),
            'endTime' => $actividad->fecha_fin?->format('H:i') ?? '',
            'capacity' => (int) $actividad->cupo,
            'points' => (int) $actividad->puntos,
            'confirmed' => (int) ($actividad->confirmadas ?? 0),
            'description' => $actividad->descripcion ?? '',
            'whatToBring' => $actividad->que_llevar ?? '',
        ];
    }
}

<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class MobileHomeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $usuario = $request->user();
        abort_unless($usuario?->esRol('voluntario'), 403, 'Solo los voluntarios pueden consultar su inicio.');

        $voluntario = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('bolsa_voluntario as b', 'b.id_voluntario', '=', 'v.id_voluntario')
            ->where('v.id_usuario', $usuario->id_usuario)
            ->where('v.activo', true)
            ->first([
                'v.id_voluntario',
                'v.zona_asignada',
                'u.nombre',
                'u.apellido',
                'u.email',
                'b.puntos_canjeables',
                'b.puntos_campamento',
            ]);

        abort_unless($voluntario, 403, 'No se encontró un perfil de voluntario activo para esta cuenta.');

        $asistencias = DB::table('asistencia_voluntarios as av')
            ->join('actividades as a', 'a.id_actividad', '=', 'av.id_actividad')
            ->where('av.id_voluntario', $voluntario->id_voluntario)
            ->where('av.presente', true)
            ->get(['av.id_actividad', 'a.fecha_inicio', 'a.fecha_fin'])
            ->unique('id_actividad');

        $minutosSociales = $asistencias->sum(function (object $asistencia): int {
            if (! $asistencia->fecha_fin) {
                return 0;
            }

            $inicio = Carbon::parse($asistencia->fecha_inicio)->getTimestamp();
            $fin = Carbon::parse($asistencia->fecha_fin)->getTimestamp();

            return $fin > $inicio ? intdiv($fin - $inicio, 60) : 0;
        });

        return response()->json([
            'home' => [
                'name' => trim($voluntario->nombre.' '.$voluntario->apellido),
                'email' => $voluntario->email,
                'location' => match ($voluntario->zona_asignada) {
                    'san_martin' => 'San Martín Texmelucan',
                    'tlaxcala' => 'Tlaxcala',
                    'ambas' => 'Ambas sedes',
                    default => 'Otra sede',
                },
                'points' => (int) ($voluntario->puntos_canjeables ?? 0),
                'campPoints' => (int) ($voluntario->puntos_campamento ?? 0),
                'eventsAttended' => $asistencias->count(),
                'socialHours' => round($minutosSociales / 60, 1),
            ],
        ]);
    }
}

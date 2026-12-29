<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/** Datos reales del Inicio del SuperAdmin. */
class PanelSuperAdminService
{
    private const NOMBRES_ACCION = ['CREAR' => 'Alta', 'EDITAR' => 'Cambio', 'CAMBIAR' => 'Cambio', 'ACTUALIZAR' => 'Cambio', 'BORRAR' => 'Borrado', 'ELIMINAR' => 'Borrado'];

    public function datos(): array
    {
        $porEstatus = DB::table('usuarios')->selectRaw('estatus, COUNT(*) total')->groupBy('estatus')->pluck('total', 'estatus');

        $desde = now()->subDays(6)->startOfDay();
        $porDia = DB::table('bitacora')->where('fecha', '>=', $desde)
            ->selectRaw('DATE(fecha) dia, COUNT(*) total')->groupByRaw('DATE(fecha)')->pluck('total', 'dia');
        $dias = collect(range(0, 6))->map(function (int $i) use ($desde, $porDia) {
            $dia = $desde->copy()->addDays($i);

            return ['nombre' => ucfirst($dia->locale('es')->isoFormat('ddd')), 'total' => (int) ($porDia[$dia->toDateString()] ?? 0)];
        });

        $actividad = DB::table('bitacora as b')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'b.id_usuario')
            ->orderByDesc('b.id_bitacora')->limit(6)
            ->get(['b.fecha', 'b.tabla', 'b.accion', 'u.email'])
            ->map(fn ($f) => [
                'fecha' => \Carbon\Carbon::parse($f->fecha)->format('d/m H:i'),
                'evento' => (self::NOMBRES_ACCION[strtoupper($f->accion)] ?? ucfirst(strtolower($f->accion))).' en '.str_replace('_', ' ', $f->tabla),
                'cuenta' => $f->email ? strstr($f->email, '@', true) : 'sistema',
            ]);

        return [
            'activas' => (int) ($porEstatus['ACTIVO'] ?? 0),
            'nuevasMes' => DB::table('usuarios')->where('created_at', '>=', now()->startOfMonth())->count(),
            'bloqueadas' => (int) ($porEstatus['BLOQUEADO'] ?? 0),
            'conIntentos' => DB::table('usuarios')->where('intentos_fallidos', '>', 0)->count(),
            'respaldos' => DB::table('respaldos')->count(),
            'ultimoRespaldo' => DB::table('respaldos')->orderByDesc('fechayhora')->first(),
            'dias' => $dias,
            'roles' => DB::table('usuarios as u')->join('roles as r', 'r.id_rol', '=', 'u.id_rol')
                ->selectRaw('r.nombre, COUNT(*) total')->groupBy('r.id_rol', 'r.nombre')->orderByDesc('total')->get(),
            'actividad' => $actividad,
        ];
    }
}

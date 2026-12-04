<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DonadorPortalController extends Controller
{
    public function index(): View
    {
        $usuario = request()->user();
        abort_unless($usuario->esRol('donador') && $usuario->tienePermiso('donations.view_own'), 403);

        $donador = DB::table('donadores')
            ->where('id_usuario', $usuario->id_usuario)
            ->where('activo', true)
            ->first(['id_donador', 'puntos_acumulados']);

        abort_unless($donador, 403, 'Tu cuenta no tiene un perfil de donador activo.');

        $donaciones = DB::table('donaciones as d')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->where('d.id_donador', $donador->id_donador)
            ->orderByDesc('d.fecha_recepcion')
            ->get([
                'd.id_donacion',
                'd.fecha_recepcion',
                'd.estado',
                'c.nombre as campana',
                'de.descripcion as detalle_especie',
                'de.cantidad',
                'de.unidad_medida',
            ]);

        return view('donadores.portal', [
            'donaciones' => $donaciones,
            'puntos' => (int) $donador->puntos_acumulados,
        ]);
    }
}

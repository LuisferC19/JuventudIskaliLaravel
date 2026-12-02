<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VerificarDiplomaController extends Controller
{
    public function __invoke(string $folio): View
    {
        $reconocimiento = DB::table('reconocimientos as r')
            ->leftJoin('donadores as d', 'd.id_donador', '=', 'r.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'r.id_usuario')
            ->where('r.folio', $folio)
            ->first([
                'r.folio', 'r.nivel', 'r.periodo', 'r.fecha_emision',
                'd.tipo_donante', 'df.nombre', 'df.apellido', 'dm.razon_social', 'dg.nombre_grupo',
                'u.nombre as voluntario_nombre', 'u.apellido as voluntario_apellido',
            ]);

        $receptor = null;
        if ($reconocimiento) {
            $receptor = match ($reconocimiento->tipo_donante) {
                'persona' => trim(($reconocimiento->nombre ?? '').' '.($reconocimiento->apellido ?? '')),
                'organizacion' => $reconocimiento->razon_social,
                'grupo' => $reconocimiento->nombre_grupo,
                default => $reconocimiento->tipo_donante === null
                    ? trim(($reconocimiento->voluntario_nombre ?? '').' '.($reconocimiento->voluntario_apellido ?? ''))
                    : 'Donador anónimo',
            };
        }

        return view('verificar_diploma', [
            'reconocimiento' => $reconocimiento,
            'receptor' => $receptor,
        ]);
    }
}

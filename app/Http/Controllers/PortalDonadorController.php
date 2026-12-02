<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PortalDonadorController extends Controller
{
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $filtros = $request->validate([
            'campana' => ['nullable', 'integer', 'exists:campanas,id_campana'],
            'estado' => ['nullable', 'string', 'in:pendiente,verificada,rechazada'],
        ]);
        $donador = DB::table('donadores as d')
            ->leftJoin('niveles_gamificacion as n', 'n.id_nivel', '=', 'd.id_nivel')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
            ->where('d.id_usuario', $usuario->id_usuario)
            ->select('d.*', 'n.nombre as nivel', 'df.nombre', 'df.apellido', 'dm.razon_social', 'dg.nombre_grupo')
            ->first();

        $nombre = $usuario->nombre.' '.$usuario->apellido;
        $tipo = null;
        $nivel = null;
        $puntos = 0;
        $siguienteNivel = null;
        $puntosSiguienteNivel = 0;
        $progresoNivel = 0;
        $insignias = collect();
        $aportaciones = collect();
        $reconocimientos = collect();
        $aportacionesPorMes = array_fill(1, 12, 0);
        $campanas = collect();

        if ($donador) {
            $tipo = $donador->tipo_donante;
            $nombre = match ($tipo) {
                'persona' => trim(($donador->nombre ?? '').' '.($donador->apellido ?? '')) ?: $nombre,
                'organizacion' => $donador->razon_social ?: $nombre,
                'grupo' => $donador->nombre_grupo ?: $nombre,
                default => 'Donador anónimo',
            };
            $nivel = $donador->nivel;
            $puntos = (int) $donador->puntos_acumulados;
            $niveles = DB::table('niveles_gamificacion')->orderBy('puntos_minimos')->get();
            $nivelActual = $niveles->firstWhere('id_nivel', $donador->id_nivel);
            $siguienteNivel = $niveles->first(fn ($registro): bool => (int) $registro->puntos_minimos > $puntos);
            if ($siguienteNivel) {
                $puntosSiguienteNivel = max(0, (int) $siguienteNivel->puntos_minimos - $puntos);
                $inicioNivel = (int) ($nivelActual->puntos_minimos ?? 0);
                $tramo = max(1, (int) $siguienteNivel->puntos_minimos - $inicioNivel);
                $progresoNivel = min(100, max(0, (int) round(($puntos - $inicioNivel) / $tramo * 100)));
            } else {
                $progresoNivel = 100;
            }
            $insignias = DB::table('donador_insignias as di')
                ->join('insignias as i', 'i.id_insignia', '=', 'di.id_insignia')
                ->where('di.id_donador', $donador->id_donador)
                ->orderByDesc('di.fecha_obtencion')
                ->get(['i.nombre', 'i.descripcion', 'i.imagen_url', 'di.fecha_obtencion']);
            $consultaAportaciones = DB::table('donaciones as d')
                ->join('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
                ->join('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
                ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
                ->where('d.id_donador', $donador->id_donador)
                ->when(isset($filtros['campana']), fn ($query) => $query->where('d.id_campana', $filtros['campana']))
                ->when(isset($filtros['estado']), fn ($query) => $query->where('d.estado', $filtros['estado']));
            $aportaciones = (clone $consultaAportaciones)
                ->orderByDesc('d.fecha_recepcion')
                ->get(['d.id_donacion', 'd.fecha_recepcion', 'd.estado', 'de.cantidad', 'de.unidad_medida', 'tb.nombre as producto', 'c.nombre as campana']);
            foreach (DB::table('donaciones')
                ->where('id_donador', $donador->id_donador)
                ->whereYear('fecha_recepcion', now()->year)
                ->get(['fecha_recepcion']) as $aporte) {
                $aportacionesPorMes[(int) \Illuminate\Support\Carbon::parse($aporte->fecha_recepcion)->format('n')]++;
            }
            $campanas = DB::table('campanas')
                ->join('donaciones', 'donaciones.id_campana', '=', 'campanas.id_campana')
                ->where('donaciones.id_donador', $donador->id_donador)
                ->distinct()
                ->orderBy('campanas.nombre')
                ->get(['campanas.id_campana', 'campanas.nombre']);
            $reconocimientos = DB::table('reconocimientos')
                ->where('id_donador', $donador->id_donador)
                ->orderByDesc('fecha_emision')
                ->get(['id_reconocimiento', 'folio', 'nivel', 'descripcion', 'fecha_emision']);
        }

        return view('portal_donador', compact(
            'nombre', 'tipo', 'nivel', 'puntos', 'insignias', 'aportaciones', 'reconocimientos', 'donador',
            'siguienteNivel', 'puntosSiguienteNivel', 'progresoNivel', 'aportacionesPorMes', 'campanas', 'filtros'
        ));
    }
}

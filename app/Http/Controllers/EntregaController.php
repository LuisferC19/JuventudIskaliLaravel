<?php

namespace App\Http\Controllers;

use App\Http\Requests\EntregaRequest;
use App\Services\EntregaWorkflowService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use LogicException;
use Illuminate\Http\Request;

class EntregaController extends Controller
{
    public function __construct(private readonly EntregaWorkflowService $workflow)
    {
        $this->middleware('permiso:entregas,ver')->only(['index', 'show']);
        $this->middleware('permiso:entregas,crear')->only(['create', 'store']);
        $this->middleware('permiso:entregas,editar')->only(['edit', 'update', 'cambiarEstado']);
        $this->middleware('permiso:entregas,eliminar')->only('destroy');
    }

    public function index(?Request $request = null): View
    {
        $request = $request ?? request();
        $consulta = $this->entregasQuery();
        if ($request->filled('buscar')) {
            $buscar = mb_strtolower(trim((string) $request->input('buscar')));
            $consulta->where(function ($q) use ($buscar): void {
                $q->whereRaw('LOWER(tb.nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bf.nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bf.apellido) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bm.razon_social) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('CAST(e.id_entrega AS CHAR) LIKE ?', ['%'.$buscar.'%']);
            });
        }
        if ($request->filled('estado')) {
            $consulta->where('e.estado', (string) $request->input('estado'));
        }
        $entregas = $consulta->orderByDesc('e.id_entrega');
        $usaPanelAdministrativo = auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        );
        $entregas = $usaPanelAdministrativo
            ? $entregas->paginate(15)->withQueryString()
            : $entregas->get();
        $conteos = DB::table('entregas')
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');
        $datos = [
            'entregas' => $entregas,
            'totalEntregas' => (int) $conteos->sum(),
            'entregasProgramadas' => (int) ($conteos['programada'] ?? 0),
            'entregasEnProceso' => (int) ($conteos['en_proceso'] ?? 0),
            'entregasCompletadas' => (int) ($conteos['completada'] ?? 0),
            'entregasCanceladas' => (int) ($conteos['cancelada'] ?? 0),
        ];
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.entregas.index', $datos)
            : view('entregas', $datos);
    }

    public function create(): View
    {
        $datos = $this->formOptions();
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.entregas.crear', $datos)
            : view('entregas_nuevo', $datos);
    }

    public function store(EntregaRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['fecha_entrega'] = str_replace('T', ' ', $datos['fecha_entrega']).':00';

        try {
            $this->workflow->crear($datos, (int) $request->user()->getAuthIdentifier());
        } catch (\Throwable $error) {
            Log::error('No se pudo registrar entrega.', ['error' => $error->getMessage()]);
            return back()->withInput()->withErrors(['entrega' => 'No se pudo registrar; verifica que la donación siga verificada y el beneficiario activo.']);
        }

        return redirect()->route('entregas.index')->with('success', 'Entrega registrada correctamente.');
    }

    public function show(string $entrega): View
    {
        $detalle = $this->entregasQuery()->where('e.id_entrega', $entrega)->first();
        abort_unless($detalle, 404);
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.entregas.detalle', ['entrega' => $detalle])
            : view('entregas_detalle', ['entrega' => $detalle]);
    }

    public function comprobante(int $entrega)
    {
        $registro = DB::table('entregas as e')
            ->join('beneficiarios as b', 'b.id_beneficiario', '=', 'e.id_beneficiario')
            ->leftJoin('beneficiarios_fisicos as bf', 'bf.id_beneficiario', '=', 'b.id_beneficiario')
            ->leftJoin('beneficiarios_morales as bm', 'bm.id_beneficiario', '=', 'b.id_beneficiario')
            ->leftJoin('comunidades as c', 'c.id_comunidad', '=', 'b.id_comunidad')
            ->join('donaciones as d', 'd.id_donacion', '=', 'e.id_donacion')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'e.id_usuario_responsable')
            ->where('e.id_entrega', $entrega)
            ->first([
                'e.id_entrega', 'e.fecha_entrega', 'e.estado', 'e.cantidad_entregada',
                'd.id_donacion', 'de.cantidad', 'de.unidad_medida', 'tb.nombre as producto',
                'b.tipo_persona', 'bf.nombre', 'bf.apellido', 'bm.razon_social',
                'c.nombre as comunidad', 'c.municipio',
                'u.nombre as responsable_nombre', 'u.apellido as responsable_apellido',
            ]);
        abort_if(! $registro, 404);
        $registro->beneficiario = $registro->tipo_persona === 'fisica'
            ? trim(($registro->nombre ?? '').' '.($registro->apellido ?? ''))
            : ($registro->razon_social ?? 'Beneficiario');
        $registro->responsable = trim(($registro->responsable_nombre ?? '').' '.($registro->responsable_apellido ?? '')) ?: 'No especificado';
        $registro->voluntarios = DB::table('asignaciones_voluntario as a')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'a.id_voluntario')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('a.id_entrega', $entrega)
            ->whereNotIn('a.estado', ['cancelada', 'rechazada'])
            ->orderBy('u.nombre')
            ->get(['u.nombre', 'u.apellido'])
            ->map(fn ($voluntario): string => trim($voluntario->nombre.' '.$voluntario->apellido))
            ->implode(', ');
        $registro->folio = 'ISK-ENT-'.\Illuminate\Support\Carbon::parse($registro->fecha_entrega)->format('Y').'-'.str_pad((string) $registro->id_entrega, 5, '0', STR_PAD_LEFT);

        return Pdf::loadView('pdf.comprobante_entrega', ['entrega' => $registro])
            ->setPaper([0, 0, 612, 396])
            ->download("comprobante-entrega-{$registro->folio}.pdf");
    }

    public function edit(string $entrega): View
    {
        $registro = DB::table('entregas')->where('id_entrega', $entrega)->first();
        abort_unless($registro, 404);
        abort_unless(in_array($registro->estado, ['programada', 'en_proceso'], true), 403, 'Solo se pueden editar entregas programadas o en proceso.');

        $datos = $this->formOptions((int) $registro->id_beneficiario) + [
            'entrega' => $registro,
            'modoEdicion' => true,
        ];
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.entregas.editar', $datos)
            : view('entregas_editar', $datos);
    }

    public function update(EntregaRequest $request, string $entrega): RedirectResponse
    {
        if ($request->exists('estado')) {
            $datos = $request->validated();
            try {
                $this->workflow->cambiarEstado((int) $entrega, $datos['estado'], (int) $request->user()->getAuthIdentifier());
            } catch (\Throwable $error) {
                Log::error('No se pudo cambiar el estado de entrega.', ['id_entrega' => $entrega, 'error' => $error->getMessage()]);
                return back()->withErrors(['estado' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo cambiar el estado; no se guardaron cambios.']);
            }
            if ($datos['estado'] === 'completada') {
                $this->workflow->notificarCompletada((int) $entrega);
            }
            return redirect()->route('entregas.index')->with('success', 'Estado de entrega actualizado.');
        }

        $datos = $request->validated();
        $datos['fecha_entrega'] = str_replace('T', ' ', $datos['fecha_entrega']).':00';

        try {
            $this->workflow->actualizar((int) $entrega, $datos);
        } catch (\Throwable $error) {
            Log::error('No se pudo editar entrega.', ['id_entrega' => $entrega, 'error' => $error->getMessage()]);
            return back()->withInput()->withErrors(['entrega' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo actualizar la entrega.']);
        }

        return redirect()->route('entregas.index')->with('success', 'Entrega actualizada correctamente.');
    }

    public function cambiarEstado(EntregaRequest $request, string $entrega): RedirectResponse
    {
        return $this->update($request, $entrega);
    }

    public function destroy(string $entrega): RedirectResponse
    {
        try {
            $this->workflow->eliminar((int) $entrega);
        } catch (\Throwable $error) {
            Log::error('No se pudo eliminar entrega.', ['id_entrega' => $entrega, 'error' => $error->getMessage()]);
            return back()->withErrors(['entrega' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo eliminar la entrega.']);
        }

        return redirect()->route('entregas.index')->with('success', 'Entrega eliminada correctamente.');
    }

    private function entregasQuery()
    {
        $tieneGrupos = \Illuminate\Support\Facades\Schema::hasTable('beneficiarios_grupos');

        return DB::table('entregas as e')
            ->leftJoin('donaciones as d', 'd.id_donacion', '=', 'e.id_donacion')
            ->leftJoin('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('beneficiarios as b', 'b.id_beneficiario', '=', 'e.id_beneficiario')
            ->leftJoin('beneficiarios_fisicos as bf', 'bf.id_beneficiario', '=', 'b.id_beneficiario')
            ->leftJoin('beneficiarios_morales as bm', 'bm.id_beneficiario', '=', 'b.id_beneficiario')
            ->when($tieneGrupos, fn ($q) => $q->leftJoin('beneficiarios_grupos as bg', 'bg.id_beneficiario', '=', 'b.id_beneficiario'))
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'e.id_usuario_responsable')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->select('e.*', 'd.estado as estado_donacion', 'd.fecha_recepcion', 'tb.nombre as tipo_bien')
            ->selectRaw("COALESCE(c.nombre, 'Campaña no disponible') AS campana")
            ->selectRaw("CASE WHEN dn.id_donador IS NULL THEN 'Donador no disponible' ELSE COALESCE(NULLIF(dm.razon_social, ''), NULLIF(TRIM(CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, ''))), ''), NULLIF(dg.nombre_grupo, ''), 'Anónimo') END AS donador")
            ->selectRaw($tieneGrupos
                ? "CASE WHEN b.id_beneficiario IS NULL THEN 'Beneficiario no disponible' ELSE COALESCE(NULLIF(bm.razon_social, ''), NULLIF(TRIM(CONCAT(COALESCE(bf.nombre, ''), ' ', COALESCE(bf.apellido, ''))), ''), NULLIF(bg.nombre_grupo, ''), 'Beneficiario sin nombre') END AS beneficiario"
                : "CASE WHEN b.id_beneficiario IS NULL THEN 'Beneficiario no disponible' ELSE COALESCE(NULLIF(bm.razon_social, ''), NULLIF(TRIM(CONCAT(COALESCE(bf.nombre, ''), ' ', COALESCE(bf.apellido, ''))), ''), 'Beneficiario sin nombre') END AS beneficiario")
            ->selectRaw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.nombre, ''), ' ', COALESCE(u.apellido, ''))), ''), 'Usuario no disponible') AS responsable")
            ->addSelect('de.cantidad', 'de.unidad_medida')
            ->selectRaw("COALESCE(tb.nombre, 'Tipo de bien no disponible') AS tipo_donacion");
    }

    private function formOptions(?int $idBeneficiario = null): array
    {
        $tieneGrupos = \Illuminate\Support\Facades\Schema::hasTable('beneficiarios_grupos');
        $beneficiarios = DB::table('beneficiarios as b')
            ->leftJoin('beneficiarios_fisicos as bf', 'bf.id_beneficiario', '=', 'b.id_beneficiario')
            ->leftJoin('beneficiarios_morales as bm', 'bm.id_beneficiario', '=', 'b.id_beneficiario')
            ->when($tieneGrupos, fn ($q) => $q->leftJoin('beneficiarios_grupos as bg', 'bg.id_beneficiario', '=', 'b.id_beneficiario'))
            ->where(function ($query) use ($idBeneficiario): void {
                $query->where('b.estado', 'activo');
                if ($idBeneficiario !== null) {
                    $query->orWhere('b.id_beneficiario', $idBeneficiario);
                }
            })
            ->select('b.id_beneficiario')
            ->selectRaw($tieneGrupos
                ? "COALESCE(NULLIF(bm.razon_social, ''), NULLIF(bg.nombre_grupo, ''), TRIM(CONCAT(COALESCE(bf.nombre, ''), ' ', COALESCE(bf.apellido, '')))) AS nombre"
                : "COALESCE(NULLIF(bm.razon_social, ''), TRIM(CONCAT(COALESCE(bf.nombre, ''), ' ', COALESCE(bf.apellido, '')))) AS nombre")
            ->orderBy('nombre')
            ->get();

        $donaciones = DB::table('donaciones as d')
            ->join('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
            ->join('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->where('d.estado', 'verificada')
            ->select('d.id_donacion')
            ->selectRaw("tb.nombre AS tipo_donacion")
            ->selectRaw("COALESCE(dm.razon_social, CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, '')), dg.nombre_grupo, 'Anónimo') AS donador")
            ->selectRaw('c.nombre AS campana')
            ->addSelect('de.cantidad', 'de.unidad_medida')
            ->orderByDesc('d.id_donacion')
            ->get();

        return compact('donaciones', 'beneficiarios');
    }
}

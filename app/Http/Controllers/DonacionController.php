<?php

namespace App\Http\Controllers;

use App\Http\Requests\DonacionRequest;
use App\Models\Donacion;
use App\Services\DonacionWorkflowService;
use App\Services\PermisosUsuario;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use LogicException;

class DonacionController extends Controller
{
    public function __construct(private readonly DonacionWorkflowService $workflow)
    {
        $this->middleware('permiso:donaciones,ver')->only(['index', 'show']);
        $this->middleware('permiso:donaciones,crear')->only(['create', 'store']);
        $this->middleware('permiso:donaciones,editar')->only(['edit', 'update', 'cambiarEstado']);
        $this->middleware('permiso:donaciones,eliminar')->only('destroy');
    }

    public function index(Request $request): View
    {
        $estadisticas = DB::table('donaciones')
            ->selectRaw('COUNT(*) AS total')
            ->selectRaw("SUM(CASE WHEN estado = 'pendiente' THEN 1 ELSE 0 END) AS pendientes")
            ->selectRaw("SUM(CASE WHEN estado = 'recibida' THEN 1 ELSE 0 END) AS recibidas")
            ->selectRaw("SUM(CASE WHEN estado = 'verificada' THEN 1 ELSE 0 END) AS verificadas")
            ->selectRaw("SUM(CASE WHEN estado = 'rechazada' THEN 1 ELSE 0 END) AS rechazadas")
            ->first();

        $donaciones = DB::table('donaciones as d')
            ->leftJoin('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'd.id_usuario_registrador');
        if (Schema::hasTable('puntos_acopio')) {
            $donaciones->leftJoin('puntos_acopio as p', 'p.id_punto', '=', 'd.id_punto');
        }
        $donaciones = $donaciones
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->select('d.id_donacion', 'd.id_donador', 'd.fecha_recepcion', 'd.estado', 'd.evidencia_url', 'de.cantidad', 'de.unidad_medida', 'tb.nombre as producto')
            ->selectRaw((Schema::hasTable('puntos_acopio') ? "COALESCE(p.nombre, 'Punto no disponible')" : "'Punto no disponible'")." AS punto_acopio")
            ->selectRaw("COALESCE(c.nombre, 'Campaña no disponible') AS campana")
            ->selectRaw("CASE WHEN dn.id_donador IS NULL THEN 'Donador no disponible' ELSE COALESCE(NULLIF(dm.razon_social, ''), NULLIF(TRIM(CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, ''))), ''), NULLIF(dg.nombre_grupo, ''), 'Anónimo') END AS donador")
            ->selectRaw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(u.nombre, ''), ' ', COALESCE(u.apellido, ''))), ''), 'Usuario no disponible') AS registrado_por")
            ->when($request->filled('estado'), function ($query) use ($request): void {
                if ($request->input('estado') === 'por_verificar') {
                    $query->whereIn('d.estado', ['pendiente', 'recibida']);
                } else {
                    $query->where('d.estado', $request->input('estado'));
                }
            })
            ->when($request->filled('buscar'), function ($query) use ($request): void {
                $buscar = mb_strtolower(trim((string) $request->input('buscar')));
                $query->where(function ($q) use ($buscar): void {
                    $q->whereRaw('LOWER(tb.nombre) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(c.nombre) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(df.nombre) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(df.apellido) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(dm.razon_social) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(dg.nombre_grupo) LIKE ?', ['%'.$buscar.'%']);
                });
            })
            ->orderByDesc('d.id_donacion');
        $donaciones = $donaciones->paginate(15)->withQueryString();

        $datos = [
            'donaciones' => $donaciones,
            'filtroEstado' => $request->input('estado', ''),
            'totalDonaciones' => (int) $estadisticas->total,
            'donacionesPendientes' => (int) $estadisticas->pendientes,
            'donacionesRecibidas' => (int) $estadisticas->recibidas,
            'donacionesVerificadas' => (int) $estadisticas->verificadas,
            'donacionesRechazadas' => (int) $estadisticas->rechazadas,
        ];
        $usaPanelDirectiva = auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        );
        return $usaPanelDirectiva
            ? view('panel.donaciones.index', $datos)
            : view('donaciones', $datos);
    }

    public function create(): View
    {
        $datos = $this->formOptions();
        return auth()->check() && auth()->user()->esRol('superadmin')
            ? view('panel.donaciones.crear', $datos)
            : view('donaciones_nuevo', $datos);
    }

    public function store(DonacionRequest $request): RedirectResponse
    {
        $datos = $request->validated();

        try {
            $id = $this->workflow->crear($datos, (int) $request->user()->getAuthIdentifier());
        } catch (\Throwable $error) {
            Log::error('No se pudo registrar donación.', ['error' => $error->getMessage()]);
            return back()->withInput()->withErrors(['donacion' => 'No se pudo registrar la donación; revisa que sus referencias sigan activas.']);
        }

        $this->workflow->notificarNueva($id);
        return redirect()->route('donaciones.index')->with('success', 'Donación registrada correctamente.');
    }

    public function show(string $donacion): View
    {
        $detalle = DB::table('donaciones as d')
            ->leftJoin('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->where('d.id_donacion', $donacion)
            ->select('d.*', 'de.id_tipo_bien', 'de.descripcion', 'de.cantidad', 'de.unidad_medida', 'tb.nombre as producto')
            ->selectRaw("COALESCE(c.nombre, 'Campaña no disponible') AS campana")
            ->selectRaw("CASE WHEN dn.id_donador IS NULL THEN 'Donador no disponible' ELSE COALESCE(NULLIF(dm.razon_social, ''), NULLIF(TRIM(CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, ''))), ''), NULLIF(dg.nombre_grupo, ''), 'Anónimo') END AS donador")
            ->first();
        abort_unless($detalle, 404);
        $usaPanelDirectiva = auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        );
        return $usaPanelDirectiva
            ? view('panel.donaciones.detalle', ['donacion' => $detalle])
            : view('donaciones_detalle', ['donacion' => $detalle]);
    }

    public function constancia(Request $request, int $donacion, PermisosUsuario $permisos)
    {
        $usuario = $request->user();
        $registro = DB::table('donaciones as d')
            ->leftJoin('donadores as dn', 'dn.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'dn.id_donador')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'd.id_campana')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'd.id_usuario_registrador')
            ->where('d.id_donacion', $donacion)
            ->first([
                'd.id_donacion', 'd.id_donador', 'd.fecha_recepcion', 'd.estado',
                'dn.tipo_donante', 'df.nombre', 'df.apellido', 'dm.razon_social', 'dg.nombre_grupo',
                'de.cantidad', 'de.unidad_medida', 'tb.nombre as producto', 'c.nombre as campana',
                'u.nombre as receptor_nombre', 'u.apellido as receptor_apellido',
            ]);
        abort_if(! $registro, 404);

        if (! $permisos->usuarioPuede($usuario, 'donaciones', 'ver')) {
            abort_unless($usuario->tienePermiso('donations.view_own'), 403);
            $esPropia = DB::table('donadores')
                ->where('id_donador', $registro->id_donador)
                ->where('id_usuario', $usuario->id_usuario)
                ->exists();
            abort_unless($esPropia, 403);
        }

        $registro->donador = match ($registro->tipo_donante) {
            'persona' => trim(($registro->nombre ?? '').' '.($registro->apellido ?? '')),
            'organizacion' => $registro->razon_social,
            'grupo' => $registro->nombre_grupo,
            default => 'Donador anónimo',
        };
        $registro->recibio = trim(($registro->receptor_nombre ?? '').' '.($registro->receptor_apellido ?? '')) ?: 'No especificado';
        $registro->folio = 'ISK-REC-'.\Illuminate\Support\Carbon::parse($registro->fecha_recepcion)->format('Y').'-'.str_pad((string) $registro->id_donacion, 5, '0', STR_PAD_LEFT);

        return Pdf::loadView('pdf.constancia_donacion', ['donacion' => $registro])
            ->setPaper([0, 0, 612, 396])
            ->download("constancia-donacion-{$registro->folio}.pdf");
    }

    public function edit(string $donacion): View
    {
        $registro = Donacion::with('especie.tipoBien')->findOrFail($donacion);
        abort_unless($registro->estado === 'pendiente', 403, 'Solo se pueden editar donaciones pendientes.');

        $datos = $this->formOptions() + [
            'donacion' => $registro,
            'modoEdicion' => true,
        ];
        return auth()->check() && auth()->user()->esRol('superadmin')
            ? view('panel.donaciones.editar', $datos)
            : view('donaciones_editar', $datos);
    }

    public function update(DonacionRequest $request, string $donacion): RedirectResponse
    {
        $registro = Donacion::with('especie')->findOrFail($donacion);

        if ($request->exists('estado')) {
            $datos = $request->validated();
            try {
                $this->workflow->cambiarEstado(
                    (int) $registro->id_donacion,
                    $datos['estado'],
                    (int) $request->user()->getAuthIdentifier(),
                    $datos['motivo_rechazo'] ?? null
                );
            } catch (\Throwable $error) {
                Log::error('No se pudo cambiar el estado de donación.', ['id_donacion' => $donacion, 'error' => $error->getMessage()]);
                return back()->withErrors(['estado' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo actualizar el estado; no se guardaron cambios.']);
            }
            if ($datos['estado'] === 'verificada') {
                $this->workflow->notificarVerificada((int) $registro->id_donacion);
            }
            return redirect()->route('donaciones.index')->with('success', 'Estado de donación actualizado.');
        }

        abort_unless($registro->estado === 'pendiente', 403, 'Solo se pueden editar donaciones pendientes.');
        $datos = $request->validated();

        try {
            $this->workflow->actualizar((int) $registro->id_donacion, $datos);
        } catch (\Throwable $error) {
            Log::error('No se pudo editar donación.', ['id_donacion' => $donacion, 'error' => $error->getMessage()]);
            return back()->withInput()->withErrors(['donacion' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo actualizar la donación.']);
        }

        return redirect()->route('donaciones.index')->with('success', 'Donación actualizada correctamente.');
    }

    public function cambiarEstado(DonacionRequest $request, string $donacion): RedirectResponse
    {
        return $this->update($request, $donacion);
    }

    public function destroy(string $donacion): RedirectResponse
    {
        try {
            $this->workflow->eliminar((int) $donacion);
        } catch (\Throwable $error) {
            Log::error('No se pudo eliminar donación.', ['id_donacion' => $donacion, 'error' => $error->getMessage()]);
            return back()->withErrors(['donacion' => $error instanceof LogicException ? $error->getMessage() : 'No se pudo eliminar la donación.']);
        }

        return redirect()->route('donaciones.index')->with('success', 'Donación eliminada correctamente.');
    }

    private function formOptions(): array
    {
        return [
            'donadores' => DB::table('donadores as d')
                ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
                ->where('d.activo', true)
                ->select('d.id_donador')
                ->selectRaw("COALESCE(dm.razon_social, CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, '')), dg.nombre_grupo) AS nombre")
                ->orderBy('nombre')
                ->get(),
            'sinCuenta' => DB::table('donadores as d')
                ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
                ->where('d.activo', true)
                ->whereNull('d.id_usuario')
                ->select('d.id_donador')
                ->selectRaw("COALESCE(dm.razon_social, CONCAT(COALESCE(df.nombre, ''), ' ', COALESCE(df.apellido, '')), dg.nombre_grupo) AS nombre")
                ->orderBy('nombre')
                ->get(),
            'puntosAcopio' => DB::table('puntos_acopio')
                ->where('activo', true)
                ->orderBy('nombre')
                ->get(['id_punto', 'nombre', 'sede']),
            'campanas' => DB::table('campanas')->where('estado', 'activa')->orderBy('nombre')->get(['id_campana', 'nombre']),
            'todasCampanas' => DB::table('campanas')->orderBy('nombre')->get(['id_campana', 'nombre']),
            'tiposBien' => DB::table('tipos_bien')->where('activo', true)->orderBy('nombre')->get(['id_tipo_bien', 'nombre', 'unidad_medida']),
        ];
    }
}

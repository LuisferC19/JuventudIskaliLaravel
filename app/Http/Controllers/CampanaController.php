<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarEstadoCampanaRequest;
use App\Http\Requests\CampanaRequest;
use App\Models\Campana;
use App\Services\NotificacionService;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;

class CampanaController extends Controller
{
    private const TRANSICIONES = [
        'borrador' => ['activa'],
        'activa' => ['pausada', 'cerrada'],
        'pausada' => ['activa', 'cancelada'],
        'cerrada' => ['activa'],
        'cancelada' => [],
    ];

    public function __construct()
    {
        $this->middleware('permiso:campanas,ver')->only('index');
        $this->middleware('permiso:campanas,crear')->only('create', 'store');
        $this->middleware('permiso:campanas,editar')->only('edit', 'update', 'cambiarEstado', 'storeAvance', 'extender');
        $this->middleware('permiso:campanas,eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $conteosEstado = DB::table('campanas')
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado');
        $totalCampanas = (int) $conteosEstado->sum();
        $campanasBorrador = (int) ($conteosEstado['borrador'] ?? 0);
        $campanasActivas = (int) ($conteosEstado['activa'] ?? 0);
        $campanasPausadas = (int) ($conteosEstado['pausada'] ?? 0);
        $campanasCerradas = (int) ($conteosEstado['cerrada'] ?? 0);
        $campanasCanceladas = (int) ($conteosEstado['cancelada'] ?? 0);
        $consulta = Campana::with('creador');
        if ($request->filled('buscar')) {
            $buscar = mb_strtolower(trim((string) $request->input('buscar')));
            $consulta->where(function ($q) use ($buscar): void {
                $q->whereRaw('LOWER(nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(descripcion) LIKE ?', ['%'.$buscar.'%']);
            });
        }
        if ($request->filled('estado')) {
            $consulta->where('estado', (string) $request->input('estado'));
        }
        $usaPanelDirectiva = auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        );
        $campanas = $usaPanelDirectiva
            ? $consulta->orderByDesc('id_campana')->paginate(15)->withQueryString()
            : $consulta->orderByDesc('id_campana')->get();
        $acopiosPorCampana = DB::table('avances_campana')
            ->selectRaw('id_campana, COALESCE(SUM(cantidad_acopiada), 0) as total_acopiado')
            ->groupBy('id_campana')
            ->pluck('total_acopiado', 'id_campana');
        $avances = DB::table('avances_campana as a')
            ->leftJoin('campanas as c', 'c.id_campana', '=', 'a.id_campana')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'a.id_usuario')
            ->select(
                'a.id_avance',
                'a.descripcion',
                'a.porcentaje_avance',
                'a.cantidad_acopiada',
                'a.fecha_registro',
                'c.nombre as nombre_campana',
                DB::raw("CONCAT_WS(' ', u.nombre, u.apellido) AS reportado_por")
            )
            ->orderByDesc('a.fecha_registro')
            ->limit(5)
            ->get();

        $datos = compact(
            'campanas',
            'totalCampanas',
            'campanasBorrador',
            'campanasActivas',
            'campanasPausadas',
            'campanasCerradas',
            'campanasCanceladas',
            'acopiosPorCampana',
            'avances'
        );
        return $usaPanelDirectiva
            ? view('panel.campanas.index', $datos)
            : view('campanas', $datos);
    }

    public function create()
    {
        $datos = ['campana' => null];
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.campanas.crear', $datos)
            : view('campanas_nuevo', $datos);
    }

    public function store(CampanaRequest $request)
    {
        $datos = $request->validated();
        unset($datos['estado']);
        $datos['estado'] = 'borrador';
        $datos['id_usuario_creador'] = auth()->id();

        Campana::create($datos);

        return redirect()->route('campanas.index')
            ->with('success', 'Campaña creada correctamente.');
    }

    public function edit(string $campana)
    {
        $datos = [
            'campana' => Campana::findOrFail($campana),
        ];
        return auth()->check() && (
            auth()->user()->esRol('superadmin')
            || auth()->user()->esRol('directiva')
        )
            ? view('panel.campanas.editar', $datos)
            : view('campanas_editar', $datos);
    }

    public function update(CampanaRequest $request, string $campana)
    {
        $datos = $request->validated();
        unset($datos['estado']);

        DB::transaction(function () use ($campana, $datos): void {
            $registro = Campana::lockForUpdate()->findOrFail($campana);
            $registro->update($datos);
        });

        return redirect()->route('campanas.index')
            ->with('success', 'Campaña actualizada correctamente.');
    }

    public function destroy(string $campana)
    {
        try {
            DB::transaction(function () use ($campana): void {
                $registro = Campana::lockForUpdate()->findOrFail($campana);

                if ($registro->estado !== 'borrador') {
                    throw new \DomainException('Solo se pueden eliminar campañas en borrador.');
                }

                $registro->delete();
            });
        } catch (\DomainException $exception) {
            return redirect()->route('campanas.index')->with('error', $exception->getMessage());
        } catch (QueryException $exception) {
            Log::error('No se pudo eliminar la campaña por sus registros relacionados.', [
                'id_campana' => $campana,
                'exception' => $exception,
            ]);

            return redirect()->route('campanas.index')
                ->with('error', 'No se puede eliminar la campaña porque tiene registros relacionados.');
        }

        return redirect()->route('campanas.index')->with('success', 'Campaña eliminada correctamente.');
    }

    public function cambiarEstado(CambiarEstadoCampanaRequest $request, string $campana)
    {
        $datos = $request->validated();

        $resultado = DB::transaction(function () use ($campana, $datos): array {
            $registro = Campana::lockForUpdate()->findOrFail($campana);
            $nuevoEstado = $datos['estado'];

            if (! in_array($nuevoEstado, self::TRANSICIONES[$registro->estado] ?? [], true)) {
                return ['actualizada' => false];
            }

            $registro->estado = $nuevoEstado;
            $registro->save();

            return [
                'actualizada' => true,
                'activar' => $nuevoEstado === 'activa',
                'id' => (int) $registro->id_campana,
                'nombre' => $registro->nombre,
                'fecha_cierre' => $registro->fecha_cierre->format('Y-m-d'),
            ];
        });

        if (! $resultado['actualizada']) {
            return redirect()->route('campanas.index')
                ->with('error', 'La transición solicitada no está permitida para el estado actual.');
        }

        if ($resultado['activar']) {
            $this->notificarCampanaActiva(
                $resultado['id'],
                $resultado['nombre'],
                $resultado['fecha_cierre']
            );
        }

        return redirect()->route('campanas.index')->with('success', 'Estado de campaña actualizado.');
    }

    public function storeAvance(Request $request, string $campana)
    {
        $registro = Campana::findOrFail($campana);
        $datos = $request->validate([
            'cantidad_acopiada' => ['required', 'numeric', 'gt:0', 'max:9999999999.99'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ], [
            'cantidad_acopiada.required' => 'Escribe la cantidad acopiada.',
            'cantidad_acopiada.gt' => 'La cantidad debe ser mayor que cero.',
        ]);

        DB::transaction(function () use ($registro, $datos): void {
            $acopioActual = (float) DB::table('avances_campana')
                ->where('id_campana', $registro->id_campana)
                ->sum('cantidad_acopiada');
            $nuevoTotal = $acopioActual + (float) $datos['cantidad_acopiada'];
            $meta = (float) $registro->meta_cantidad;
            $porcentaje = $meta > 0 ? min(100, round(($nuevoTotal / $meta) * 100, 2)) : 0;

            DB::table('avances_campana')->insert([
                'id_campana' => $registro->id_campana,
                'id_usuario' => auth()->id(),
                'descripcion' => trim((string) ($datos['descripcion'] ?? '')) ?: 'Avance registrado desde el panel',
                'porcentaje_avance' => $porcentaje,
                'cantidad_acopiada' => $datos['cantidad_acopiada'],
                'fecha_registro' => now(),
            ]);
        });

        return redirect()->route('campanas.index')->with('success', 'Avance registrado correctamente.');
    }

    public function extender(Request $request, string $campana)
    {
        $registro = Campana::findOrFail($campana);
        $datos = $request->validate([
            'fecha_cierre' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$registro->fecha_inicio->format('Y-m-d')],
        ], [
            'fecha_cierre.required' => 'Selecciona la nueva fecha de cierre.',
            'fecha_cierre.after_or_equal' => 'La fecha de cierre no puede ser anterior al inicio de la campaña.',
        ]);

        $registro->update(['fecha_cierre' => $datos['fecha_cierre']]);

        return redirect()->route('campanas.index')->with('success', 'Fecha de cierre actualizada.');
    }

    private function notificarCampanaActiva(int $idCampana, string $nombre, string $fechaCierre): void
    {
        app(NotificacionService::class)->campanaActiva($idCampana, $nombre, $fechaCierre);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\HistorialAcceso;
use App\Services\PuntosService;
use App\Services\TarjetaCumpleanosService;
use App\Services\VoluntarioWorkflowService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class PortalVoluntarioController extends Controller
{
    public function index(Request $request, PuntosService $puntos): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $bolsa = $puntos->bolsaDe((int) $voluntario->id_voluntario);
        $campamento = DB::table('campamentos')
            ->where('estado', 'abierto')
            ->whereDate('fecha_inicio', '>=', now()->toDateString())
            ->where(function ($query) use ($voluntario): void {
                $query->where('zona', 'ambas')->orWhere('zona', $voluntario->zona_asignada);
                if ($voluntario->zona_asignada === 'ambas') {
                    $query->orWhereIn('zona', ['san_martin', 'tlaxcala']);
                }
            })
            ->orderBy('fecha_inicio')
            ->first();
        $puntosRestantes = $campamento
            ? max(0, (int) $campamento->umbral_puntos - (int) $bolsa->puntos_campamento)
            : null;
        $actividades = DB::table('actividad_inscripciones as i')
            ->join('actividades as a', 'a.id_actividad', '=', 'i.id_actividad')
            ->where('i.id_voluntario', $voluntario->id_voluntario)
            ->where('i.estado', 'inscrito')
            ->where('a.fecha_inicio', '>=', now())
            ->whereIn('a.estado', ['planeada', 'en_curso'])
            ->orderBy('a.fecha_inicio')
            ->limit(3)
            ->get(['a.id_actividad', 'a.titulo', 'a.fecha_inicio', 'a.zona']);
        $notificaciones = DB::table('notificaciones')
            ->where('id_usuario', $request->user()->id_usuario)
            ->whereIn('canal', ['web', 'web,app'])
            ->orderByDesc('fecha_envio')
            ->limit(5)
            ->get(['id_notificacion', 'asunto', 'mensaje', 'fecha_envio']);

        return view('portal.voluntario', compact(
            'voluntario', 'bolsa', 'campamento', 'puntosRestantes', 'actividades', 'notificaciones'
        ));
    }

    public function actividades(Request $request): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $filtros = $request->validate([
            'sede' => ['nullable', 'in:san_martin,tlaxcala,todas'],
            'mes' => ['nullable', 'integer', 'between:1,12'],
        ]);
        $actividades = DB::table('actividades as a')
            ->leftJoin('actividad_inscripciones as i', function ($join) use ($voluntario): void {
                $join->on('i.id_actividad', '=', 'a.id_actividad')
                    ->where('i.id_voluntario', '=', $voluntario->id_voluntario);
            })
            ->whereIn('a.estado', ['planeada', 'en_curso'])
            ->where('a.fecha_inicio', '>=', now())
            ->when(($filtros['sede'] ?? 'todas') !== 'todas', function ($query) use ($filtros): void {
                $query->where(function ($zona) use ($filtros): void {
                    $zona->where('a.zona', $filtros['sede'])->orWhere('a.zona', 'ambas');
                });
            })
            ->when(isset($filtros['mes']), fn ($query) => $query->whereMonth('a.fecha_inicio', $filtros['mes']))
            ->orderBy('a.fecha_inicio')
            ->get([
                'a.id_actividad', 'a.titulo', 'a.descripcion', 'a.fecha_inicio', 'a.fecha_fin',
                'a.zona', 'a.puntos', 'i.estado as estado_inscripcion',
            ]);

        return view('portal.actividades', compact('actividades', 'filtros'));
    }

    public function inscribir(Request $request, int $actividad, VoluntarioWorkflowService $workflow): JsonResponse|RedirectResponse
    {
        try {
            $workflow->inscribir((int) $this->voluntarioAutenticado($request)->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            return $this->respuestaInscripcion($request, false, $exception->getMessage());
        }

        return $this->respuestaInscripcion($request, true, 'Te inscribiste correctamente en la actividad.');
    }

    public function cancelarInscripcion(Request $request, int $actividad, VoluntarioWorkflowService $workflow): JsonResponse|RedirectResponse
    {
        try {
            $workflow->cancelarInscripcion((int) $this->voluntarioAutenticado($request)->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            return $this->respuestaInscripcion($request, false, $exception->getMessage());
        }

        return $this->respuestaInscripcion($request, true, 'Cancelaste tu inscripción.');
    }

    public function credencial(Request $request, int $actividad, VoluntarioWorkflowService $workflow): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $registro = DB::table('actividades')->where('id_actividad', $actividad)->first();
        abort_if(! $registro, 404);
        $credencial = null;
        $mensaje = null;
        try {
            $credencial = $workflow->emitirCredencial((int) $voluntario->id_voluntario, $actividad);
        } catch (DomainException $exception) {
            $mensaje = $exception->getMessage();
        }

        return view('portal.credencial', [
            'actividad' => $registro,
            'credencial' => $credencial,
            'mensaje' => $mensaje,
        ]);
    }

    public function tarjeta(Request $request, TarjetaCumpleanosService $tarjetas): Response
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $pdf = $tarjetas->generar((int) $voluntario->id_voluntario);

        return response()->streamDownload(
            static fn () => print $pdf,
            'tarjeta-cumpleanos.pdf',
            ['Content-Type' => 'application/pdf']
        );
    }

    public function premios(Request $request, PuntosService $puntos): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $bolsa = $puntos->bolsaDe((int) $voluntario->id_voluntario);
        $premios = DB::table('cat_premios')
            ->where('activo', true)
            ->orderBy('costo_puntos')
            ->get();
        $canjes = DB::table('canjes_premios as c')
            ->join('cat_premios as p', 'p.id_premio', '=', 'c.id_premio')
            ->where('c.id_voluntario', $voluntario->id_voluntario)
            ->orderByDesc('c.fecha_solicitud')
            ->get(['c.id_canje', 'c.estado', 'c.fecha_solicitud', 'c.puntos_usados', 'p.nombre as premio']);

        return view('portal.premios', compact('bolsa', 'premios', 'canjes'));
    }

    public function canjear(Request $request, int $premio, PuntosService $puntos): RedirectResponse
    {
        $voluntario = $this->voluntarioAutenticado($request);
        try {
            $puntos->canjear(
                (int) $voluntario->id_voluntario,
                $premio,
                (int) $request->user()->id_usuario
            );
        } catch (DomainException $exception) {
            $mensaje = str_replace(
                'El voluntario no tiene puntos canjeables suficientes para este premio.',
                'No tienes puntos canjeables suficientes para este premio.',
                $exception->getMessage()
            );

            return back()->with('error', $mensaje);
        }

        return back()->with('success', 'Tu solicitud de canje quedó registrada.');
    }

    public function puntos(Request $request): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $idVoluntario = (int) $voluntario->id_voluntario;
        $movimientos = DB::table('movimientos_puntos as m')
            ->leftJoin('actividades as a', 'a.id_actividad', '=', 'm.id_actividad')
            ->where('m.id_voluntario', $idVoluntario)
            ->orderByDesc('m.fecha')
            ->orderByDesc('m.id_movimiento_puntos')
            ->paginate(15, [
                'm.id_movimiento_puntos', 'm.tipo', 'm.puntos_canjeables', 'm.puntos_campamento',
                'm.motivo', 'm.fecha', 'a.titulo as actividad',
            ]);
        $resumen = [
            'ganados' => (int) DB::table('movimientos_puntos')
                ->where('id_voluntario', $idVoluntario)
                ->where('tipo', 'asistencia')
                ->sum('puntos_canjeables'),
            'canjeados' => (int) DB::table('movimientos_puntos')
                ->where('id_voluntario', $idVoluntario)
                ->where('tipo', 'canje')
                ->sum(DB::raw('ABS(puntos_canjeables)')),
            'faltas' => (int) DB::table('penalizaciones_asistencia')
                ->where('id_voluntario', $idVoluntario)
                ->where('tipo', 'inasistencia_injustificada')
                ->where('anulada', false)
                ->count(),
        ];

        return view('portal.puntos', compact('movimientos', 'resumen'));
    }

    public function campamentos(Request $request, PuntosService $puntos): View
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $idVoluntario = (int) $voluntario->id_voluntario;
        $bolsa = $puntos->bolsaDe($idVoluntario);
        $campamentos = DB::table('campamentos')
            ->where('estado', 'abierto')
            ->whereDate('fecha_inicio', '>=', now()->toDateString())
            ->where(function ($query) use ($voluntario): void {
                $query->where('zona', 'ambas')->orWhere('zona', $voluntario->zona_asignada);
                if ($voluntario->zona_asignada === 'ambas') {
                    $query->orWhereIn('zona', ['san_martin', 'tlaxcala']);
                }
            })
            ->orderBy('fecha_inicio')
            ->get()
            ->map(function ($campamento) use ($puntos, $idVoluntario, $bolsa): object {
                $campamento->califica = $puntos->calificaCampamento($idVoluntario, (int) $campamento->umbral_puntos);
                $campamento->restantes = max(0, (int) $campamento->umbral_puntos - (int) $bolsa->puntos_campamento);
                $campamento->progreso = min(100, (int) round(
                    (int) $bolsa->puntos_campamento / max(1, (int) $campamento->umbral_puntos) * 100
                ));

                return $campamento;
            });

        return view('portal.campamentos', compact('campamentos', 'bolsa'));
    }

    public function perfil(Request $request): View
    {
        return view('portal.perfil', ['voluntario' => $this->voluntarioAutenticado($request)]);
    }

    public function actualizarPerfil(Request $request): RedirectResponse
    {
        $voluntario = $this->voluntarioAutenticado($request);
        $datos = $request->validate([
            'telefono_contacto' => ['nullable', 'string', 'max:20'],
            'disponibilidad' => ['required', 'in:tiempo_completo,medio_tiempo,fines_semana,bajo_demanda'],
        ]);
        DB::table('voluntarios')
            ->where('id_voluntario', $voluntario->id_voluntario)
            ->update($datos);

        return back()->with('success', 'Tus datos de contacto se actualizaron.');
    }

    public function actualizarContrasena(Request $request): RedirectResponse
    {
        $this->voluntarioAutenticado($request);
        $datos = $request->validate([
            'contrasena_actual' => ['required', 'string'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ]);
        $usuario = $request->user();
        if (! Hash::check($datos['contrasena_actual'], $usuario->contrasena_hash)) {
            return back()->withErrors(['contrasena_actual' => 'La contraseña actual no es correcta.']);
        }
        $usuario->contrasena_hash = Hash::make($datos['contrasena']);
        $usuario->save();
        HistorialAcceso::create([
            'id_usuario' => $usuario->id_usuario,
            'tipo_accion' => 'cambio_contrasena',
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255),
            'exitoso' => true,
        ]);

        return back()->with('success', 'Tu contraseña se actualizó correctamente.');
    }

    private function voluntarioAutenticado(Request $request): object
    {
        $voluntario = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.id_usuario', (int) $request->user()->id_usuario)
            ->where('v.activo', true)
            ->select('v.*', 'u.nombre', 'u.apellido', 'u.email')
            ->first();
        abort_unless($voluntario, 404, 'No se encontró un perfil de voluntariado activo.');

        return $voluntario;
    }

    private function respuestaInscripcion(Request $request, bool $correcta, string $mensaje): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => $correcta, 'message' => $mensaje], $correcta ? 200 : 422);
        }

        return back()->with($correcta ? 'success' : 'error', $mensaje);
    }
}

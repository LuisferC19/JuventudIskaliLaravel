<?php

namespace App\Http\Controllers;

use App\Http\Requests\CanjeRequest;
use App\Http\Requests\CampamentoRequest;
use App\Http\Requests\PenalizacionRequest;
use App\Http\Requests\PremioRequest;
use App\Services\PuntosService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GamificacionController extends Controller
{
    public function index(Request $request, PuntosService $puntos): View
    {
        $zonasVisibles = $request->user()->zonasVisibles();
        $reconocimientos = DB::table('reconocimientos as r')
            ->leftJoin('donadores as d', 'd.id_donador', '=', 'r.id_donador')
            ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
            ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
            ->leftJoin('usuarios as ur', 'ur.id_usuario', '=', 'r.id_usuario')
            ->orderByDesc('r.fecha_emision')
            ->get([
                'r.id_reconocimiento',
                'r.folio',
                'r.tipo',
                'r.nivel',
                'r.id_donador',
                'r.id_usuario',
                'r.fecha_emision',
                'df.nombre as donador_nombre',
                'df.apellido as donador_apellido',
                'dm.razon_social',
                'dg.nombre_grupo',
                'ur.nombre as usuario_nombre',
                'ur.apellido as usuario_apellido',
            ])
            ->map(function ($reconocimiento): object {
                $receptor = $reconocimiento->razon_social
                    ?? $reconocimiento->nombre_grupo
                    ?? trim(($reconocimiento->donador_nombre ?? '').' '.($reconocimiento->donador_apellido ?? ''));
                if ($receptor === null || trim($receptor) === '') {
                    $receptor = trim(($reconocimiento->usuario_nombre ?? '').' '.($reconocimiento->usuario_apellido ?? ''));
                }
                $reconocimiento->receptor = $receptor ?: '—';

                return $reconocimiento;
            });

        $consultaBolsas = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->leftJoin('bolsa_voluntario as b', 'b.id_voluntario', '=', 'v.id_voluntario')
            ->where('v.activo', true)
            ->orderBy('u.nombre')
            ->orderBy('u.apellido');
        if ($zonasVisibles !== null) {
            $consultaBolsas->whereIn('v.zona_asignada', $zonasVisibles);
        }
        $bolsas = $consultaBolsas->get([
                'v.id_voluntario',
                'v.zona_asignada',
                'u.nombre',
                'u.apellido',
                'b.puntos_canjeables',
                'b.puntos_campamento',
                'b.faltas_injustificadas',
                'b.campamento_bloqueado',
            ])
            ->map(function ($voluntario) use ($puntos): object {
                $voluntario->puntos_canjeables = (int) ($voluntario->puntos_canjeables ?? 0);
                $voluntario->puntos_campamento = (int) ($voluntario->puntos_campamento ?? 0);
                $voluntario->faltas_injustificadas = (int) ($voluntario->faltas_injustificadas ?? 0);
                $voluntario->campamento_bloqueado = (bool) ($voluntario->campamento_bloqueado ?? false);
                $voluntario->campamentos_calificados = $puntos
                    ->campamentosParaVoluntario((int) $voluntario->id_voluntario)
                    ->count();

                return $voluntario;
            });

        $campamentos = DB::table('campamentos')
            ->orderBy('fecha_inicio')
            ->get()
            ->map(function ($campamento) use ($puntos, $zonasVisibles): object {
                $voluntariosQueCalifican = $puntos->voluntariosQueCalifican((int) $campamento->id_campamento);
                if ($zonasVisibles !== null) {
                    $voluntariosQueCalifican = $voluntariosQueCalifican
                        ->whereIn('zona_asignada', $zonasVisibles)
                        ->values();
                }
                $campamento->voluntarios_que_califican = $voluntariosQueCalifican;
                $campamento->total_calificados = $campamento->voluntarios_que_califican->count();

                return $campamento;
            });

        $consultaPenalizaciones = DB::table('penalizaciones_asistencia as p')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'p.id_voluntario')
            ->join('usuarios as uv', 'uv.id_usuario', '=', 'v.id_usuario')
            ->join('actividades as a', 'a.id_actividad', '=', 'p.id_actividad')
            ->orderByDesc('p.fecha');
        if ($zonasVisibles !== null) {
            $consultaPenalizaciones->whereIn('v.zona_asignada', $zonasVisibles);
        }
        $penalizaciones = $consultaPenalizaciones->get([
            'p.*',
            'uv.nombre as voluntario_nombre',
            'uv.apellido as voluntario_apellido',
            'a.titulo as actividad_titulo',
        ]);

        $consultaAusencias = DB::table('asistencia_voluntarios as av')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'av.id_voluntario')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->join('actividades as a', 'a.id_actividad', '=', 'av.id_actividad')
            ->where('av.presente', false)
            ->where('a.estado', 'completada')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('penalizaciones_asistencia as p')
                    ->whereColumn('p.id_voluntario', 'av.id_voluntario')
                    ->whereColumn('p.id_actividad', 'av.id_actividad');
            })
            ->orderByDesc('a.fecha_inicio');
        if ($zonasVisibles !== null) {
            $consultaAusencias->whereIn('v.zona_asignada', $zonasVisibles);
        }
        $ausenciasPendientes = $consultaAusencias->get([
            'av.id_asistencia',
            'av.id_voluntario',
            'av.id_actividad',
            'u.nombre as voluntario_nombre',
            'u.apellido as voluntario_apellido',
            'a.titulo as actividad_titulo',
            'a.fecha_inicio',
        ]);
        $inscritosSinAsistencia = DB::table('actividad_inscripciones as i')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'i.id_voluntario')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->join('actividades as a', 'a.id_actividad', '=', 'i.id_actividad')
            ->where('i.estado', 'inscrito')
            ->where('a.estado', 'completada')
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('asistencia_voluntarios as av')
                    ->whereColumn('av.id_voluntario', 'i.id_voluntario')
                    ->whereColumn('av.id_actividad', 'i.id_actividad')
                    ->where('av.presente', true);
            })
            ->whereNotExists(function ($query): void {
                $query->selectRaw('1')
                    ->from('penalizaciones_asistencia as p')
                    ->whereColumn('p.id_voluntario', 'i.id_voluntario')
                    ->whereColumn('p.id_actividad', 'i.id_actividad');
            })
            ->when($zonasVisibles !== null, fn ($query) => $query->whereIn('v.zona_asignada', $zonasVisibles))
            ->orderByDesc('a.fecha_inicio')
            ->get([
                DB::raw('NULL as id_asistencia'),
                'i.id_voluntario',
                'i.id_actividad',
                'u.nombre as voluntario_nombre',
                'u.apellido as voluntario_apellido',
                'a.titulo as actividad_titulo',
                'a.fecha_inicio',
            ]);
        $ausenciasPendientes = $ausenciasPendientes
            ->merge($inscritosSinAsistencia)
            ->unique(fn ($ausencia): string => $ausencia->id_voluntario.':'.$ausencia->id_actividad)
            ->sortByDesc('fecha_inicio')
            ->values();

        $bolsaSeleccionada = in_array($request->query('bolsa'), ['b1', 'b2'], true)
            ? $request->query('bolsa')
            : 'b2';
        $ranking = $bolsas
            ->sortByDesc($bolsaSeleccionada === 'b1' ? 'puntos_canjeables' : 'puntos_campamento')
            ->values();

        return view('panel.gamificacion.index', [
            'donadores' => DB::table('donadores as d')
                ->leftJoin('donadores_fisicos as df', 'df.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_morales as dm', 'dm.id_donador', '=', 'd.id_donador')
                ->leftJoin('donadores_grupos as dg', 'dg.id_donador', '=', 'd.id_donador')
                ->where('d.activo', true)
                ->orderBy('d.id_donador')
                ->get(['d.id_donador', 'd.tipo_donante', 'df.nombre', 'df.apellido', 'dm.razon_social', 'dg.nombre_grupo'])
                ->map(function ($donador): object {
                    $donador->nombre = match ($donador->tipo_donante) {
                        'persona' => trim(($donador->nombre ?? '').' '.($donador->apellido ?? '')),
                        'organizacion' => $donador->razon_social,
                        'grupo' => $donador->nombre_grupo,
                        default => 'Donador anónimo',
                    };
                    return $donador;
                }),
            'campanasDiploma' => DB::table('campanas')->orderBy('nombre')->get(['id_campana', 'nombre']),
            'niveles' => DB::table('niveles_gamificacion')->orderBy('puntos_minimos')->get(),
            'insignias' => DB::table('insignias')->orderBy('nombre')->get(),
            'imagenesNiveles' => $this->imagenesCatalogo('niveles'),
            'imagenesInsignias' => $this->imagenesCatalogo('insignias'),
            'reconocimientos' => $reconocimientos,
            'bolsas' => $bolsas,
            'ranking' => $ranking,
            'bolsaSeleccionada' => $bolsaSeleccionada,
            'campamentos' => $campamentos,
            'penalizaciones' => $penalizaciones,
            'ausenciasPendientes' => $ausenciasPendientes,
            'actividades' => DB::table('actividades')->orderByDesc('fecha_inicio')->get([
                'id_actividad',
                'titulo',
                'fecha_inicio',
            ]),
            'premios' => DB::table('cat_premios')->orderBy('nombre')->get(),
            'imagenesPremios' => $this->imagenesCatalogo('premios'),
            'canjes' => DB::table('canjes_premios as c')
                ->join('voluntarios as v', 'v.id_voluntario', '=', 'c.id_voluntario')
                ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
                ->join('cat_premios as p', 'p.id_premio', '=', 'c.id_premio')
                ->orderByDesc('c.fecha_solicitud')
                ->get([
                    'c.*',
                    'u.nombre as voluntario_nombre',
                    'u.apellido as voluntario_apellido',
                    'p.nombre as premio_nombre',
                ]),
            'totalNiveles' => DB::table('niveles_gamificacion')->count(),
            'insigniasActivas' => DB::table('insignias')->where('activa', true)->count(),
            'reconocimientosEmitidos' => DB::table('reconocimientos')->count(),
            'donadoresConNivel' => DB::table('donadores')->whereNotNull('id_nivel')->count(),
            'umbralDefecto' => (int) config('iskali.umbral_defecto'),
        ]);
    }

    public function crearAjustePuntos(Request $request): View
    {
        $consulta = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('v.activo', true)
            ->orderBy('u.nombre')
            ->orderBy('u.apellido');
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $consulta->whereIn('v.zona_asignada', $zonasVisibles);
        }

        return view('panel.gamificacion.ajuste-form', [
            'voluntarios' => $consulta->get([
                'v.id_voluntario',
                'v.zona_asignada',
                'u.nombre',
                'u.apellido',
            ]),
            'idVoluntario' => $request->query('id_voluntario'),
        ]);
    }

    public function storeAjustePuntos(Request $request, PuntosService $puntos): RedirectResponse
    {
        $datos = $request->validate([
            'id_voluntario' => [
                'required',
                'integer',
                Rule::exists('voluntarios', 'id_voluntario')->where('activo', true),
            ],
            'bolsa' => ['required', Rule::in(['b1', 'b2', 'ambas'])],
            'ajuste' => ['required', 'integer', 'between:-2147483648,2147483647', 'not_in:0'],
            'motivo' => ['required', 'string', 'max:255'],
        ]);
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $zona = DB::table('voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->value('zona_asignada');
            abort_unless(in_array($zona, $zonasVisibles, true), 403);
        }

        try {
            $puntos->ajustar(
                (int) $datos['id_voluntario'],
                $datos['bolsa'],
                (int) $datos['ajuste'],
                $datos['motivo'],
                $request->user()->id_usuario
            );
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index')->with('success', 'Puntos ajustados correctamente.');
    }

    public function crearNivel(): View
    {
        return view('panel.gamificacion.nivel-form', [
            'nivel' => null,
            'imagenes' => $this->imagenesCatalogo('niveles'),
        ]);
    }

    public function editarNivel(int $nivel): View
    {
        $registro = DB::table('niveles_gamificacion')->where('id_nivel', $nivel)->first();
        abort_unless($registro, 404);

        return view('panel.gamificacion.nivel-form', [
            'nivel' => $registro,
            'imagenes' => $this->imagenesCatalogo('niveles'),
        ]);
    }

    public function storeNivel(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', 'unique:niveles_gamificacion,nombre'],
            'puntos_minimos' => ['required', 'integer', 'min:0', 'unique:niveles_gamificacion,puntos_minimos'],
            'puntos_maximos' => ['nullable', 'integer', 'gt:puntos_minimos'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_catalogo' => ['nullable', 'string', Rule::in($this->imagenesCatalogo('niveles'))],
        ]);
        $datos['imagen_url'] = $this->guardarImagen($request, 'niveles', null);
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('niveles_gamificacion')->insert($datos);

        return redirect()->route('gamificacion.index')->with('success', 'Nivel creado correctamente.');
    }

    public function updateNivel(Request $request, int $nivel): RedirectResponse
    {
        $registro = DB::table('niveles_gamificacion')->where('id_nivel', $nivel)->first();
        abort_unless($registro, 404);
        $imagenAnterior = $registro->imagen_url;
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:50', Rule::unique('niveles_gamificacion', 'nombre')->ignore($nivel, 'id_nivel')],
            'puntos_minimos' => ['required', 'integer', 'min:0', Rule::unique('niveles_gamificacion', 'puntos_minimos')->ignore($nivel, 'id_nivel')],
            'puntos_maximos' => ['nullable', 'integer', 'gt:puntos_minimos'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_catalogo' => ['nullable', 'string', Rule::in($this->imagenesCatalogo('niveles'))],
        ]);
        $datos['imagen_url'] = $this->guardarImagen($request, 'niveles', $registro->imagen_url);
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('niveles_gamificacion')->where('id_nivel', $nivel)->update($datos);
        if ($imagenAnterior !== $datos['imagen_url']) {
            $this->eliminarImagenPersonalizada($imagenAnterior, 'niveles');
        }

        return redirect()->route('gamificacion.index')->with('success', 'Nivel actualizado correctamente.');
    }

    public function destroyNivel(int $nivel): RedirectResponse
    {
        $registro = DB::table('niveles_gamificacion')->where('id_nivel', $nivel)->first();
        abort_unless($registro, 404);
        DB::transaction(function () use ($nivel): void {
            DB::table('donadores')->where('id_nivel', $nivel)->update(['id_nivel' => null]);
            DB::table('niveles_gamificacion')->where('id_nivel', $nivel)->delete();
        });
        $this->eliminarImagenPersonalizada($registro->imagen_url, 'niveles');

        return redirect()->route('gamificacion.index')->with('success', 'Nivel eliminado correctamente.');
    }

    public function crearInsignia(): View
    {
        return view('panel.gamificacion.insignia-form', [
            'insignia' => null,
            'imagenes' => $this->imagenesCatalogo('insignias'),
        ]);
    }

    public function editarInsignia(int $insignia): View
    {
        $registro = DB::table('insignias')->where('id_insignia', $insignia)->first();
        abort_unless($registro, 404);

        return view('panel.gamificacion.insignia-form', [
            'insignia' => $registro,
            'imagenes' => $this->imagenesCatalogo('insignias'),
        ]);
    }

    public function storeInsignia(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:insignias,nombre'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'puntos_otorgados' => ['required', 'integer', 'min:0'],
            'activa' => ['required', 'boolean'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_catalogo' => ['nullable', 'string', Rule::in($this->imagenesCatalogo('insignias'))],
        ]);
        $datos['imagen_url'] = $this->guardarImagen($request, 'insignias', null);
        $datos['activa'] = $request->boolean('activa');
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('insignias')->insert($datos);

        return redirect()->route('gamificacion.index')->with('success', 'Insignia creada correctamente.');
    }

    public function updateInsignia(Request $request, int $insignia): RedirectResponse
    {
        $registro = DB::table('insignias')->where('id_insignia', $insignia)->first();
        abort_unless($registro, 404);
        $imagenAnterior = $registro->imagen_url;
        $datos = $request->validate([
            'nombre' => ['required', 'string', 'max:100', Rule::unique('insignias', 'nombre')->ignore($insignia, 'id_insignia')],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'puntos_otorgados' => ['required', 'integer', 'min:0'],
            'activa' => ['required', 'boolean'],
            'imagen' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'imagen_catalogo' => ['nullable', 'string', Rule::in($this->imagenesCatalogo('insignias'))],
        ]);
        $datos['imagen_url'] = $this->guardarImagen($request, 'insignias', $registro->imagen_url);
        $datos['activa'] = $request->boolean('activa');
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('insignias')->where('id_insignia', $insignia)->update($datos);
        if ($imagenAnterior !== $datos['imagen_url']) {
            $this->eliminarImagenPersonalizada($imagenAnterior, 'insignias');
        }

        return redirect()->route('gamificacion.index')->with('success', 'Insignia actualizada correctamente.');
    }

    public function destroyInsignia(int $insignia): RedirectResponse
    {
        $registro = DB::table('insignias')->where('id_insignia', $insignia)->first();
        abort_unless($registro, 404);
        DB::table('insignias')->where('id_insignia', $insignia)->delete();
        $this->eliminarImagenPersonalizada($registro->imagen_url, 'insignias');

        return redirect()->route('gamificacion.index')->with('success', 'Insignia eliminada correctamente.');
    }

    private function imagenesCatalogo(string $tipo): array
    {
        $rutas = glob(public_path('img/diseno/'.$tipo.'/*.png')) ?: [];

        return collect($rutas)
            ->map(fn (string $ruta): string => 'img/diseno/'.$tipo.'/'.basename($ruta))
            ->values()
            ->all();
    }

    private function guardarImagen(Request $request, string $tipo, ?string $actual): ?string
    {
        if ($request->hasFile('imagen')) {
            return $request->file('imagen')->store('gamificacion/'.$tipo, 'public');
        }
        if ($request->filled('imagen_catalogo')) {
            return $request->string('imagen_catalogo')->toString();
        }

        return $actual;
    }

    private function eliminarImagenPersonalizada(?string $imagen, string $tipo): void
    {
        if ($imagen && str_starts_with($imagen, 'gamificacion/'.$tipo.'/')) {
            Storage::disk('public')->delete($imagen);
        }
    }

    public function storeCampamento(CampamentoRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['id_usuario_creador'] = $request->user()->id_usuario;
        $datos['created_at'] = now();
        DB::table('campamentos')->insert($datos);

        return redirect()->route('gamificacion.index', ['tab' => 'campamentos'])->with('success', 'Campamento creado correctamente.');
    }

    public function updateCampamento(CampamentoRequest $request, int $campamento): RedirectResponse
    {
        abort_unless(DB::table('campamentos')->where('id_campamento', $campamento)->exists(), 404);
        DB::table('campamentos')
            ->where('id_campamento', $campamento)
            ->update($request->validated());

        return redirect()->route('gamificacion.index', ['tab' => 'campamentos'])->with('success', 'Campamento actualizado correctamente.');
    }

    public function destroyCampamento(int $campamento): RedirectResponse
    {
        abort_unless(DB::table('campamentos')->where('id_campamento', $campamento)->exists(), 404);
        DB::table('campamentos')->where('id_campamento', $campamento)->delete();

        return redirect()->route('gamificacion.index', ['tab' => 'campamentos'])->with('success', 'Campamento eliminado correctamente.');
    }

    public function storePremio(PremioRequest $request): RedirectResponse
    {
        $datos = $request->validated();
        $datos['activo'] = $request->has('activo') ? $request->boolean('activo') : true;
        $datos['imagen_url'] = $this->guardarImagen($request, 'premios', null);
        $datos['created_at'] = now();
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('cat_premios')->insert($datos);

        return redirect()->route('gamificacion.index', ['tab' => 'premios'])->with('success', 'Premio creado correctamente.');
    }

    public function updatePremio(PremioRequest $request, int $premio): RedirectResponse
    {
        $registro = DB::table('cat_premios')->where('id_premio', $premio)->first();
        abort_unless($registro, 404);
        $datos = $request->validated();
        $datos['imagen_url'] = $this->guardarImagen($request, 'premios', $registro->imagen_url);
        unset($datos['imagen'], $datos['imagen_catalogo']);
        DB::table('cat_premios')->where('id_premio', $premio)->update($datos);
        if ($registro->imagen_url !== $datos['imagen_url']) {
            $this->eliminarImagenPersonalizada($registro->imagen_url, 'premios');
        }

        return redirect()->route('gamificacion.index', ['tab' => 'premios'])->with('success', 'Premio actualizado correctamente.');
    }

    public function destroyPremio(int $premio): RedirectResponse
    {
        abort_unless(DB::table('cat_premios')->where('id_premio', $premio)->exists(), 404);
        DB::table('cat_premios')
            ->where('id_premio', $premio)
            ->update(['activo' => false]);

        return redirect()->route('gamificacion.index', ['tab' => 'premios'])->with('success', 'Premio desactivado correctamente.');
    }

    public function verPremio(Request $request, int $premio): View
    {
        $registro = DB::table('cat_premios')
            ->where('id_premio', $premio)
            ->first();
        abort_unless($registro, 404);

        $zonasVisibles = $request->user()->zonasVisibles();
        $consultaCanjes = DB::table('canjes_premios as c')
            ->join('voluntarios as v', 'v.id_voluntario', '=', 'c.id_voluntario')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->where('c.id_premio', $premio)
            ->orderByDesc('c.fecha_solicitud');
        $consultaAlcanzan = DB::table('voluntarios as v')
            ->join('usuarios as u', 'u.id_usuario', '=', 'v.id_usuario')
            ->join('bolsa_voluntario as b', 'b.id_voluntario', '=', 'v.id_voluntario')
            ->where('v.activo', true)
            ->where('b.puntos_canjeables', '>=', $registro->costo_puntos)
            ->orderBy('u.nombre')
            ->orderBy('u.apellido');
        if ($zonasVisibles !== null) {
            $consultaCanjes->whereIn('v.zona_asignada', $zonasVisibles);
            $consultaAlcanzan->whereIn('v.zona_asignada', $zonasVisibles);
        }

        $canjes = $consultaCanjes->get([
            'c.id_canje',
            'c.estado',
            'c.puntos_usados',
            'c.fecha_solicitud',
            'c.fecha_entrega',
            'u.nombre as voluntario_nombre',
            'u.apellido as voluntario_apellido',
        ]);

        return view('panel.gamificacion.premio-show', [
            'premio' => $registro,
            'canjes' => $canjes,
            'canjesRegistrados' => $canjes->where('estado', '!=', 'cancelado')->count(),
            'voluntariosQueAlcanza' => $consultaAlcanzan->get([
                'v.id_voluntario',
                'v.zona_asignada',
                'u.nombre',
                'u.apellido',
                'b.puntos_canjeables',
            ]),
        ]);
    }

    public function storeStockPremio(Request $request, int $premio, PuntosService $puntos): RedirectResponse
    {
        $datos = $request->validate([
            'cantidad' => ['required', 'integer', 'min:1', 'max:4294967295'],
        ]);

        try {
            $puntos->agregarStock($premio, (int) $datos['cantidad']);
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'canjes'])->with('success', 'Stock actualizado correctamente.');
    }

    public function storeCanje(CanjeRequest $request, PuntosService $puntos): RedirectResponse
    {
        $datos = $request->validated();
        try {
            $puntos->canjear(
                (int) $datos['id_voluntario'],
                (int) $datos['id_premio'],
                auth()->id()
            );
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'canjes'])->with('success', 'Canje registrado correctamente.');
    }

    public function validarCanje(int $canje, PuntosService $puntos): RedirectResponse
    {
        try {
            $puntos->validarCanje($canje);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'canjes'])->with('success', 'Canje validado correctamente.');
    }

    public function entregarCanje(int $canje, PuntosService $puntos): RedirectResponse
    {
        try {
            $puntos->marcarEntregado($canje);
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'canjes'])->with('success', 'Canje marcado como entregado.');
    }

    public function storePenalizacion(PenalizacionRequest $request, PuntosService $puntos): RedirectResponse
    {
        $datos = $request->validated();
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $zona = DB::table('voluntarios')
                ->where('id_voluntario', $datos['id_voluntario'])
                ->value('zona_asignada');
            abort_unless(in_array($zona, $zonasVisibles, true), 403);
        }

        try {
            $puntos->penalizar(
                (int) $datos['id_voluntario'],
                (int) $datos['id_actividad'],
                $datos['tipo'],
                $datos['motivo'] ?? null,
                $request->user()->id_usuario
            );
        } catch (DomainException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'penalizaciones'])->with('success', 'Penalización registrada correctamente.');
    }

    public function anularPenalizacion(Request $request, int $penalizacion, PuntosService $puntos): RedirectResponse
    {
        $zonasVisibles = $request->user()->zonasVisibles();
        if ($zonasVisibles !== null) {
            $zona = DB::table('penalizaciones_asistencia as p')
                ->join('voluntarios as v', 'v.id_voluntario', '=', 'p.id_voluntario')
                ->where('p.id_penalizacion', $penalizacion)
                ->value('v.zona_asignada');
            abort_unless(in_array($zona, $zonasVisibles, true), 403);
        }

        try {
            $puntos->anularPenalizacion($penalizacion, $request->user()->id_usuario);
        } catch (DomainException $exception) {
            return redirect()->route('gamificacion.index', ['tab' => 'penalizaciones'])->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'penalizaciones'])->with('success', 'Penalización anulada y puntos devueltos.');
    }

    public function cancelarCanje(int $canje, PuntosService $puntos): RedirectResponse
    {
        try {
            $puntos->cancelarCanje($canje, auth()->id());
        } catch (DomainException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('gamificacion.index', ['tab' => 'canjes'])->with('success', 'Canje cancelado y puntos devueltos.');
    }
}

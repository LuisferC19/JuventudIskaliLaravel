<?php

namespace App\Http\Controllers;

use App\Http\Requests\BeneficiarioRequest;
use App\Models\Beneficiario;
use App\Models\Comunidad;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Http\Request;

class BeneficiarioController extends Controller
{
    public function __construct()
    {
        $this->middleware('permiso:beneficiarios,ver')->only('index', 'show');
        $this->middleware('permiso:beneficiarios,crear')->only('create', 'store');
        $this->middleware('permiso:beneficiarios,editar')->only('edit', 'update', 'activar');
        $this->middleware('permiso:beneficiarios,eliminar')->only('destroy');
    }

    public function index(Request $request)
    {
        $tieneGrupos = Schema::hasTable('beneficiarios_grupos');
        $beneficiarios = DB::table('beneficiarios as b')
            ->leftJoin('beneficiarios_fisicos as bf', 'bf.id_beneficiario', '=', 'b.id_beneficiario')
            ->leftJoin('beneficiarios_morales as bm', 'bm.id_beneficiario', '=', 'b.id_beneficiario')
            ->when($tieneGrupos, fn ($q) => $q->leftJoin('beneficiarios_grupos as bg', 'bg.id_beneficiario', '=', 'b.id_beneficiario'))
            ->leftJoin('comunidades as c', 'c.id_comunidad', '=', 'b.id_comunidad')
            ->leftJoin('usuarios as u', 'u.id_usuario', '=', 'b.id_usuario_registrador')
            ->select(
                'b.id_beneficiario',
                'b.tipo_persona',
                'b.telefono',
                'b.estado',
                'b.created_at',
                'c.nombre as comunidad',
                DB::raw($tieneGrupos
                    ? "CASE WHEN b.tipo_persona = 'fisica' THEN NULLIF(TRIM(CONCAT_WS(' ', bf.nombre, bf.apellido)), '') WHEN b.tipo_persona = 'moral' THEN NULLIF(bm.razon_social, '') WHEN b.tipo_persona = 'grupo' THEN NULLIF(bg.nombre_grupo, '') ELSE COALESCE(NULLIF(TRIM(CONCAT_WS(' ', bf.nombre, bf.apellido)), ''), NULLIF(bm.razon_social, ''), NULLIF(bg.nombre_grupo, '')) END AS nombre_completo"
                    : "CASE WHEN b.tipo_persona = 'fisica' THEN NULLIF(TRIM(CONCAT_WS(' ', bf.nombre, bf.apellido)), '') ELSE NULLIF(bm.razon_social, '') END AS nombre_completo"),
                'bf.nombre',
                'bf.apellido',
                'bf.edad',
                'bf.fecha_nacimiento',
                'bf.curp',
                'bm.razon_social',
                'bm.rfc',
                DB::raw("CONCAT_WS(' ', u.nombre, u.apellido) AS registrado_por")
            )
            ->when($tieneGrupos, fn ($q) => $q->addSelect('bg.nombre_grupo', 'bg.representante'));

        if ($request->filled('buscar')) {
            $buscar = mb_strtolower(trim((string) $request->input('buscar')));
            $consultaBeneficiarios = $beneficiarios->where(function ($q) use ($buscar, $tieneGrupos): void {
                $q->whereRaw('LOWER(bf.nombre) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bf.apellido) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bm.razon_social) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bf.curp) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(bm.rfc) LIKE ?', ['%'.$buscar.'%'])
                    ->orWhereRaw('LOWER(c.nombre) LIKE ?', ['%'.$buscar.'%']);
                if ($tieneGrupos) {
                    $q->orWhereRaw('LOWER(bg.nombre_grupo) LIKE ?', ['%'.$buscar.'%'])
                        ->orWhereRaw('LOWER(bg.representante) LIKE ?', ['%'.$buscar.'%']);
                }
            });
            $beneficiarios = $consultaBeneficiarios;
        }
        if ($request->filled('tipo')) {
            $beneficiarios->where('b.tipo_persona', (string) $request->input('tipo'));
        }
        if ($request->filled('estado')) {
            $beneficiarios->where('b.estado', (string) $request->input('estado'));
        }
        $beneficiarios = $beneficiarios->orderByDesc('b.id_beneficiario');
        $beneficiarios = (auth()->check() && auth()->user()->esRol('superadmin'))
            ? $beneficiarios->paginate(15)->withQueryString()
            : $beneficiarios->get();

        $conteos = DB::table('beneficiarios')
            ->selectRaw('COUNT(*) as total')
            ->selectRaw("SUM(CASE WHEN estado = 'activo' THEN 1 ELSE 0 END) as activos")
            ->selectRaw("SUM(CASE WHEN estado = 'inactivo' THEN 1 ELSE 0 END) as inactivos")
            ->selectRaw("SUM(CASE WHEN tipo_persona = 'fisica' THEN 1 ELSE 0 END) as fisicos")
            ->selectRaw("SUM(CASE WHEN tipo_persona = 'moral' THEN 1 ELSE 0 END) as morales")
            ->selectRaw("SUM(CASE WHEN tipo_persona = 'grupo' THEN 1 ELSE 0 END) as grupos")
            ->first();

        $datos = [
            'beneficiarios' => $beneficiarios,
            'totalBeneficiarios' => (int) $conteos->total,
            'beneficiariosActivos' => (int) $conteos->activos,
            'beneficiariosInactivos' => (int) $conteos->inactivos,
            'beneficiariosFisicos' => (int) $conteos->fisicos,
            'beneficiariosMorales' => (int) $conteos->morales,
            'beneficiariosGrupos' => (int) $conteos->grupos,
        ];
        $usaPanel = auth()->check() && auth()->user()->esRol('superadmin');
        return $usaPanel
            ? view('panel.beneficiarios.index', $datos)
            : view('beneficiarios', $datos);
    }

    public function show(string $beneficiario)
    {
        $tieneGrupos = Schema::hasTable('beneficiarios_grupos');
        $relaciones = ['fisico', 'moral', 'comunidad'];
        if ($tieneGrupos) {
            $relaciones[] = 'grupo';
        }
        $registro = Beneficiario::with($relaciones)->findOrFail($beneficiario);

        $entregas = DB::table('entregas as e')
            ->leftJoin('donaciones as d', 'd.id_donacion', '=', 'e.id_donacion')
            ->leftJoin('donaciones_especie as de', 'de.id_donacion', '=', 'd.id_donacion')
            ->leftJoin('tipos_bien as tb', 'tb.id_tipo_bien', '=', 'de.id_tipo_bien')
            ->where('e.id_beneficiario', $registro->id_beneficiario)
            ->orderByDesc('e.fecha_entrega')
            ->get([
                'e.id_entrega',
                'e.fecha_entrega',
                'e.cantidad_entregada',
                'e.estado',
                'tb.nombre as tipo_bien',
                'de.unidad_medida',
            ]);

        return view('panel.beneficiarios.detalle', [
            'beneficiario' => $registro,
            'entregas' => $entregas,
        ]);
    }

    public function activar(string $beneficiario)
    {
        $registro = Beneficiario::findOrFail($beneficiario);
        $registro->update(['estado' => 'activo']);

        return redirect()->route('beneficiarios.index')->with('success', 'Beneficiario activado correctamente.');
    }

    public function create()
    {
        $datos = [
            'comunidades' => Comunidad::orderBy('nombre')->get(),
        ];
        $usaPanel = auth()->check() && auth()->user()->esRol('superadmin');
        return $usaPanel
            ? view('panel.beneficiarios.crear', $datos)
            : view('beneficiarios_nuevo', $datos);
    }

    public function store(BeneficiarioRequest $request)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos): void {
            $beneficiario = Beneficiario::create([
                'tipo_persona' => $datos['tipo_persona'],
                'id_comunidad' => $datos['id_comunidad'],
                'direccion' => $datos['direccion'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'estado' => $datos['estado'],
                'id_usuario_registrador' => auth()->id(),
            ]);

            $this->guardarSubtipo($beneficiario, $datos);
        });

        return redirect()->route('beneficiarios.index')->with('success', 'Beneficiario registrado correctamente.');
    }

    public function edit(string $beneficiario)
    {
        $relaciones = ['fisico', 'moral'];
        if (Schema::hasTable('beneficiarios_grupos')) {
            $relaciones[] = 'grupo';
        }
        $datos = [
            'beneficiario' => Beneficiario::with($relaciones)->findOrFail($beneficiario),
            'comunidades' => Comunidad::orderBy('nombre')->get(),
        ];
        $usaPanel = auth()->check() && auth()->user()->esRol('superadmin');
        return $usaPanel
            ? view('panel.beneficiarios.editar', $datos)
            : view('beneficiarios_editar', $datos);
    }

    public function update(BeneficiarioRequest $request, string $beneficiario)
    {
        $datos = $request->validated();

        DB::transaction(function () use ($datos, $beneficiario): void {
            $registro = Beneficiario::lockForUpdate()->findOrFail($beneficiario);
            $registro->update([
                'tipo_persona' => $datos['tipo_persona'],
                'id_comunidad' => $datos['id_comunidad'],
                'direccion' => $datos['direccion'] ?? null,
                'telefono' => $datos['telefono'] ?? null,
                'estado' => $datos['estado'],
            ]);
            $registro->fisico()->delete();
            $registro->moral()->delete();
            if (Schema::hasTable('beneficiarios_grupos')) {
                $registro->grupo()->delete();
            }
            $this->guardarSubtipo($registro, $datos);
        });

        return redirect()->route('beneficiarios.index')->with('success', 'Beneficiario actualizado correctamente.');
    }

    public function destroy(string $beneficiario)
    {
        try {
            DB::transaction(function () use ($beneficiario): void {
                $registro = Beneficiario::lockForUpdate()->findOrFail($beneficiario);
                $entregaIds = DB::table('entregas')
                    ->where('id_beneficiario', $registro->getKey())
                    ->pluck('id_entrega');

                if ($entregaIds->isNotEmpty()) {
                    DB::table('asignaciones_voluntario')->whereIn('id_entrega', $entregaIds)->delete();
                    DB::table('entregas')->whereIn('id_entrega', $entregaIds)->delete();
                }

                DB::table('beneficiario_tipos_apoyo')->where('id_beneficiario', $registro->getKey())->delete();
                if (Schema::hasTable('quejas_sugerencias')) {
                    DB::table('quejas_sugerencias')->where('id_beneficiario', $registro->getKey())->delete();
                }

                $registro->fisico()->delete();
                $registro->moral()->delete();
                if (Schema::hasTable('beneficiarios_grupos')) {
                    $registro->grupo()->delete();
                }
                $registro->delete();
            });
        } catch (QueryException $exception) {
            Log::error('No se pudo eliminar el beneficiario.', [
                'id_beneficiario' => $beneficiario,
                'exception' => $exception,
            ]);

            return redirect()->route('beneficiarios.index')
                ->with('error', 'No se pudo eliminar el beneficiario porque existen registros relacionados.');
        }

        return redirect()->route('beneficiarios.index')->with('success', 'Beneficiario eliminado correctamente.');
    }

    private function guardarSubtipo(Beneficiario $beneficiario, array $datos): void
    {
        if ($datos['tipo_persona'] === 'fisica') {
            $beneficiario->fisico()->create([
                'nombre' => $datos['nombre'],
                'apellido' => $datos['apellido'],
                'edad' => $datos['edad'] ?? null,
                'curp' => $datos['curp'] ?? null,
                'fecha_nacimiento' => $datos['fecha_nacimiento'] ?? null,
            ]);

            return;
        }

        if ($datos['tipo_persona'] === 'grupo') {
            if (Schema::hasTable('beneficiarios_grupos')) {
                $beneficiario->grupo()->create([
                    'nombre_grupo' => $datos['nombre_grupo'],
                    'representante' => $datos['representante'] ?? null,
                ]);
            }

            return;
        }

        $beneficiario->moral()->create([
            'razon_social' => $datos['razon_social'],
            'rfc' => $datos['rfc'] ?? null,
        ]);
    }
}

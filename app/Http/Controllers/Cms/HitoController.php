<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\HitoRequest;
use App\Models\CmsHito;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class HitoController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}

    public function index()
    {
        return view('cms.hitos', ['items' => CmsHito::orderBy('anio')->get()]);
    }

    public function store(HitoRequest $request)
    {
        $datos = $request->validated();
        unset($datos['imagen']);
        if ($request->hasFile('imagen')) {
            try { $datos['imagen'] = $this->cms->guardarImagen($request->file('imagen'), 'hitos', 900); } catch (RuntimeException $e) { return back()->withInput()->withErrors(['imagen'=>$e->getMessage()]); }
        }
        $datos['activo'] = $request->boolean('activo');
        try { DB::transaction(fn () => CmsHito::create($datos)); } catch (\Throwable $e) { if (! empty($datos['imagen'])) $this->cms->eliminarImagen($datos['imagen']); throw $e; }
        $this->cms->invalidar();
        return redirect()->route('cms.hitos.index')->with('success', 'Hito creado correctamente.');
    }

    public function update(HitoRequest $request, CmsHito $hito)
    {
        $datos = $request->validated();
        unset($datos['imagen'], $datos['quitar_imagen']);
        $nueva = null;
        $vieja = $hito->imagen;
        if ($request->boolean('quitar_imagen')) {
            $datos['imagen'] = null;
        } elseif ($request->hasFile('imagen')) {
            try { $nueva = $this->cms->guardarImagen($request->file('imagen'), 'hitos', 900); } catch (RuntimeException $e) { return back()->withInput()->withErrors(['imagen'=>$e->getMessage()]); }
            $datos['imagen'] = $nueva;
        }
        $datos['activo'] = $request->boolean('activo');
        try { DB::transaction(fn () => $hito->update($datos)); } catch (\Throwable $e) { if ($nueva) $this->cms->eliminarImagen($nueva); throw $e; }
        if ($nueva || $request->boolean('quitar_imagen')) $this->cms->eliminarImagen($vieja);
        $this->cms->invalidar();
        return redirect()->route('cms.hitos.index')->with('success', 'Hito actualizado correctamente.');
    }

    public function destroy(CmsHito $hito)
    {
        $this->cms->eliminarImagen($hito->imagen);
        $hito->delete();
        $this->cms->invalidar();
        return redirect()->route('cms.hitos.index')->with('success', 'Hito eliminado correctamente.');
    }

    public function toggle(Request $request, CmsHito $hito): JsonResponse
    {
        $hito->activo = ! $hito->activo;
        $hito->save();
        $this->cms->invalidar();
        return response()->json(['ok'=>true,'activo'=>(bool)$hito->activo]);
    }
}

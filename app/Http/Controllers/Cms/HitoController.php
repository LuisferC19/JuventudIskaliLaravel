<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\HitoRequest;
use App\Models\CmsHito;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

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
            $datos['imagen'] = $this->cms->guardarImagen($request->file('imagen'), 'hitos', 900);
        }
        $datos['activo'] = $request->boolean('activo');
        CmsHito::create($datos);
        $this->cms->invalidar();
        return redirect()->route('cms.hitos.index')->with('success', 'Hito creado correctamente.');
    }

    public function update(HitoRequest $request, CmsHito $hito)
    {
        $datos = $request->validated();
        unset($datos['imagen']);
        if ($request->hasFile('imagen')) {
            $nueva = $this->cms->guardarImagen($request->file('imagen'), 'hitos', 900);
            $this->cms->eliminarImagen($hito->imagen);
            $datos['imagen'] = $nueva;
        }
        $datos['activo'] = $request->boolean('activo');
        $hito->update($datos);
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

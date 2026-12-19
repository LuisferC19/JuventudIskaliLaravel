<?php

namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\EjeRequest;
use App\Models\CmsEje;
use App\Services\CmsService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class EjeController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}

    public function index()
    {
        return view('cms.ejes', ['items' => CmsEje::orderBy('orden')->orderBy('id_eje')->get()]);
    }

    public function update(EjeRequest $request, CmsEje $eje)
    {
        $datos = $request->validated();
        unset($datos['imagen'], $datos['quitar_imagen']);
        $datos['activo'] = $request->boolean('activo');
        $nueva = null;
        $vieja = $eje->imagen;

        if ($request->boolean('quitar_imagen')) {
            $datos['imagen'] = 'img/landing/imagen-prueba.jpg';
            $datos['alt'] = $datos['alt'] ?? 'Imagen representativa de Juventud Iskali';
        } elseif ($request->hasFile('imagen')) {
            try { $nueva = $this->cms->guardarImagen($request->file('imagen'), 'ejes', 1200); } catch (RuntimeException $e) { return back()->withInput()->withErrors(['imagen'=>$e->getMessage()]); }
            $datos['imagen'] = $nueva;
        }

        try { DB::transaction(fn () => $eje->update($datos)); } catch (\Throwable $e) { if ($nueva) $this->cms->eliminarImagen($nueva); throw $e; }
        if ($nueva || $request->boolean('quitar_imagen')) {
            $this->cms->eliminarImagen($vieja);
        }
        $this->cms->invalidar();
        return redirect()->route('cms.ejes.index')->with('success', 'Eje actualizado correctamente.');
    }
}

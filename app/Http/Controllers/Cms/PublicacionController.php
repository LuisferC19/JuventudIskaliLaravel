<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PublicacionRequest;
use App\Models\CmsPublicacion;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PublicacionController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(Request $request)
    {
        $query=CmsPublicacion::query();
        if ($request->filled('categoria')) $query->where('categoria',$request->categoria);
        if ($request->filled('estado')) $query->where('activo',$request->estado==='activa');
        return view('cms.publicaciones',['items'=>$query->orderByDesc('fecha_jornada')->orderByDesc('id_publicacion')->get()]);
    }
    public function store(PublicacionRequest $request)
    {
        $datos=$request->validated(); unset($datos['imagen'],$datos['sin_menores_confirmado']);
        $nueva=null;
        try { $nueva=$this->cms->guardarImagen($request->file('imagen'),'publicaciones',1600); } catch (RuntimeException $e) { return back()->withInput()->withErrors(['imagen'=>$e->getMessage()]); }
        $datos['imagen']=$nueva;
        $datos['sin_menores_confirmado']=1; $datos['activo']=$request->boolean('activo',true); $datos['destacado']=$request->boolean('destacado',false); $datos['id_usuario']=$request->user()->id_usuario;
        try { $item=DB::transaction(fn () => CmsPublicacion::create($datos)); } catch (\Throwable $e) { $this->cms->eliminarImagen($nueva); throw $e; }
        Log::info('RN-PRIV-01 confirmada para publicación CMS',['usuario_id'=>$request->user()->id_usuario,'publicacion_id'=>$item->id_publicacion]); $this->cms->invalidar();
        return redirect()->route('cms.publicaciones.index')->with('success','Publicación creada correctamente.');
    }
    public function update(PublicacionRequest $request,int $publicacion)
    {
        $item=CmsPublicacion::findOrFail($publicacion); $datos=$request->validated(); unset($datos['imagen'],$datos['sin_menores_confirmado']);
        $nueva=null; $vieja=$item->imagen;
        if($request->hasFile('imagen')) { try { $nueva=$this->cms->guardarImagen($request->file('imagen'),'publicaciones',1600); } catch (RuntimeException $e) { return back()->withInput()->withErrors(['imagen'=>$e->getMessage()]); } $datos['imagen']=$nueva; $datos['sin_menores_confirmado']=1; }
        $datos['activo']=$request->boolean('activo',$item->activo);
        try { DB::transaction(fn () => $item->update($datos)); } catch (\Throwable $e) { if ($nueva) $this->cms->eliminarImagen($nueva); throw $e; }
        if ($nueva) { $this->cms->eliminarImagen($vieja); Log::info('RN-PRIV-01 confirmada para publicación CMS',['usuario_id'=>$request->user()->id_usuario,'publicacion_id'=>$item->id_publicacion]); }
        $this->cms->invalidar();
        return redirect()->route('cms.publicaciones.index')->with('success','Publicación actualizada correctamente.');
    }
    public function destroy(int $publicacion)
    {$item=CmsPublicacion::findOrFail($publicacion); $this->cms->eliminarImagen($item->imagen); $item->delete(); $this->cms->invalidar(); return redirect()->route('cms.publicaciones.index')->with('success','Publicación eliminada correctamente.');}
    public function toggle(int $publicacion): JsonResponse
    {$item=CmsPublicacion::findOrFail($publicacion); $item->activo=!$item->activo; $item->save(); $this->cms->invalidar(); return response()->json(['ok'=>true,'activo'=>(bool)$item->activo]);}
    public function destacar(int $publicacion): JsonResponse
    {$item=CmsPublicacion::findOrFail($publicacion); $item->destacado=!$item->destacado; $item->save(); $this->cms->invalidar(); return response()->json(['ok'=>true,'destacado'=>(bool)$item->destacado]);}
}

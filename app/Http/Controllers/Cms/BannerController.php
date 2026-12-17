<?php
namespace App\Http\Controllers\Cms;

use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\BannerRequest;
use App\Models\CmsBanner;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BannerController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index() { return view('cms.banners', ['items'=>CmsBanner::orderBy('orden')->orderBy('id_banner')->get()]); }
    public function store(BannerRequest $request)
    {
        $datos=$request->validated(); unset($datos['imagen']);
        if ($request->hasFile('imagen')) {
            $datos['imagen']=$this->cms->guardarImagen($request->file('imagen'),'banners',1920);
        } else {
            $datos['imagen']=null;
        }
        $datos['activo']=$request->boolean('activo'); $datos['orden']=CmsBanner::max('orden')+1; $datos['id_usuario']=$request->user()->id_usuario;
        CmsBanner::create($datos); $this->cms->invalidar();
        return redirect()->route('cms.banners.index')->with('success','Banner creado correctamente.');
    }
    public function update(BannerRequest $request, int $banner)
    {
        $item=CmsBanner::findOrFail($banner); $datos=$request->validated(); unset($datos['imagen']);
        if ($request->hasFile('imagen')) { $nueva=$this->cms->guardarImagen($request->file('imagen'),'banners',1920); $this->cms->eliminarImagen($item->imagen); $datos['imagen']=$nueva; }
        $datos['activo']=$request->boolean('activo'); $item->update($datos); $this->cms->invalidar();
        return redirect()->route('cms.banners.index')->with('success','Banner actualizado correctamente.');
    }
    public function destroy(int $banner)
    {
        $item=CmsBanner::findOrFail($banner); $this->cms->eliminarImagen($item->imagen); $item->delete(); $this->cms->invalidar();
        return redirect()->route('cms.banners.index')->with('success','Banner eliminado correctamente.');
    }
    public function toggle(Request $request,int $banner): JsonResponse
    {
        $item=CmsBanner::findOrFail($banner); $item->activo=!$item->activo; $item->save(); $this->cms->invalidar();
        return response()->json(['ok'=>true,'activo'=>(bool)$item->activo]);
    }
    public function mover(int $banner,string $direccion): JsonResponse
    {
        $item=CmsBanner::findOrFail($banner); $orden=$item->orden;
        $vecino = $direccion==='arriba' ? CmsBanner::where('orden','<',$orden)->orderByDesc('orden')->first() : CmsBanner::where('orden','>',$orden)->orderBy('orden')->first();
        if ($vecino) { $item->orden=$vecino->orden; $vecino->orden=$orden; $item->save(); $vecino->save(); $this->cms->invalidar(); }
        return response()->json(['ok'=>true]);
    }
}

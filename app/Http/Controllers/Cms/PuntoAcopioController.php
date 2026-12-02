<?php
namespace App\Http\Controllers\Cms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\PuntoAcopioRequest;
use App\Models\PuntoAcopio;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;

class PuntoAcopioController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(){return view('cms.puntos',['items'=>PuntoAcopio::orderBy('sede')->orderBy('orden')->get()]);}
    public function store(PuntoAcopioRequest $request){$d=$request->validated();$d['activo']=$request->boolean('activo',true);$d['orden']=PuntoAcopio::max('orden')+1;PuntoAcopio::create($d);$this->cms->invalidar();return redirect()->route('cms.puntos.index')->with('success','Punto de acopio creado correctamente.');}
    public function update(PuntoAcopioRequest $request,int $punto){$i=PuntoAcopio::findOrFail($punto);$d=$request->validated();$d['activo']=$request->boolean('activo',$i->activo);$i->update($d);$this->cms->invalidar();return redirect()->route('cms.puntos.index')->with('success','Punto de acopio actualizado correctamente.');}
    public function destroy(int $punto){PuntoAcopio::findOrFail($punto)->delete();$this->cms->invalidar();return redirect()->route('cms.puntos.index')->with('success','Punto de acopio eliminado correctamente.');}
    public function toggle(int $punto):JsonResponse{$i=PuntoAcopio::findOrFail($punto);$i->activo=!$i->activo;$i->save();$this->cms->invalidar();return response()->json(['ok'=>true,'activo'=>(bool)$i->activo]);}
}

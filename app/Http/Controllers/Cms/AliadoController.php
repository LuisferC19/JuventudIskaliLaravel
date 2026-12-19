<?php
namespace App\Http\Controllers\Cms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\AliadoRequest;
use App\Models\CmsAliado;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AliadoController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(){return view('cms.aliados',['items'=>CmsAliado::orderBy('orden')->orderBy('id_aliado')->get()]);}
    public function store(AliadoRequest $request){
        $d=$request->validated();unset($d['logo']);$nueva=null;
        try{$nueva=$this->cms->guardarImagen($request->file('logo'),'aliados',600);}catch(RuntimeException $e){return back()->withInput()->withErrors(['logo'=>$e->getMessage()]);}
        $d['logo']=$nueva;$d['activo']=$request->boolean('activo',true);$d['orden']=CmsAliado::max('orden')+1;
        try{DB::transaction(fn()=>CmsAliado::create($d));}catch(\Throwable $e){$this->cms->eliminarImagen($nueva);throw $e;}
        $this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado creado correctamente.');
    }
    public function update(AliadoRequest $request,int $aliado){
        $i=CmsAliado::findOrFail($aliado);$d=$request->validated();unset($d['logo']);$nueva=null;$vieja=$i->logo;
        if($request->hasFile('logo')){try{$nueva=$this->cms->guardarImagen($request->file('logo'),'aliados',600);}catch(RuntimeException $e){return back()->withInput()->withErrors(['logo'=>$e->getMessage()]);}$d['logo']=$nueva;}
        $d['activo']=$request->boolean('activo',$i->activo);
        try{DB::transaction(fn()=>$i->update($d));}catch(\Throwable $e){if($nueva)$this->cms->eliminarImagen($nueva);throw $e;}
        if($nueva)$this->cms->eliminarImagen($vieja);$this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado actualizado correctamente.');
    }
    public function destroy(int $aliado){$i=CmsAliado::findOrFail($aliado);$this->cms->eliminarImagen($i->logo);$i->delete();$this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado eliminado correctamente.');}
    public function toggle(int $aliado):JsonResponse{$i=CmsAliado::findOrFail($aliado);$i->activo=!$i->activo;$i->save();$this->cms->invalidar();return response()->json(['ok'=>true,'activo'=>(bool)$i->activo]);}
    public function mover(int $aliado,string $direccion):JsonResponse{$i=CmsAliado::findOrFail($aliado);$v=$direccion==='arriba'?CmsAliado::where('orden','<',$i->orden)->orderByDesc('orden')->first():CmsAliado::where('orden','>',$i->orden)->orderBy('orden')->first();if($v){$o=$i->orden;$i->orden=$v->orden;$v->orden=$o;$i->save();$v->save();$this->cms->invalidar();}return response()->json(['ok'=>true]);}
}

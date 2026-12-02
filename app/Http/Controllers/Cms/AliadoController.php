<?php
namespace App\Http\Controllers\Cms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\AliadoRequest;
use App\Models\CmsAliado;
use App\Services\CmsService;
use Illuminate\Http\JsonResponse;

class AliadoController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(){return view('cms.aliados',['items'=>CmsAliado::orderBy('orden')->orderBy('id_aliado')->get()]);}
    public function store(AliadoRequest $request){$d=$request->validated();unset($d['logo']);$d['logo']=$this->cms->guardarImagen($request->file('logo'),'aliados',600);$d['activo']=$request->boolean('activo',true);$d['orden']=CmsAliado::max('orden')+1;CmsAliado::create($d);$this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado creado correctamente.');}
    public function update(AliadoRequest $request,int $aliado){$i=CmsAliado::findOrFail($aliado);$d=$request->validated();unset($d['logo']);if($request->hasFile('logo')){$n=$this->cms->guardarImagen($request->file('logo'),'aliados',600);$this->cms->eliminarImagen($i->logo);$d['logo']=$n;} $d['activo']=$request->boolean('activo',$i->activo);$i->update($d);$this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado actualizado correctamente.');}
    public function destroy(int $aliado){$i=CmsAliado::findOrFail($aliado);$this->cms->eliminarImagen($i->logo);$i->delete();$this->cms->invalidar();return redirect()->route('cms.aliados.index')->with('success','Aliado eliminado correctamente.');}
    public function toggle(int $aliado):JsonResponse{$i=CmsAliado::findOrFail($aliado);$i->activo=!$i->activo;$i->save();$this->cms->invalidar();return response()->json(['ok'=>true,'activo'=>(bool)$i->activo]);}
    public function mover(int $aliado,string $direccion):JsonResponse{$i=CmsAliado::findOrFail($aliado);$v=$direccion==='arriba'?CmsAliado::where('orden','<',$i->orden)->orderByDesc('orden')->first():CmsAliado::where('orden','>',$i->orden)->orderBy('orden')->first();if($v){$o=$i->orden;$i->orden=$v->orden;$v->orden=$o;$i->save();$v->save();$this->cms->invalidar();}return response()->json(['ok'=>true]);}
}

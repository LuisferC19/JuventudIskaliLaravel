<?php
namespace App\Http\Controllers\Cms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\AjustesRequest;
use App\Services\CmsService;
use Illuminate\Validation\ValidationException;

class AjusteController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(){return view('cms.ajustes',['ajustes'=>$this->cms->ajustes(CmsService::CLAVES_PERMITIDAS)]);}
    public function update(AjustesRequest $request)
    {
        foreach(array_keys($request->all()) as $clave){if(!in_array($clave,CmsService::CLAVES_PERMITIDAS,true)) throw ValidationException::withMessages([$clave=>'Clave de ajuste no permitida.']);}
        $this->cms->guardarAjustes($request->validated());$this->cms->invalidar();
        return redirect()->route('cms.ajustes.index')->with('success','Cambios guardados correctamente.');
    }
}

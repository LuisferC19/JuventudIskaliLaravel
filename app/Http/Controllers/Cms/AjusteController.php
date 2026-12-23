<?php
namespace App\Http\Controllers\Cms;
use App\Http\Controllers\Controller;
use App\Http\Requests\Cms\AjustesRequest;
use App\Services\CmsService;

class AjusteController extends Controller
{
    public function __construct(private readonly CmsService $cms) {}
    public function index(){return view('cms.ajustes',['ajustes'=>$this->cms->ajustes(CmsService::CLAVES_PERMITIDAS)]);}
    public function update(AjustesRequest $request)
    {
        $datos = $request->validated();
        unset($datos['seccion']);
        $this->cms->guardarAjustes($datos);
        $this->cms->invalidar();
        return redirect()->route('cms.ajustes.index')->with('success','Cambios guardados correctamente.');
    }
}

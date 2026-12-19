<?php

namespace App\Http\Controllers;

use App\Services\LandingService;
use Illuminate\Support\Facades\Auth;

class LandingController extends Controller
{
    public function __invoke(LandingService $landing)
    {
        $datos = $landing->datos();
        $usuario = Auth::user();
        $datos['panel_url'] = null;
        if ($usuario) {
            if ($usuario->esRol('donador')) {
                $datos['panel_url'] = route('donador.portal');
            } elseif ($usuario->tienePermiso('dashboard.view')) {
                $datos['panel_url'] = route('dashboard');
            } elseif ($usuario->tienePermiso('points.view')) {
                $datos['panel_url'] = route('portal.voluntario');
            } elseif ($usuario->tienePermiso('donations.view_own')) {
                $datos['panel_url'] = route('portal.donador');
            }
        }
        return view('landing.index', $datos);
    }
}

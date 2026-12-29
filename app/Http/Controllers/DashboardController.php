<?php

namespace App\Http\Controllers;

use App\Services\DashboardService;
use App\Services\PanelSuperAdminService;
use Illuminate\View\View;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly DashboardService $dashboard)
    {
    }

    public function index(?PanelSuperAdminService $panel = null): View
    {
        // La maqueta se pasa un rol a la vez: por ahora solo el SuperAdmin usa el diseño nuevo.
        if ($panel && auth()->check() && auth()->user()->esRol('superadmin')) {
            return view('panel.inicio-superadmin', $panel->datos());
        }

        $datos = $this->dashboard->datos((int) auth()->id());
        $kpis = $datos['kpis'];
        $charts = $datos['charts'];

        $actividadReciente = $datos['actividad_reciente'];
        $demoActividad = $actividadReciente === [];
        if ($demoActividad) {
            $actividadReciente = [
                ['texto' => 'Donación registrada', 'tiempo' => 'hace 5 min', 'color' => '#22946f'],
                ['texto' => 'Entrega completada #142', 'tiempo' => 'hace 1 h', 'color' => '#2150a8'],
                ['texto' => 'Nuevo beneficiario registrado', 'tiempo' => 'hace 2 h', 'color' => '#22946f'],
                ['texto' => 'Stock bajo: Medicamentos', 'tiempo' => 'hace 3 h', 'color' => '#c58a16'],
                ['texto' => 'Nuevo donador registrado', 'tiempo' => 'hace 5 h', 'color' => '#d97777'],
            ];
        }

        return view('dashboard', [
            'totalDonado' => (float) $kpis['articulos_total'],
            'donadoEsteMes' => (float) $kpis['articulos_mes'],
            'beneficiariosActivos' => (int) $kpis['beneficiarios'],
            'campanasActivasTotal' => (int) $kpis['campanas'],
            'entregasCompletadas' => (int) $kpis['entregas'],
            'totalDonadores' => (int) $kpis['donadores'],
            'voluntariosActivos' => (int) $kpis['voluntarios'],
            'tiposBienInventario' => (int) $kpis['inventario'],
            'meses' => $charts['meses']['labels'],
            'articulosPorMes' => $charts['meses']['articulos'],
            'estadosDonacion' => $charts['estados_donaciones']['data'],
            'productosLabels' => $charts['productos_mas_donados']['labels'],
            'productosData' => $charts['productos_mas_donados']['data'],
            'estadosBeneficiario' => $charts['beneficiarios']['data'],
            'tiposDonador' => $charts['donadores']['data'],
            'rolesLabels' => $charts['roles']['labels'],
            'rolesData' => $charts['roles']['data'],
            'campanasActivas' => $datos['campanas_activas'],
            'actividadReciente' => $actividadReciente,
            'demoMensual' => (bool) $charts['meses']['demo'],
            'demoEstados' => (bool) $charts['estados_donaciones']['demo'],
            'demoProductos' => (bool) $charts['productos_mas_donados']['demo'],
            'demoBeneficiarios' => (bool) $charts['beneficiarios']['demo'],
            'demoDonadores' => (bool) $charts['donadores']['demo'],
            'demoRoles' => (bool) $charts['roles']['demo'],
            'demoCampanas' => empty($datos['campanas_activas']) === false && false,
            'demoActividad' => $demoActividad,
        ]);
    }
}

@extends('layouts.app')
@section('title', 'Dashboard | Juventud Iskali')
@section('page-title', 'Dashboard')
@section('content')

<div class="dashboard-shell">
  @include('partials.topbar')

  <main class="content dashboard-content">
    <header class="dashboard-heading">
      <div>
        <h1>Hola, {{ auth()->user()->nombre }}</h1>
        <p>{{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }} · Resumen del sistema</p>
      </div>
    </header>

    <section class="kpi-grid dashboard-kpis" aria-label="Indicadores principales">
      @php
        $kpiCards = [
          ['icon' => 'inventario.png', 'label' => 'Total acumulado', 'value' => number_format($totalDonado, $totalDonado == round($totalDonado) ? 0 : 2, '.', ','), 'sub' => 'acumulado verificado', 'featured' => true],
          ['icon' => 'calendario.png', 'label' => 'Este mes', 'value' => number_format($donadoEsteMes, $donadoEsteMes == round($donadoEsteMes) ? 0 : 2, '.', ','), 'sub' => 'verificados'],
          ['icon' => 'Beneficiarios.png', 'label' => 'Beneficiarios', 'value' => number_format($beneficiariosActivos), 'sub' => 'activos registrados'],
          ['icon' => 'Campanas.png', 'label' => 'Campañas', 'value' => number_format($campanasActivasTotal), 'sub' => 'activas ahora'],
          ['icon' => 'marca_verificacion.png', 'label' => 'Entregas', 'value' => number_format($entregasCompletadas), 'sub' => 'completadas'],
          ['icon' => 'patrocinador.png', 'label' => 'Donadores', 'value' => number_format($totalDonadores), 'sub' => 'registrados'],
          ['icon' => 'grupo.png', 'label' => 'Voluntarios', 'value' => number_format($voluntariosActivos), 'sub' => 'activos'],
          ['icon' => 'Entregas.png', 'label' => 'Inventario', 'value' => number_format($tiposBienInventario), 'sub' => 'tipos de bien'],
        ];
      @endphp
      @foreach ($kpiCards as $card)
        <article class="kpi {{ $card['featured'] ?? false ? 'kpi-featured' : '' }}">
          <div>
            <div class="kpi-label">{{ $card['label'] }}</div>
            <div class="kpi-value">{{ $card['value'] }}</div>
            <div class="kpi-sub">{{ $card['sub'] }}</div>
          </div>
          <span class="kpi-icon"><img src="{{ asset('iconos/'.$card['icon']) }}" width="24" height="24" alt=""></span>
        </article>
      @endforeach
    </section>

    <nav class="quick-actions" aria-label="Accesos rápidos">
      @can('permiso', ['donadores', 'crear'])
        <a href="{{ route('donadores.create') }}" class="qa-btn"><span class="qa-icon"><img src="{{ asset('iconos/New_donador.png') }}" width="20" height="20" alt=""></span><span class="qa-label">Nuevo donador</span></a>
      @endcan
      @can('permiso', ['beneficiarios', 'crear'])
        <a href="{{ route('beneficiarios.create') }}" class="qa-btn"><span class="qa-icon"><img src="{{ asset('iconos/New_beneficiario.png') }}" width="20" height="20" alt=""></span><span class="qa-label">Nuevo beneficiario</span></a>
      @endcan
      @can('permiso', ['usuarios', 'ver'])
        <a href="{{ route('usuarios.index') }}" class="qa-btn"><span class="qa-icon"><img src="{{ asset('iconos/New_Usuario.png') }}" width="20" height="20" alt=""></span><span class="qa-label">Usuarios</span></a>
      @endcan
      @can('permiso', ['campanas', 'ver'])
        <a href="{{ route('campanas.index') }}" class="qa-btn"><span class="qa-icon"><img src="{{ asset('iconos/Campanas.png') }}" width="20" height="20" alt=""></span><span class="qa-label">Campañas</span></a>
      @endcan
      @can('permiso', ['inventario', 'ver'])
        <a href="{{ route('inventario.index') }}" class="qa-btn"><span class="qa-icon"><img src="{{ asset('iconos/Entregas.png') }}" width="20" height="20" alt=""></span><span class="qa-label">Inventario</span></a>
      @endcan
    </nav>

    <section class="dashboard-chart-row dashboard-chart-row-main">
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Artículos recibidos por mes</h2><span class="dashboard-chart-meta">Año {{ now()->year }}</span></header>
        <div class="chart-box" style="--h:320px"><canvas id="chartBarMeses"></canvas></div>
      </article>
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Estado de donaciones</h2></header>
        <div class="chart-box" style="--h:260px"><canvas id="chartPieEstados"></canvas></div>
        <div id="leyenda-estados" class="dashboard-chart-legend"></div>
      </article>
    </section>

    <section class="dashboard-chart-row dashboard-chart-row-four">
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Productos más donados</h2></header>
        <div class="chart-box" style="--h:260px"><canvas id="chartProductos"></canvas></div>
      </article>
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Beneficiarios</h2></header>
        <div class="chart-box" style="--h:260px"><canvas id="chartDonutBenef"></canvas></div>
        <div id="leyenda-beneficiarios" class="dashboard-chart-legend"></div>
      </article>
      <article class="card dashboard-chart-card dashboard-list-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Campañas activas</h2></header>
        <div class="progress-wrap dashboard-scroll">
          @foreach ($campanasActivas as $campana)
            <div class="prog-item">
              <div class="prog-label"><span title="{{ $campana['nombre'] }}">{{ $campana['nombre'] }}</span><strong>{{ $campana['pct'] }}%</strong></div>
              <div class="prog-bar"><div class="prog-fill" style="width:{{ $campana['pct'] }}%;background:{{ $campana['color'] }}"></div></div>
            </div>
          @endforeach
        </div>
      </article>
      <article class="card dashboard-chart-card dashboard-list-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Actividad reciente</h2></header>
        <div class="activity-list dashboard-scroll">
          @foreach (array_slice($actividadReciente, 0, 6) as $actividad)
            <div class="activity-item">
              <span class="activity-dot" style="background:{{ $actividad['color'] }}"></span>
              <span class="activity-text">{{ $actividad['texto'] }}</span>
              <time class="activity-time">{{ $actividad['tiempo'] }}</time>
            </div>
          @endforeach
        </div>
      </article>
    </section>

    <section class="dashboard-chart-row dashboard-chart-row-two">
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Tipos de donador</h2></header>
        <div class="chart-box" style="--h:300px"><canvas id="chartDonadorTipo"></canvas></div>
      </article>
      <article class="card dashboard-chart-card">
        <header class="card-header dashboard-chart-header"><h2 class="dashboard-chart-title">Usuarios por rol</h2></header>
        <div class="chart-box" style="--h:300px"><canvas id="chartRolUsuarios"></canvas></div>
      </article>
    </section>
  </main>
</div>

@php
  $dashboardData = [
    'meses' => $meses,
    'articulosPorMes' => $articulosPorMes,
    'estadosDonacion' => $estadosDonacion,
    'productosLabels' => $productosLabels,
    'productosData' => $productosData,
    'estadosBeneficiario' => $estadosBeneficiario,
    'tiposDonador' => $tiposDonador,
    'rolesLabels' => $rolesLabels,
    'rolesData' => $rolesData,
  ];
@endphp
<script type="application/json" id="dashboard-data">@json($dashboardData)</script>
@vite(['resources/js/dashboard.js'])
@endsection

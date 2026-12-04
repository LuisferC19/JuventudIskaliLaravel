@extends('layouts.app')
@section('title', 'Dashboard | Juventud Iskali')
@section('page-title', 'Dashboard')
@section('content')

<div style="display:flex;width:100%;">

  

  <div class="main">
    @include('partials.topbar')
    


    <div class="content">

      <!-- ══ Bienvenida ══ -->
      <div style="margin-bottom:1.1rem;">
        <h2 style="font-family:'Syne',sans-serif;font-size:20px;font-weight:700;
                   color:var(--text);margin-bottom:4px;">
          ¡Bienvenido, {{ auth()->user()->nombre }}!
          <img src="{{ asset('iconos/Saludar.png') }}" alt=""
               style="width:20px;height:20px;vertical-align:middle;margin-left:4px;">
        </h2>
        <p style="font-size:12.5px;color:var(--muted);">
          {{ now()->locale('es')->isoFormat('dddd, D [de] MMMM [de] YYYY') }} · Aquí está el resumen del sistema.
        </p>
      </div>

      <!-- ══ KPIs ══ -->
      <div class="kpi-grid dashboard-kpis">

        <div class="kpi">
          <div class="kpi-label">
            <img src="{{ asset('iconos/inventario.png') }}" alt="" style="width:16px;height:16px;">
            Artículos donados
          </div>
          <div class="kpi-value">{{ number_format($totalDonado, 2) }}</div>
          <div class="kpi-sub">acumulado verificado</div>
        </div>

        <div class="kpi amber">
          <div class="kpi-label">
            <img src="{{ asset('iconos/calendario.png') }}" alt="" style="width:16px;height:16px;">
            Artículos donados este mes
          </div>
          <div class="kpi-value">{{ number_format($donadoEsteMes, 2) }}</div>
          <div class="kpi-sub">verificados</div>
        </div>

        <div class="kpi blue">
          <div class="kpi-label">
            <img src="{{ asset('iconos/Beneficiarios.png') }}" alt="" style="width:16px;height:16px;">
            Beneficiarios
          </div>
          <div class="kpi-value">{{ $beneficiariosActivos }}</div>
          <div class="kpi-sub">activos registrados</div>
        </div>

        <div class="kpi">
          <div class="kpi-label">🚀 Campañas</div>
          <div class="kpi-value">{{ $campanasActivasTotal }}</div>
          <div class="kpi-sub">activas ahora</div>
        </div>

        <div class="kpi danger">
          <div class="kpi-label">
            <img src="{{ asset('iconos/Entregas.png') }}" alt="" style="width:16px;height:16px;">
            Entregas
          </div>
          <div class="kpi-value">{{ $entregasCompletadas }}</div>
          <div class="kpi-sub">completadas</div>
        </div>

        <div class="kpi">
          <div class="kpi-label">
            <img src="{{ asset('iconos/patrocinador.png') }}" alt="" style="width:16px;height:16px;">
            Donadores
          </div>
          <div class="kpi-value">{{ $totalDonadores }}</div>
          <div class="kpi-sub">registrados</div>
        </div>

        <div class="kpi amber">
          <div class="kpi-label">
            <img src="{{ asset('iconos/Voluntarios.png') }}" alt="" style="width:16px;height:16px;">
            Voluntarios
          </div>
          <div class="kpi-value">{{ $voluntariosActivos }}</div>
          <div class="kpi-sub">activos</div>
        </div>

        <div class="kpi blue">
          <div class="kpi-label">
            <img src="{{ asset('iconos/inventario.png') }}" alt="" style="width:16px;height:16px;">
            Inventario
          </div>
          <div class="kpi-value">{{ $tiposBienInventario }}</div>
          <div class="kpi-sub">tipos de bien</div>
        </div>

      </div>

      <!-- ══ Acciones rápidas ══ -->
      <div class="quick-actions" style="margin-bottom:1.1rem;">
        @can('permiso', ['donadores', 'crear'])
          <a href="{{ route('donadores.create') }}" class="qa-btn">
            <div class="qa-icon"><img src="{{ asset('iconos/New_donador.png') }}" alt="" style="width:18px;height:18px;"></div>
            <div class="qa-label">Nuevo donador</div>
          </a>
        @endcan
        @can('permiso', ['beneficiarios', 'crear'])
          <a href="{{ route('beneficiarios.create') }}" class="qa-btn">
            <div class="qa-icon"><img src="{{ asset('iconos/New_beneficiario.png') }}" alt="" style="width:18px;height:18px;"></div>
            <div class="qa-label">Nuevo beneficiario</div>
          </a>
        @endcan
        @can('permiso', ['usuarios', 'ver'])
          <a href="{{ route('usuarios.index') }}" class="qa-btn">
            <div class="qa-icon"><img src="{{ asset('iconos/New_Usuario.png') }}" alt="" style="width:18px;height:18px;"></div>
            <div class="qa-label">Usuarios</div>
          </a>
        @endcan
        @can('permiso', ['campanas', 'ver'])
          <a href="{{ route('campanas.index') }}" class="qa-btn">
            <div class="qa-icon">🚀</div>
            <div class="qa-label">Campañas</div>
          </a>
        @endcan
        @can('permiso', ['inventario', 'ver'])
          <a href="{{ route('inventario.index') }}" class="qa-btn">
            <div class="qa-icon"><img src="{{ asset('iconos/inventario.png') }}" alt="" style="width:18px;height:18px;"></div>
            <div class="qa-label">Inventario</div>
          </a>
        @endcan
      </div>

      <!-- ══ FILA 1: Barras donaciones + Estado donaciones ══ -->
      <div class="dashboard-chart-row dashboard-chart-row-main">

        <!-- Barras: donaciones por mes -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              Artículos recibidos por mes
              @if ($demoMensual)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
            <span class="dashboard-chart-meta">Año {{ now()->year }}</span>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartBarMeses"></canvas>
          </div>
        </div>

        <!-- Pastel: estado de donaciones -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              Estado de donaciones
              @if ($demoEstados)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartPieEstados"></canvas>
          </div>
          <div id="leyenda-estados" class="dashboard-chart-legend"></div>
        </div>

      </div>

      <!-- ══ FILA 2: Tipo donación + Beneficiarios + Campañas + Actividad ══ -->
      <div class="dashboard-chart-row dashboard-chart-row-four">

        <!-- Productos más donados -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              Productos más donados
              @if ($demoProductos)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartProductos"></canvas>
          </div>
        </div>

        <!-- Donut: beneficiarios por estado -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              Beneficiarios
              @if ($demoBeneficiarios)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartDonutBenef"></canvas>
          </div>
        </div>

        <!-- Campañas activas -->
        <div class="card" style="padding:1rem;">
          <h3 style="font-size:14px;font-weight:600;margin:0 0 14px;">Campañas activas</h3>
          <div class="progress-wrap">
          @foreach ($campanasActivas as $campana)
            <div class="prog-item">
                <div class="prog-label">
                  <span style="font-size:12px;">{{ $campana['nombre'] }}</span>
                  <span style="color:var(--accent,#0aafa0);font-size:12px;font-weight:600;">{{ $campana['pct'] }}%</span>
                </div>
                <div class="prog-bar">
                  <div class="prog-fill" style="width:{{ $campana['pct'] }}%;background:{{ $campana['color'] }}"></div>
                </div>
              </div>
          @endforeach
          @if ($demoCampanas)<span class="badge badge-amber">DEMO</span>@endif
        </div>
        </div>

        <!-- Actividad reciente -->
        <div class="card" style="padding:1rem;">
          <h3 style="font-size:14px;font-weight:600;margin:0 0 14px;">Actividad reciente</h3>
          @foreach ($actividadReciente as $actividad)
            <div class="activity-item">
              <div class="activity-dot" style="background:{{ $actividad['color'] }}"></div>
              <div class="activity-text" style="font-size:12px;">{{ $actividad['texto'] }}</div>
              <div class="activity-time">{{ $actividad['tiempo'] }}</div>
            </div>
          @endforeach
          @if ($demoActividad)<span class="badge badge-amber">DEMO</span>@endif
                  </div>

      </div>

      <!-- ══ FILA 3: Tipos de donador + Usuarios por rol ══ -->
      <div class="dashboard-chart-row dashboard-chart-row-two">

        <!-- Barras horiz: tipos de donador -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              <img src="{{ asset('iconos/patrocinador.png') }}" alt=""
                   style="width:16px;height:16px;vertical-align:middle;margin-right:6px;">
              Tipos de donador
              @if ($demoDonadores)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartDonadorTipo"></canvas>
          </div>
        </div>

        <!-- Barras horiz: usuarios por rol -->
        <div class="card dashboard-chart-card">
          <div class="card-header dashboard-chart-header">
            <h3 class="dashboard-chart-title">
              <img src="{{ asset('iconos/Usuarios.png') }}" alt=""
                   style="width:16px;height:16px;vertical-align:middle;margin-right:6px;">
              Usuarios por rol
              @if ($demoRoles)<span class="badge badge-amber">DEMO</span>@endif
            </h3>
          </div>
          <div class="dashboard-chart-plot">
            <canvas id="chartRolUsuarios"></canvas>
          </div>
        </div>

      </div>

    </div><!-- /content -->
  </div><!-- /main -->
</div>

<!-- ══ Chart.js ══ -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
<script>
(function () {
  const initializeCharts = function () {

  const chartColors = {
    green: '#287B65',
    blue: '#6788C1',
    amber: '#C99A3B',
    plum: '#9B7695',
    coral: '#C87868',
    neutral: '#8A9690',
    text: '#65736D',
    grid: 'rgba(51,76,67,.12)',
  };
  const chartPalette = [
    chartColors.green,
    chartColors.blue,
    chartColors.amber,
    chartColors.plum,
    chartColors.coral,
    chartColors.neutral,
  ];

  Chart.defaults.color = chartColors.text;
  Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
  Chart.defaults.font.size = 11;
  Chart.defaults.font.weight = '500';
  Chart.defaults.layout.padding = { top: 8, right: 12, bottom: 8, left: 12 };
  Chart.defaults.scale.grid.color = chartColors.grid;
  Chart.defaults.scale.border.display = false;
  Chart.defaults.scale.ticks.padding = 8;
  Chart.defaults.plugins.legend.labels.usePointStyle = true;
  Chart.defaults.plugins.legend.labels.pointStyle = 'circle';
  Chart.defaults.plugins.legend.labels.boxWidth = 8;
  Chart.defaults.plugins.legend.labels.boxHeight = 8;
  Chart.defaults.plugins.legend.labels.padding = 12;
  Chart.defaults.plugins.tooltip.padding = 10;
  Chart.defaults.plugins.tooltip.titleFont = { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '700' };
  Chart.defaults.plugins.tooltip.bodyFont = { family: "'Plus Jakarta Sans', sans-serif", size: 11, weight: '500' };

  function wrapAxisLabel(value, maxLength) {
    const text = String(value).trim();
    if (!text) return [''];

    const lines = [];
    let line = '';
    text.replace(/\s*\/\s*/g, ' / ').split(/\s+/).forEach(word => {
      if (word.length > maxLength) {
        if (line) lines.push(line);
        line = '';
        for (let index = 0; index < word.length; index += maxLength) {
          lines.push(word.slice(index, index + maxLength));
        }
      } else if (!line) {
        line = word;
      } else if ((line + ' ' + word).length <= maxLength) {
        line += ' ' + word;
      } else {
        lines.push(line);
        line = word;
      }
    });
    if (line) lines.push(line);
    return lines;
  }

  /* ══════════════════════════════════════════════════
     1. BARRAS — Donaciones por mes
  ══════════════════════════════════════════════════ */
  new Chart(document.getElementById('chartBarMeses'), {
    type: 'bar',
    data: {
      labels:   @json($meses),
      datasets: [
        {
          label: 'Artículos',
          data:  @json($articulosPorMes),
          backgroundColor: chartColors.amber,
          borderRadius: 5,
          borderSkipped: false,
        }
      ]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { position: 'top' },
        tooltip: { mode: 'index', intersect: false }
      },
      scales: {
        x: { beginAtZero: true, grid: { drawTicks: false } },
        y: { beginAtZero: true, grid: { drawTicks: false } }
      }
    }
  });

  /* ══════════════════════════════════════════════════
     2. PASTEL — Estado de donaciones
  ══════════════════════════════════════════════════ */
  const labEstados = ["Verificada","Recibida","Pendiente","Rechazada"];
  const datEstados = @json($estadosDonacion);
  const colsEstados = [chartColors.green, chartColors.amber, chartColors.blue, chartColors.coral];

  new Chart(document.getElementById('chartPieEstados'), {
    type: 'pie',
    data: {
      labels: labEstados,
      datasets: [{
        data: datEstados,
        backgroundColor: colsEstados,
        borderWidth: 2,
        borderColor: '#FFFFFF'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.label}: ${ctx.parsed}` } }
      }
    }
  });

  // Leyenda manual
  const legEl = document.getElementById('leyenda-estados');
  labEstados.forEach((l, i) => {
    legEl.innerHTML += `<span style="display:flex;align-items:center;gap:4px;">
      <span style="width:9px;height:9px;background:${colsEstados[i]};border-radius:50%;display:inline-block;"></span>
      ${l} (${datEstados[i]})
    </span>`;
  });

  /* ══════════════════════════════════════════════════
     3. BARRAS — Productos más donados
  ══════════════════════════════════════════════════ */
  new Chart(document.getElementById('chartProductos'), {
    type: 'bar',
    data: {
      labels: @json($productosLabels),
      datasets: [{
        label: 'Artículos',
        data: @json($productosData),
        backgroundColor: chartColors.green,
        borderRadius: 5,
        borderSkipped: false,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.x}` } }
      },
      scales: {
        x: { beginAtZero: true, grid: { drawTicks: false } },
        y: {
          grid: { display: false },
          ticks: {
            autoSkip: false,
            callback(value) {
              return wrapAxisLabel(this.getLabelForValue(value), 14);
            },
          },
        }
      }
    }
  });

  /* ══════════════════════════════════════════════════
     4. DONUT — Beneficiarios por estado
  ══════════════════════════════════════════════════ */
  new Chart(document.getElementById('chartDonutBenef'), {
    type: 'doughnut',
    data: {
      labels: ['Activo', 'En espera', 'Inactivo'],
      datasets: [{
        data: @json($estadosBeneficiario),
        backgroundColor: [chartColors.green, chartColors.amber, chartColors.neutral],
        borderWidth: 2,
        borderColor: '#FFFFFF'
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      cutout: '62%',
      plugins: {
        legend: { position: 'bottom' }
      }
    }
  });

  /* ══════════════════════════════════════════════════
     5. BARRAS HORIZONTALES — Tipos de donador
  ══════════════════════════════════════════════════ */
  new Chart(document.getElementById('chartDonadorTipo'), {
    type: 'bar',
    data: {
      labels: ['Anónimo', 'Persona', 'Grupo', 'Organización'],
      datasets: [{
        label: 'Donadores',
        data:  @json($tiposDonador),
        backgroundColor: [chartColors.neutral, chartColors.green, chartColors.blue, chartColors.plum],
        borderRadius: 5,
        borderSkipped: false,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { left: 20, right: 12, top: 8, bottom: 8 } },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.x} donador(es)` } }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { drawTicks: false },
          ticks: { precision: 0, maxTicksLimit: 5 },
        },
        y: {
          grid: { display: false },
          ticks: {
            autoSkip: false,
            padding: 10,
            callback(value) {
              return wrapAxisLabel(this.getLabelForValue(value), 13);
            },
          },
        }
      }
    }
  });

  /* ══════════════════════════════════════════════════
     6. BARRAS HORIZONTALES — Usuarios por rol
  ══════════════════════════════════════════════════ */
  const rolLabels = @json($rolesLabels);
  const rolData   = @json($rolesData);

  const rolColors = rolLabels.map((_, index) => chartPalette[index % chartPalette.length]);
  const rolePlot = document.querySelector('#chartRolUsuarios').parentElement;
  const maxRoleLabelLines = rolLabels.reduce((maxLines, label) => {
    return Math.max(maxLines, wrapAxisLabel(label, 16).length);
  }, 1);
  rolePlot.style.height = `${Math.max(220, rolLabels.length * (maxRoleLabelLines * 14 + 8) + 48)}px`;

  new Chart(document.getElementById('chartRolUsuarios'), {
    type: 'bar',
    data: {
      labels: rolLabels,
      datasets: [{
        label: 'Usuarios',
        data:  rolData,
        backgroundColor: rolColors.slice(0, rolLabels.length),
        borderRadius: 5,
        borderSkipped: false,
      }]
    },
    options: {
      indexAxis: 'y',
      responsive: true,
      maintainAspectRatio: false,
      layout: { padding: { left: 20, right: 12, top: 8, bottom: 8 } },
      plugins: {
        legend: { display: false },
        tooltip: { callbacks: { label: ctx => ` ${ctx.parsed.x} usuario(s)` } }
      },
      scales: {
        x: {
          beginAtZero: true,
          grid: { drawTicks: false },
          ticks: { precision: 0, maxTicksLimit: 5 },
        },
        y: {
          grid: { display: false },
          ticks: {
            autoSkip: false,
            padding: 10,
            callback(value) {
              return wrapAxisLabel(this.getLabelForValue(value), 16);
            },
          },
        }
      }
    }
  });

  };

  if (document.fonts && document.fonts.ready) {
    document.fonts.ready.then(initializeCharts);
  } else {
    initializeCharts();
  }
})();
</script>

@endsection

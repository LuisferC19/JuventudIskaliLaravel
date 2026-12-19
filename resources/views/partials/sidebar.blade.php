@php
  $secciones = [
    'Gestión' => [
      'campanas' => ['Campañas', 'Campanas.png'],
      'donadores' => ['Donadores', 'patrocinador.png'],
      'donaciones' => ['Donaciones', 'donaciones.png'],
      'beneficiarios' => ['Beneficiarios', 'Beneficiarios.png'],
      'entregas' => ['Entregas', 'Entregas.png'],
      'usuarios' => ['Usuarios', 'Usuarios.png'],
    ],
    'Control' => [
      'inventario' => ['Inventario', 'inventario.png'],
      'voluntarios' => ['Voluntarios', 'Voluntarios.png'],
      'respaldos' => ['Respaldos', 'respaldo_base_datos.png'],
    ],
    'Sitio web' => [
      'cms' => ['Sitio web', 'planificacion.png'],
    ],
    'Extras' => [
      'gamificacion' => ['Gamificación', 'gamificacion_trofeo.png'],
      'planning' => ['Planning', 'planificacion.png'],
      'reportes' => ['Reportes', 'Reportes.png'],
      'notificaciones' => ['Notificaciones', 'Modulo_Notificaciones.png'],
    ],
  ];
@endphp
<button class="sidebar-overlay" id="sidebar-overlay" type="button" aria-label="Cerrar menú" aria-hidden="true" tabindex="-1"></button>
<nav class="sidebar" id="sidebar" aria-label="Navegación principal" aria-hidden="true" inert>
  <button class="sidebar-close" id="sidebar-close" type="button" aria-label="Cerrar menú" title="Cerrar menú">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
      <path d="M18 6 6 18M6 6l12 12"></path>
    </svg>
  </button>
  <div class="sidebar-logo">
    <img src="{{ asset('img/Mascota_Iski_1.jpeg') }}" width="40" height="40" alt="Iskali" style="width:40px;height:40px;border-radius:50%;object-fit:cover;margin-bottom:8px">
    <span>Juventud Iskali</span>
    <small>Sistema Integral</small>
  </div>
  <div class="nav-section">
    @if (auth()->user()->esRol('donador') && auth()->user()->tienePermiso('donations.view_own'))
      <div class="nav-label">Principal</div>
      <a class="nav-item {{ request()->routeIs('donador.portal') ? 'active' : '' }}" href="{{ route('donador.portal') }}" @if (request()->routeIs('donador.portal')) aria-current="page" @endif>
        <img src="{{ asset('iconos/patrocinador.png') }}" width="20" height="20" alt="" style="width:20px;height:20px;">
        Mi portal de donador
      </a>
    @endif
    @can('permiso', ['dashboard', 'ver'])
      <div class="nav-label">Principal</div>
      <a class="nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>
        <img src="{{ asset('iconos/Dashboard.png') }}" width="20" height="20" alt="Dashboard" style="width:20px;height:20px;">
        Dashboard
      </a>
    @endcan
    @foreach ($secciones as $seccion => $modulos)
      @php
        $modulosVisibles = array_filter(
          $modulos,
          fn ($datos, $modulo) => auth()->user()->can('permiso', [$modulo, 'ver']),
          ARRAY_FILTER_USE_BOTH
        );
      @endphp
      @if (count($modulosVisibles))
        <div class="nav-label">{{ $seccion }}</div>
        @foreach ($modulosVisibles as $modulo => [$etiqueta, $icono])
          @can('permiso', [$modulo, 'ver'])
            <a class="nav-item {{ request()->routeIs($modulo.'.*') ? 'active' : '' }}" href="{{ $modulo === 'cms' ? route('cms.banners.index') : route($modulo.'.index') }}" @if (request()->routeIs($modulo.'.*')) aria-current="page" @endif>
              <img src="{{ asset('iconos/'.$icono) }}" width="20" height="20" alt="" style="width:20px;height:20px;">
              {{ $etiqueta }}
            </a>
          @endcan
        @endforeach
      @endif
    @endforeach
  </div>
  <div class="sidebar-bottom">
    <div class="user-chip">
      <div class="user-avatar">{{ mb_strtoupper(mb_substr(Auth::user()->nombre, 0, 1).mb_substr(Auth::user()->apellido, 0, 1)) }}</div>
      <div class="user-info">
        <span>{{ Auth::user()->nombre }} {{ Auth::user()->apellido }}</span>
        <small>{{ Auth::user()->rol?->nombre ?? 'Sin rol' }}</small>
      </div>
    </div>
    <form method="POST" action="{{ route('logout') }}">
      @csrf
      <button class="btn btn-secondary btn-sm" type="submit" style="display:flex;width:100%;margin-top:.6rem;align-items:center;justify-content:center;gap:.45rem">
        Cerrar sesión
      </button>
    </form>
  </div>
</nav>

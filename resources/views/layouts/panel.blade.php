<!doctype html>
<html lang="es" data-theme="light">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Juventud Iskali')</title>
  <script>
    (function () {
      var t = null;
      try { t = localStorage.getItem('iskali.tema'); } catch (e) {}
      var oscuro = t === null ? matchMedia('(prefers-color-scheme: dark)').matches : t === 'dark';
      document.documentElement.dataset.theme = oscuro ? 'dark' : 'light';
      document.documentElement.classList.toggle('dark', oscuro);
    }());
  </script>
  <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800;900&display=swap" rel="stylesheet">
  @vite('resources/js/panel.js')
</head>
<body data-rol="{{ auth()->user()->esRol('superadmin') ? 'superadmin' : 'administrador' }}">
@php
  $usuario = auth()->user();
  $iniciales = mb_strtoupper(mb_substr($usuario->nombre, 0, 1).mb_substr($usuario->apellido, 0, 1));
  $grupos = [
    'Gestión' => [
      'campanas' => ['Campañas', 'megaphone'], 'donadores' => ['Donadores', 'users'], 'donaciones' => ['Donaciones', 'gift'],
      'beneficiarios' => ['Beneficiarios', 'smile'], 'entregas' => ['Entregas', 'truck'], 'usuarios' => ['Usuarios', 'user'],
    ],
    'Control' => ['inventario' => ['Inventario', 'box'], 'voluntarios' => ['Voluntarios', 'heart'], 'respaldos' => ['Respaldos', 'db']],
    'Sitio web' => ['cms' => ['Sitio web', 'globe']],
    'Extras' => [
      'gamificacion' => ['Gamificación', 'trophy'], 'planning' => ['Planning', 'calendar'],
      'reportes' => ['Reportes', 'chart'], 'notificaciones' => ['Notificaciones', 'bell'],
    ],
  ];
@endphp
<a class="sr" href="#main-content">Saltar al contenido</a>
<div class="app" x-data="panelShell()" :class="{ colapsado: colapsado }" @keydown.window.escape="cerrarMenu()">
  <aside class="side" :class="{ abierto: menuMovil }" aria-label="Menú principal">
    <div class="side__logo"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><div><b>Juventud Iskali</b><small>Sistema integral</small></div></div>
    <nav>
      <p class="side__gt">Principal</p>
      <a class="side__a {{ request()->routeIs('dashboard') ? 'on' : '' }}" href="{{ route('dashboard') }}"><x-panel-icono nombre="home"/><span>Dashboard</span></a>
      @foreach ($grupos as $grupo => $modulos)
        @php
          $visibles = array_filter(
            $modulos,
            fn ($datos, $modulo) => $usuario->can('permiso', [$modulo, 'ver']),
            ARRAY_FILTER_USE_BOTH
          );
        @endphp
        @if ($visibles)
          <p class="side__gt">{{ $grupo }}</p>
          @foreach ($visibles as $modulo => [$texto, $icono])
            <a class="side__a {{ request()->routeIs($modulo.'.*') ? 'on' : '' }}" href="{{ $modulo === 'cms' ? route('cms.banners.index') : route($modulo.'.index') }}" title="{{ $texto }}">
              <x-panel-icono :nombre="$icono"/><span>{{ $texto }}</span>
            </a>
          @endforeach
        @endif
      @endforeach
    </nav>
    <div class="side__user">
      <span class="avatar">{{ $iniciales }}</span>
      <div><b>{{ $usuario->nombre }} {{ $usuario->apellido }}</b><small>{{ $usuario->rol?->nombre }}</small></div>
      <form method="POST" action="{{ route('logout') }}" class="side__salir">
        @csrf
        <button type="submit" class="icon-btn" title="Cerrar sesión" aria-label="Cerrar sesión"><x-panel-icono nombre="x"/></button>
      </form>
    </div>
  </aside>
  <div class="velo-m" :class="{ on: menuMovil }" @click="cerrarMenu()"></div>
  <div style="min-width:0">
    <header class="top">
      <button type="button" class="icon-btn mov" id="abrir" aria-label="Abrir menú" @click="abrirMenu()"><x-panel-icono nombre="menu"/></button>
      <button type="button" class="icon-btn des" id="plegar" aria-label="Contraer menú" @click="plegar()"><x-panel-icono nombre="panel"/></button>
      <span class="rolchip">{{ $usuario->rol?->nombre }}</span>
      <div class="top__r">
        @can('permiso', ['notificaciones', 'ver'])
          <a class="icon-btn" href="{{ route('notificaciones.index') }}" aria-label="Notificaciones"><x-panel-icono nombre="bell"/></a>
        @endcan
        <button type="button" class="icon-btn" id="tema" aria-label="Cambiar tema" @click="alternarTema()"><x-panel-icono nombre="moon"/></button>
        <span class="avatar avatar--g">{{ $iniciales }}</span>
      </div>
    </header>
    <main class="cont" id="main-content">@yield('content')</main>
  </div>
</div>
</body>
</html>

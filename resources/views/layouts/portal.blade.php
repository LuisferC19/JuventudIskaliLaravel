<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Portal | Juventud Iskali')</title>
  <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body class="portal-body">
  @php($esVoluntario = request()->routeIs('portal.voluntario*', 'portal.actividades*', 'portal.credencial*', 'portal.premios*', 'portal.puntos*', 'portal.campamentos*', 'portal.perfil*'))
  <header class="portal-topbar">
    <a class="portal-brand" href="{{ $esVoluntario ? route('portal.voluntario') : route('portal.donador') }}">
      @php($logo = imagen_base64('img/Logo.jpeg'))
      @if ($logo)
        <img src="{{ $logo }}" alt="Juventud Iskali">
      @else
        <span class="portal-logo-text"><small>- JUVENTUD -</small><strong>ISKALI</strong></span>
      @endif
    </a>
    <nav class="portal-nav portal-nav-desktop" aria-label="Navegación principal">
      @if ($esVoluntario)
        <a class="{{ navegacion_portal_activa('portal.voluntario') }}" href="{{ route('portal.voluntario') }}">Inicio</a>
        <a class="{{ navegacion_portal_activa('portal.actividades') }}" href="{{ route('portal.actividades') }}">Actividades</a>
        <a class="{{ navegacion_portal_activa('portal.campamentos') }}" href="{{ route('portal.campamentos') }}">Campamentos</a>
        <a class="{{ navegacion_portal_activa('portal.premios') }}" href="{{ route('portal.premios') }}">Premios</a>
        <a class="{{ navegacion_portal_activa('portal.puntos') }}" href="{{ route('portal.puntos') }}">Puntos</a>
        <a class="{{ navegacion_portal_activa('portal.perfil') }}" href="{{ route('portal.perfil') }}">Perfil</a>
      @else
        <a class="activa" href="{{ route('portal.donador') }}">Inicio</a>
        <a href="{{ route('portal.donador') }}#historial">Aportaciones</a>
        <a href="{{ route('portal.donador') }}#diplomas">Diplomas</a>
      @endif
    </nav>
    <div class="portal-user">
      <span>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</span>
      <form method="POST" action="{{ route('logout') }}">@csrf<button class="portal-logout" type="submit">Cerrar sesión</button></form>
    </div>
  </header>
  <main class="portal-main">
    @if (session('success'))
      <div class="aviso aviso-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
      <div class="aviso aviso-error" role="status">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
      <div class="aviso aviso-error" role="status">{{ $errors->first() }}</div>
    @endif
    <section class="portal-hero">@yield('hero')</section>
    <div class="portal-content">@yield('content')</div>
  </main>
  <nav class="portal-nav-mobile" aria-label="Navegación móvil">
    @if ($esVoluntario)
      <a class="{{ navegacion_portal_activa('portal.voluntario') }}" href="{{ route('portal.voluntario') }}"><span aria-hidden="true">⌂</span>Inicio</a>
      <a class="{{ navegacion_portal_activa('portal.actividades') }}" href="{{ route('portal.actividades') }}"><span aria-hidden="true">▦</span>Jornadas</a>
      <a class="{{ navegacion_portal_activa('portal.premios') }}" href="{{ route('portal.premios') }}"><span aria-hidden="true">◇</span>Premios</a>
      <a class="{{ navegacion_portal_activa('portal.puntos') }}" href="{{ route('portal.puntos') }}"><span aria-hidden="true">✦</span>Puntos</a>
      <a class="{{ navegacion_portal_activa('portal.perfil') }}" href="{{ route('portal.perfil') }}"><span aria-hidden="true">○</span>Perfil</a>
    @else
      <a class="activa" href="{{ route('portal.donador') }}"><span aria-hidden="true">⌂</span>Inicio</a>
      <a href="{{ route('portal.donador') }}#historial"><span aria-hidden="true">▤</span>Aportes</a>
      <a href="{{ route('portal.donador') }}#diplomas"><span aria-hidden="true">◇</span>Diplomas</a>
    @endif
  </nav>
  <script>
    window.setTimeout(() => document.querySelectorAll('.aviso').forEach((aviso) => aviso.remove()), 5000);
  </script>
</body>
</html>

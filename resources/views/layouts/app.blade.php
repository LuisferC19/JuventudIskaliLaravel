<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Juventud Iskali')</title>
  @if (Auth::check() && !request()->routeIs('landing', 'login', 'registro', 'recuperar_password', 'portal.donador'))
    <script>
      (function () {
        var desktop = window.matchMedia('(min-width: 1100px)').matches;
        var saved = null;
        try { saved = window.localStorage.getItem('iskali.menu'); } catch (_error) {}
        var open = desktop && (saved === null ? window.innerWidth >= 1280 : saved === 'open');
        document.documentElement.classList.toggle('menu-open', open);
        document.documentElement.setAttribute('data-menu-initializing', '');
      }());
    </script>
  @endif
  @if (request()->routeIs('landing'))
    @vite(['resources/css/Landing_Styles.css', 'resources/js/AppSistema.js'])
  @elseif (request()->routeIs('login', 'registro', 'recuperar_password', 'recuperar_password.reset'))
    @vite(['resources/css/Login_Styles.css'])
  @else
    @vite(['resources/js/ModuleShell.js'])
  @endif
</head>
<body class="@yield('body-class')">
  @if (Auth::check() && !request()->routeIs('landing', 'login', 'registro', 'recuperar_password', 'portal.donador'))
    <a class="skip-link" href="#main-content">Saltar al contenido</a>
    @include('partials.sidebar')
  @endif
  @yield('content')
</body>
</html>

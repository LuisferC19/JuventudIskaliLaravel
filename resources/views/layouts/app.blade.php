<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title', 'Juventud Iskali')</title>
  @php($uiEnabled = request()->routeIs('ui.gallery') || (Auth::check() && !request()->routeIs('landing', 'login', 'registro', 'recuperar_password*', 'portal.*', 'donador.portal')))
  @if ($uiEnabled)
    <script>
      (function () {
        var saved = null;
        try { saved = window.localStorage.getItem('iskali.tema'); } catch (_error) {}
        var dark = saved === null
          ? window.matchMedia('(prefers-color-scheme: dark)').matches
          : saved === 'dark';
        document.documentElement.classList.toggle('dark', dark);
      }());
    </script>
  @endif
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
  @elseif (request()->routeIs('login', 'registro'))
    @vite(['resources/css/Auth_Iski.css', 'resources/js/auth-iski.js'])
  @elseif (request()->routeIs('recuperar_password', 'recuperar_password.reset'))
    @vite(['resources/css/auth.css', 'resources/js/auth-iski.js'])
  @else
    @vite(['resources/js/ModuleShell.js'])
  @endif
</head>
<body class="@yield('body-class') {{ $uiEnabled ? 'ui-panel' : '' }}">
  @if (Auth::check() && !request()->routeIs('landing', 'login', 'registro', 'recuperar_password', 'portal.donador'))
    <a class="skip-link" href="#main-content">Saltar al contenido</a>
    @include('partials.sidebar')
  @endif
  @yield('content')
  @if ($uiEnabled)
    <x-ui.toasts />
    <x-ui.confirm />
  @endif
</body>
</html>

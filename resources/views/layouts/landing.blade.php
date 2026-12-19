<!doctype html>
<html lang="es-MX">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
  <meta name="theme-color" content="#057A6F">
  <title>@yield('title', 'Juventud Iskali')</title>
  <meta name="description" content="@yield('description', 'Colectivo juvenil de servicio y cuidado del ambiente.')">
  @yield('seo')
  @vite(['resources/css/landing.css','resources/js/landing.js'])
</head>
<body>
  <script>document.documentElement.classList.add('js')</script>
  @yield('content')
</body>
</html>

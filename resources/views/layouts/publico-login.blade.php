<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <script>
        (() => {
            let theme = null;
            try {
                theme = localStorage.getItem('iskali-tema') || localStorage.getItem('iskali.tema');
            } catch (_) {}
            if (theme !== 'light' && theme !== 'dark') {
                theme = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.dataset.theme = theme;
        })();
    </script>
    @vite(['resources/css/publico.css', 'resources/js/publico-login.js'])
</head>
<body class="m-0 min-h-screen bg-iskali-background font-sans text-[1.0625rem] leading-[1.55] text-iskali-text antialiased transition-colors duration-300">
    @yield('content')
</body>
</html>

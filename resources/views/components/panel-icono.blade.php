@props(['nombre'])
@php
  $trazos = [
    'home' => 'M3 11 12 3l9 8v10h-6v-7H9v7H3z', 'users' => 'M16 20a6 6 0 0 0-12 0M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M21 20a5 5 0 0 0-4-5M16 3.5a4 4 0 0 1 0 7',
    'heart' => 'M12 21s-9-5.4-9-12a4.8 4.8 0 0 1 9-2.4A4.8 4.8 0 0 1 21 9c0 6.6-9 12-9 12z', 'gift' => 'M3 8h18v4H3zM5 12v9h14v-9M12 8v13M8 8C5 6 7 2 12 8c5-6 7-2 4 0',
    'smile' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M8 14q4 4 8 0M9 9v.5M15 9v.5', 'truck' => 'M3 6h11v11H3zM14 10h4l3 3v4h-7M7 19a2 2 0 1 0 0-4M17 19a2 2 0 1 0 0-4',
    'box' => 'M3 8l9-5 9 5v8l-9 5-9-5zM3 8l9 5 9-5M12 13v8', 'db' => 'M4 6c0-4 16-4 16 0s-16 4-16 0v12c0 4 16 4 16 0V6M4 12c0 4 16 4 16 0',
    'globe' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M3 12h18M12 3c-5 5-5 13 0 18M12 3c5 5 5 13 0 18', 'trophy' => 'M7 4h10v6a5 5 0 0 1-10 0zM7 6H3c0 4 2 5 4 5M17 6h4c0 4-2 5-4 5M12 15v5M8 21h8',
    'calendar' => 'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4', 'chart' => 'M4 20V11M10 20V4M16 20v-7M2 20h20', 'bell' => 'M6 9a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4',
    'megaphone' => 'M3 10v4h4l10 5V5L7 10zM20 9q2 3 0 6M7 14l2 6', 'shield' => 'M12 3 4 6v6c0 5 4 8 8 9 4-1 8-4 8-9V6zM9 12l2 2 4-4', 'alert' => 'M12 3 2 20h20zM12 10v4M12 17v.5',
    'camera' => 'M4 8h4l2-3h4l2 3h4v12H4zM12 10a4 4 0 1 0 0 8 4 4 0 0 0 0-8', 'user' => 'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9M4 21a8 8 0 0 1 16 0',
    'menu' => 'M4 6h16M4 12h16M4 18h16', 'panel' => 'M3 4h18v16H3zM9 4v16', 'moon' => 'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z', 'x' => 'M6 6l12 12M18 6 6 18',
  ];
@endphp
<svg {{ $attributes->merge(['class' => 'ico']) }} viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $trazos[$nombre] ?? $trazos['box'] }}"/></svg>

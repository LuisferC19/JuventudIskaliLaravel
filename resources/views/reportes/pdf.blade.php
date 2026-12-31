<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @include('pdf.partials.estilos')
  <style>
    @page { margin: 18mm 12mm 20mm; }
    body { margin:0;color:#2B2B3A;font-family:Poppins,DejaVu Sans,sans-serif;font-size:9pt; }
    .cintas { width:100%;height:3mm;border-collapse:collapse; }
    .cintas td { width:50%;background:#00909A; }
    .cintas td+td { background:#B5007F; }
    .logo { height:18mm;max-width:45mm; }
    .logo-fallback { height:18mm;text-align:center;font-family:Fredoka,DejaVu Sans,sans-serif; }
    .logo-fallback .juventud { color:#B5007F;font-size:9pt;line-height:4mm;letter-spacing:2mm; }
    .logo-fallback .iskali { color:#00909A;font-size:22pt;font-weight:bold;line-height:11mm;letter-spacing:1pt; }
    .titulo { margin:2mm 0 1mm;color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:20pt;line-height:8mm; }
    .subtitulo { margin:0 0 4mm;color:#6b6b7a;font-size:9pt; }
    .marca { position:fixed;left:35%;top:40%;color:#00909A;font-family:Fredoka,DejaVu Sans,sans-serif;font-size:58pt;font-weight:bold;line-height:21mm;letter-spacing:8pt;opacity:.06;transform:rotate(-24deg); }
    .logo-agua { position:fixed;left:35%;top:34%;width:30%;opacity:.05; }
    .cifras { width:100%;border-collapse:collapse;margin:2mm 0 5mm; }
    .cifras td { width:33.33%;padding:2mm;text-align:center;border:1px solid #DDE3EA;background:#FFFDF8; }
    .cifras strong { display:block;color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:15pt; }
    .cifras span { color:#6b6b7a;font-size:7pt;text-transform:uppercase; }
    .tabla { width:100%;border-collapse:collapse; }
    .tabla th { padding:2mm 1.5mm;background:#00909A;color:#fff;text-align:left;font-size:8pt; }
    .tabla td { padding:1.8mm 1.5mm;border-bottom:.3mm solid #DDE3EA;font-size:7.5pt; }
    .tabla tr:nth-child(even) td { background:#FFFDF8; }
    .vacio { padding:8mm;text-align:center;color:#6b6b7a; }
    .mascota { position:fixed;right:4mm;bottom:2mm;width:17mm; }
  </style>
</head>
<body>
  <table class="cintas"><tr><td></td><td></td></tr></table>
  <div class="marca">ISKALI</div>
  @php($logo = imagen_base64('img/Logo.jpeg'))
  @if ($logo)<img class="logo-agua" src="{{ $logo }}" alt="">@endif
  @if ($logo)<img class="logo" src="{{ $logo }}" alt="Colectivo Juventud Iskali">@else<div class="logo-fallback"><div class="juventud">- JUVENTUD -</div><div class="iskali">ISKALI</div></div>@endif
  <h1 class="titulo">Reporte de {{ ucfirst(str_replace('_', ' ', $tipo)) }}</h1>
  <p class="subtitulo">
    Periodo: {{ $desde ? \Illuminate\Support\Carbon::parse($desde)->format('d/m/Y') : 'inicio' }}
    a {{ $hasta ? \Illuminate\Support\Carbon::parse($hasta)->format('d/m/Y') : 'actualidad' }}
    @if ($region) · Región: {{ str_replace('_', ' ', ucfirst($region)) }}@endif
    @if ($producto) · Producto: {{ $producto }}@endif
  </p>
  <table class="cifras"><tr>
    @foreach ($resumen as $indicador)
      <td><strong>{{ $indicador['valor'] }}</strong><span>{{ $indicador['etiqueta'] }}</span></td>
    @endforeach
  </tr></table>
  <table class="tabla">
    <thead><tr>@foreach ($encabezados as $titulo)<th>{{ $titulo }}</th>@endforeach</tr></thead>
    <tbody>
      @forelse ($filas as $fila)
        <tr>@foreach ($encabezados as $clave => $titulo)<td>{{ is_array($fila) ? ($fila[$clave] ?? '—') : ($fila->{$clave} ?? '—') }}</td>@endforeach</tr>
      @empty
        <tr><td class="vacio" colspan="{{ count($encabezados) }}">No hay registros para los filtros seleccionados.</td></tr>
      @endforelse
    </tbody>
  </table>
  @php($mascota = imagen_base64('img/Mascota_Iski_1.jpeg'))
  @if ($mascota)<img class="mascota" src="{{ $mascota }}" alt="">@endif
  <script type="text/php">
    if (isset($pdf)) {
      $font = $fontMetrics->getFont("Poppins", "normal");
      $pdf->page_text(24, $pdf->get_height() - 24, "Generado por {{ addslashes($usuario) }} · {{ now()->format('d/m/Y H:i') }} · Página {PAGE_NUM} de {PAGE_COUNT}", $font, 7, [43, 43, 58]);
    }
  </script>
</body>
</html>


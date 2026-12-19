<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @include('pdf.partials.estilos')
  <style>
    @page { size: 216mm 140mm; margin:0; }
    *{box-sizing:border-box}
    body{margin:0;color:#2B2B3A;background:#FFFDF8;font-family:Poppins,DejaVu Sans,sans-serif}
    .pagina{position:relative;box-sizing:content-box;width:189.4mm;height:119.4mm;padding:9mm 12mm;border:1.3mm solid #00909A;overflow:hidden}
    .cintas{position:absolute;left:0;top:0;width:100%;height:3mm;border-collapse:collapse}
    .cintas td{width:50%;background:#00909A}.cintas td+td{background:#B5007F}
    .logo{height:13mm;max-width:38mm}
    .fallback{height:13mm;text-align:center;font-family:Fredoka,DejaVu Sans,sans-serif}
    .fallback-juv{color:#B5007F;font-size:8pt;line-height:4mm;letter-spacing:1.6mm}
    .fallback-isk{color:#00909A;font-size:18pt;font-weight:bold;line-height:8mm;letter-spacing:1pt}
    h1{margin:1mm 0;color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:20pt;line-height:8mm;text-align:center}
    .folio{text-align:center;color:#B5007F;font-size:9pt;line-height:4mm;letter-spacing:1pt}
    .tabla{width:100%;margin-top:5mm;border-collapse:collapse}
    .tabla td{width:50%;padding:2.2mm;border-bottom:.3mm solid #DDE3EA;font-size:9pt;vertical-align:top}
    .tabla strong{color:#00909A}
    .leyenda{margin-top:4mm;text-align:center;color:#B5007F;font-size:10pt;font-weight:bold;line-height:5mm}
    .firmas{width:100%;margin-top:5mm;border-collapse:collapse}
    .firmas td{width:50%;padding:5mm 12mm 0;text-align:center;border-top:.4mm solid #2B2B3A;font-size:8pt}
  </style>
</head>
<body>
<div class="pagina">
  <table class="cintas"><tr><td></td><td></td></tr></table>
  @php($logo = recurso_iskali_base64(config('iskali.institucion.logo')))
  @if ($logo)<img class="logo" src="{{ $logo }}" alt="Colectivo Juventud Iskali">@else<div class="fallback"><div class="fallback-juv">- JUVENTUD -</div><div class="fallback-isk">ISKALI</div></div>@endif
  <h1>Comprobante de entrega de apoyo</h1>
  <div class="folio">{{ $entrega->folio }}</div>
  <table class="tabla">
    <tr><td><strong>Beneficiario:</strong> {{ $entrega->beneficiario }}</td><td><strong>Comunidad:</strong> {{ $entrega->comunidad ?: 'No especificada' }}{{ $entrega->municipio ? ' · '.$entrega->municipio : '' }}</td></tr>
    <tr><td><strong>Producto:</strong> {{ $entrega->producto ?: 'No especificado' }}</td><td><strong>Cantidad:</strong> {{ $entrega->cantidad }} {{ $entrega->unidad_medida }}</td></tr>
    <tr><td><strong>Fecha:</strong> {{ \Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->format('d/m/Y H:i') }}</td><td><strong>Estado:</strong> {{ ucfirst(str_replace('_', ' ', $entrega->estado)) }}</td></tr>
    <tr><td><strong>Responsable:</strong> {{ $entrega->responsable }}</td><td><strong>Voluntarios:</strong> {{ $entrega->voluntarios ?: 'No asignados' }}</td></tr>
  </table>
  <div class="leyenda">Apoyo en especie, sin costo para el beneficiario</div>
  <table class="firmas"><tr><td>Entrega</td><td>Recibe (nombre y firma)</td></tr></table>
</div>
</body>
</html>

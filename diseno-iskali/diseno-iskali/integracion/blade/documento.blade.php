{{-- Plantilla unica para todos los documentos. Compatible con DomPDF (sin flex ni grid).
     Coloque la carpeta completa en resources/diseno-iskali. Variables: ver LEEME.md --}}
@php
    $base = resource_path('diseno-iskali');
    $img = fn (string $r) => 'data:image/'.(str_ends_with($r, '.jpg') ? 'jpeg' : 'png').';base64,'.base64_encode(file_get_contents($base.'/'.$r));
    [$W, $H] = ['h' => [297, 210], 'v' => [210, 297], 't' => [210, 148]][$paginas[0]['formato']];
    $fuente = fn (string $f) => str_replace('\\', '/', resource_path('fonts/'.$f));
@endphp
<!doctype html>
<html lang="es"><head><meta charset="utf-8">
<style>
@font-face{font-family:Fredoka;font-weight:bold;src:url("{{ $fuente('Fredoka-Bold.ttf') }}")}
@font-face{font-family:Poppins;font-weight:normal;src:url("{{ $fuente('Poppins-Regular.ttf') }}")}
@font-face{font-family:Poppins;font-weight:bold;src:url("{{ $fuente('Poppins-SemiBold.ttf') }}")}
@font-face{font-family:Dancing;font-weight:bold;src:url("{{ $fuente('DancingScript-Bold.ttf') }}")}
@page{size:{{ $W }}mm {{ $H }}mm;margin:0}
body{margin:0;font-family:Poppins,DejaVu Sans,sans-serif;color:#2B2B3A}
.p{position:relative;width:{{ $W }}mm;height:{{ $H - 0.6 }}mm;overflow:hidden;page-break-after:always}
.p:last-child{page-break-after:auto}
.a{position:absolute;line-height:1}
.c{text-align:center}
.f{font-family:Fredoka;font-weight:bold}
.d{font-family:Dancing;font-weight:bold}
.b{font-weight:bold}
</style></head><body>
@foreach ($paginas as $d)
@php
    $f = $d['formato']; [$c1, $c2] = $d['colores'];
    $largo = mb_strlen($d['nombre']);
    $tn = $largo <= 24 ? 14 : ($largo <= 34 ? 11.5 : ($largo <= 46 ? 9 : 7));
    $firmas = empty($d['sin_firma']) ? ($d['firmas'] ?? ($f === 'h' ? ['presidencia', 'vicepresidencia'] : ['presidencia'])) : [];
    $cargos = ['presidencia' => 'Presidencia', 'vicepresidencia' => 'Vicepresidencia', 'coordinacion' => 'Coordinación', 'tesoreria' => 'Tesorería'];
@endphp
<div class="p">
  <img class="a" style="left:0;top:0;width:{{ $W }}mm;height:{{ $H }}mm" src="{{ $img('fondos/'.$d['estilo'].'-'.$f.'.jpg') }}">
  @if (! empty($d['muestra']))
    <div class="a c f" style="left:0;top:{{ $H / 2 - 12 }}mm;width:{{ $W }}mm;font-size:30mm;color:#EAE7E0;letter-spacing:4mm;transform:rotate(-18deg)">MUESTRA</div>
  @endif

@if ($f === 'h')
  <img class="a" style="left:131mm;top:22mm;width:35mm" src="{{ $img('marca/logo-iskali.png') }}">
  @if ($d['estilo'] === 'koala')<img class="a" style="left:19mm;top:26mm;height:52mm" src="{{ $img('marca/mascota-iski.png') }}">@endif
  @if (! empty($d['medalla']))<img class="a" style="left:220mm;top:25mm;width:33mm" src="{{ $img($d['medalla']) }}">@endif
  <div class="a c f" style="left:40mm;top:47mm;width:217mm;font-size:10.5mm;letter-spacing:1.4mm;color:{{ $c1 }}">{{ $d['titulo'] }}</div>
  <div class="a c" style="left:40mm;top:61mm;width:217mm;font-size:3.7mm;letter-spacing:.7mm;color:#6B6B7A">{{ $d['subtitulo'] }}</div>
  <div class="a c" style="left:40mm;top:71mm;width:217mm;font-size:4.1mm;color:#6B6B7A">{{ $d['intro'] }}</div>
  <div class="a c d" style="left:48mm;top:{{ 78 + (14 - $tn) * .7 }}mm;width:201mm;font-size:{{ $tn }}mm;color:{{ $c2 }}">{{ $d['nombre'] }}</div>
  <div class="a" style="left:78mm;top:96mm;width:141mm;height:.5mm;background:{{ $c1 }}"></div>
  <div class="a c" style="left:48mm;top:99mm;width:201mm;font-size:3.2mm;color:#8A8A98">{{ $d['etiqueta'] }}</div>
  <div class="a c" style="left:50mm;top:106mm;width:197mm;font-size:3.9mm;line-height:5.6mm">{{ $d['texto'] }}</div>
  @foreach ($d['cifras'] ?? [] as $i => [$n, $t])
    @php $x = 148.5 - count($d['cifras']) * 22 + $i * 44; @endphp
    <div class="a c f" style="left:{{ $x }}mm;top:136mm;width:44mm;font-size:6.5mm;color:{{ $c1 }}">{{ $n }}</div>
    <div class="a c" style="left:{{ $x }}mm;top:144mm;width:44mm;font-size:2.6mm;color:#6B6B7A">{{ mb_strtoupper($t) }}</div>
  @endforeach
  @php $conQr = ! empty($d['qrimg']); @endphp
  <img class="a" style="left:{{ $conQr ? 124 : 136 }}mm;top:153mm;width:24mm" src="{{ $img('sellos/sello-'.($d['sello'] ?? 'oficial').'.png') }}">
  @if ($conQr)<img class="a" style="left:154mm;top:155mm;width:20mm" src="{{ $d['qrimg'] }}">@endif
  @foreach ($firmas as $i => $q)
    @php $x = count($firmas) === 1 ? 52 : [52, 185][$i]; @endphp
    <img class="a" style="left:{{ $x + 9 }}mm;top:159mm;width:42mm" src="{{ $img('firmas/firma-'.$q.'.png') }}">
    <div class="a" style="left:{{ $x }}mm;top:174mm;width:60mm;height:.35mm;background:#2B2B3A"></div>
    <div class="a c b" style="left:{{ $x }}mm;top:176mm;width:60mm;font-size:3.1mm">{{ $cargos[$q] }}</div>
    <div class="a c" style="left:{{ $x }}mm;top:181mm;width:60mm;font-size:2.8mm;color:#6B6B7A">Nombre de quien firma</div>
  @endforeach
  <div class="a c" style="left:108mm;top:180mm;width:81mm;font-size:2.7mm;color:#6B6B7A">{{ $d['fecha'] }}@if (! empty($d['folio'])) · {{ $d['folio'] }}@endif</div>
  <div class="a c f" style="left:108mm;top:186mm;width:81mm;font-size:2.6mm;letter-spacing:.6mm;color:{{ $c1 }}">JUNTOS SUMAMOS ESFUERZOS</div>

@elseif ($f === 'v')
  <img class="a" style="left:24mm;top:25mm;width:33mm" src="{{ $img('marca/logo-iskali.png') }}">
  <div class="a" style="left:105mm;top:33mm;width:81mm;text-align:right;font-size:3.2mm;color:#6B6B7A">San Martín Texmelucan, {{ $d['fecha'] }}</div>
  <div class="a f" style="left:24mm;top:54mm;width:165mm;font-size:7.4mm;color:{{ $c1 }}">{{ $d['titulo'] }}</div>
  <div class="a" style="left:24mm;top:65mm;width:28mm;height:1.2mm;background:{{ $c2 }}"></div>
  <div class="a" style="left:24mm;top:72mm;width:162mm;font-size:3.9mm;line-height:5.6mm">{!! nl2br(e($d['texto'])) !!}</div>
  @foreach ($firmas as $q)
    <img class="a" style="left:28mm;top:222mm;width:42mm" src="{{ $img('firmas/firma-'.$q.'.png') }}">
    <div class="a" style="left:24mm;top:237mm;width:64mm;height:.35mm;background:#2B2B3A"></div>
    <div class="a b" style="left:24mm;top:240mm;width:90mm;font-size:3.2mm">{{ $cargos[$q] }} · Juventud Iskali</div>
  @endforeach
  @if (empty($d['sin_firma']))<img class="a" style="left:118mm;top:218mm;width:28mm" src="{{ $img('sellos/sello-'.($d['sello'] ?? 'oficial').'.png') }}">@endif
  @if (! empty($d['qrimg']))<img class="a" style="left:160mm;top:221mm;width:23mm" src="{{ $d['qrimg'] }}">@endif
  <div class="a c f" style="left:24mm;top:{{ empty($d['sin_firma']) ? 255 : 262 }}mm;width:162mm;font-size:2.8mm;letter-spacing:.8mm;color:{{ $c1 }}">JUNTOS SUMAMOS ESFUERZOS</div>

@else
  <img class="a" style="left:90mm;top:20mm;width:30mm" src="{{ $img('marca/logo-iskali.png') }}">
  <div class="a c f" style="left:20mm;top:43mm;width:170mm;font-size:11mm;color:{{ $c2 }}">{{ $d['titulo'] }}</div>
  <div class="a c d" style="left:25mm;top:57mm;width:160mm;font-size:{{ min($tn, 11) }}mm;color:{{ $c1 }}">{{ $d['nombre'] }}</div>
  <div class="a c b" style="left:45mm;top:74mm;width:120mm;font-size:3.3mm;color:#6B6B7A">{{ mb_strtoupper($d['subtitulo']) }}</div>
  <div class="a c" style="left:47mm;top:83mm;width:116mm;font-size:3.7mm;line-height:5.2mm">{{ $d['texto'] }}</div>
  <div class="a c d" style="left:60mm;top:112mm;width:90mm;font-size:5mm">Tu equipo Iskali</div>
  <div class="a c f" style="left:60mm;top:121mm;width:90mm;font-size:2.5mm;letter-spacing:.6mm;color:{{ $c1 }}">JUNTOS SUMAMOS ESFUERZOS</div>
  @if (! empty($d['medalla']))<img class="a" style="left:19mm;top:80mm;width:27mm" src="{{ $img($d['medalla']) }}">@endif
  <img class="a" style="left:164mm;top:86mm;height:40mm" src="{{ $img('marca/mascota-iski.png') }}">
@endif
</div>
@endforeach
</body></html>

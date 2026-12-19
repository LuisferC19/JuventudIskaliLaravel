<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @include('pdf.partials.estilos')
  <style>
    @page { size:210mm 148mm;margin:0; }
    .tarjeta{position:relative;width:210mm;height:148mm;overflow:hidden;background:#FFFDF8 url("{{ cuadricula_base64() }}") repeat;background-size:7mm 7mm}
    .franja{position:absolute;left:0;width:210mm;height:5mm;border-collapse:collapse}
    .franja td{width:21mm;background:#00909A}.franja td:nth-child(even){background:#B5007F}
    .arriba{top:0}.abajo{bottom:0}
    .globo{position:absolute;width:14mm;height:18mm;border-radius:50%;background:#B5007F}
    .globo.teal{background:#00909A}.globo.oro{background:#F4B400}
    .g1{left:11mm;top:20mm;transform:rotate(-10deg)}.g2{left:24mm;top:34mm;width:12mm;height:15mm;transform:rotate(8deg)}
    .g3{right:12mm;top:20mm;transform:rotate(10deg)}.g4{right:26mm;top:34mm;width:12mm;height:15mm;transform:rotate(-8deg)}
    .confeti{position:absolute;width:3mm;height:3mm;border-radius:50%;background:#F4B400}
    .c1{left:54mm;top:10mm}.c2{left:82mm;top:12mm;background:#B5007F}.c3{right:58mm;top:10mm;background:#00909A}
    .c4{left:20mm;bottom:22mm;background:#B5007F}.c5{right:20mm;bottom:22mm;background:#00909A}
    .hoja{position:absolute;left:34mm;top:15mm;width:142mm;height:116mm;overflow:hidden;border:.8mm dashed #00909A;border-radius:5mm;background:#fff}
    .logo{position:absolute;left:51mm;top:18mm;width:40mm;height:15mm;text-align:center}
    .logo-img{max-width:40mm;max-height:14mm}
    .logo-juv{color:#B5007F;font-family:Fredoka,Poppins,sans-serif;font-size:2.8mm;line-height:3mm;letter-spacing:1.6mm}
    .logo-isk{color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:8mm;font-weight:bold;letter-spacing:.5mm;line-height:8mm}
    .titulo{position:absolute;left:5mm;top:36mm;width:132mm;color:#B5007F;font-family:Fredoka,Poppins,sans-serif;font-size:12mm;font-weight:bold;line-height:13mm}
    .titulo span{color:#00909A}
    .nombre{position:absolute;left:8mm;top:54mm;width:126mm;color:#00909A;font-family:"Dancing Script",Poppins,serif;font-size:11mm;font-weight:bold;line-height:14mm}
    .fecha{position:absolute;left:42mm;top:70mm;width:58mm;padding:1mm 0;border-radius:5mm;background:#CDEFF0;color:#00909A;font-size:3.4mm;font-weight:600;line-height:4.5mm;letter-spacing:.5mm;text-transform:uppercase}
    .mensaje{position:absolute;left:12mm;top:80mm;width:100mm;height:21mm;font-size:2.9mm;line-height:4mm}
    .firma{position:absolute;left:6mm;top:99mm;width:50mm;color:#2B2B3A;font-size:2.8mm;text-align:center}
    .firma-img{display:block;width:35mm;max-height:10mm;margin:0 auto 1mm;object-fit:contain}
    .firma-nombre{font-family:"Dancing Script",Poppins,serif;font-size:4mm}
    .sede{position:absolute;right:8mm;top:102mm;width:34mm;color:#6b6b7a;font-size:2.8mm;text-align:center}
    .lema{position:absolute;left:43mm;top:122mm;width:56mm;color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:2.5mm;letter-spacing:.6mm}
    .mascota{position:absolute;left:150mm;top:108mm;width:15mm;height:15mm}
  </style>
</head>
<body>
<div class="tarjeta">
  <table class="franja arriba"><tr>@for ($i = 0; $i < 10; $i++)<td></td>@endfor</tr></table>
  <table class="franja abajo"><tr>@for ($i = 0; $i < 10; $i++)<td></td>@endfor</tr></table>
  <div class="globo g1"></div><div class="globo teal g2"></div><div class="globo oro g3"></div><div class="globo g4"></div>
  <div class="confeti c1"></div><div class="confeti c2"></div><div class="confeti c3"></div><div class="confeti c4"></div><div class="confeti c5"></div>
  <div class="hoja">
    <div class="logo">
      @php($logo = recurso_iskali_base64(config('iskali.institucion.logo')))
      @if ($logo)<img class="logo-img" src="{{ $logo }}" alt="Colectivo Juventud Iskali">@else<div class="logo-juv">- JUVENTUD -</div><div class="logo-isk">ISKALI</div>@endif
    </div>
    <div class="titulo c">¡Feliz <span>cumple!</span></div>
    <div class="nombre c">{{ $nombre }}</div>
    <div class="fecha c">{{ $fecha }}</div>
    <div class="mensaje c">{{ $mensaje }}</div>
    @php($firmaPresidenta = config('iskali.institucion.firmas.0'))
    @php($imagenFirmaPresidenta = recurso_iskali_base64($firmaPresidenta['imagen']))
    <div class="firma">
      @if ($imagenFirmaPresidenta)<img class="firma-img" src="{{ $imagenFirmaPresidenta }}" alt="">@endif
      <div class="firma-nombre">{{ $firmaPresidenta['nombre'] }}</div>
      {{ $firmaPresidenta['cargo'] }} · Juventud Iskali
    </div>
    <div class="sede">{{ $sede }}<br>Tu equipo Iskali</div>
    <div class="lema c">{{ config('iskali.institucion.lema') }}</div>
  </div>
  @php($mascota = recurso_iskali_base64('mascota-iski.png'))
  @if ($mascota)<img class="mascota" src="{{ $mascota }}" alt="">@endif
</div>
</body>
</html>

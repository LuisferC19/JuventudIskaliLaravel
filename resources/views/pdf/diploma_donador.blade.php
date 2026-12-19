<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  @include('pdf.partials.estilos')
  @php($tamanoNombre = mb_strlen($receptor) <= 24 ? '17mm' : (mb_strlen($receptor) <= 32 ? '14mm' : (mb_strlen($receptor) <= 42 ? '11.5mm' : '9.5mm')))
  <style>
    @page { size: 297mm 210mm; margin: 0; }
    .pagina { position: relative; width: 297mm; height: 210mm; overflow: hidden; background: #FFFDF8; }
    .marco { position: absolute; left: 7mm; top: 7mm; width: 283mm; height: 196mm; border: 1.6mm solid {{ $nivel['color'] }}; border-radius: 4mm; }
    .marco-interior { position: absolute; left: 11.2mm; top: 11.2mm; width: 274.6mm; height: 187.6mm; border: .35mm solid {{ $nivel['color_oscuro'] }}; border-radius: 2.5mm; }
    .titulo { position:absolute;left:45mm;top:38mm;width:207mm;color:{{ $nivel['color_oscuro'] }};font-family:Fredoka,Poppins,sans-serif;font-size:11.5mm;font-weight:bold;line-height:13mm;letter-spacing:2.5mm; }
    .subtitulo { position:absolute;left:45mm;top:53mm;width:207mm;color:#6b6b7a;font-size:3.6mm;line-height:4.5mm;letter-spacing:1mm; }
    .otorga { position:absolute;left:45mm;top:66mm;width:207mm;color:#6b6b7a;font-size:4.2mm;line-height:5mm;letter-spacing:.6mm; }
    .nombre { position:absolute;left:48.5mm;top:72mm;width:200mm;height:22mm;color:#00909A;font-family:"Dancing Script",Poppins,serif;font-size:{{ $tamanoNombre }};font-weight:bold;line-height:20mm;white-space:nowrap;border-bottom:.5mm solid {{ $nivel['color'] }}; }
    .etiqueta { position:absolute;left:45mm;top:96mm;width:207mm;color:#8a8a98;font-size:3.2mm;line-height:4mm;letter-spacing:.5mm; }
    .texto { position:absolute;left:41mm;top:101mm;width:215mm;height:24mm;font-size:3.9mm;line-height:6.2mm; }
    .cifras { position:absolute;left:51mm;top:129mm;width:195mm;border-collapse:collapse;text-align:center; }
    .cifras td { width:65mm;vertical-align:top; }
    .cifras strong { display:block;color:{{ $nivel['color_oscuro'] }};font-family:Fredoka,Poppins,sans-serif;font-size:7mm;line-height:8mm; }
    .cifras span { color:#6b6b7a;font-size:2.8mm;letter-spacing:.3mm;text-transform:uppercase; }
    .medalla { position:absolute;left:253mm;top:46mm;width:28mm;height:28mm;border:1mm solid {{ $nivel['color_oscuro'] }};border-radius:50%;background:{{ $nivel['color_claro'] }};color:{{ $nivel['color_oscuro'] }};font-family:Fredoka,Poppins,sans-serif; }
    .medalla-inicial { position:absolute;left:0;width:28mm;top:2mm;font-size:10mm;font-weight:bold;line-height:11mm;text-align:center; }
    .nivel { position:absolute;left:0;width:28mm;top:14mm;font-size:2mm;font-weight:bold;line-height:3mm;letter-spacing:.3mm;text-align:center; }
    .liston { position:absolute;top:76mm;width:5mm;height:11mm;background:#B5007F; }
    .liston.uno { left:260mm; }.liston.dos { left:269mm;background:#00909A; }
    .sello { position:absolute;left:108mm;top:150mm;width:22mm;height:22mm; }
    .qr { position:absolute;left:168mm;top:150mm;width:20mm;height:20mm; }
    .fecha { position:absolute;left:138mm;top:173mm;width:80mm;color:#6b6b7a;font-size:3.1mm; }
    .folio { position:absolute;left:138mm;top:178mm;width:80mm;color:#2B2B3A;font-weight:600;font-size:4.2mm;letter-spacing:.8mm; }
    .autenticidad { position:absolute;left:138mm;top:184mm;width:80mm;color:#6b6b7a;font-size:2.5mm; }
    .lema { position:absolute;left:100mm;top:190mm;width:97mm;color:#00909A;font-family:Fredoka,Poppins,sans-serif;font-size:2.9mm;letter-spacing:1mm; }
    .firma { position:absolute;top:171mm;width:62mm;text-align:center;color:#2B2B3A; }
    .firma.una { left:36mm; }.firma.dos { left:199mm; }
    .firma img { display:block;max-width:45mm;max-height:10mm;margin:0 auto 1mm; }
    .firma .linea { border-top:.4mm solid #2B2B3A;padding-top:1mm;font-size:3.2mm;font-weight:600; }
    .firma .nombre-firma { color:#6b6b7a;font-size:3mm; }
  </style>
</head>
<body>
<div class="pagina">
  <div class="marco"></div><div class="marco-interior"></div>
  @include('pdf.partials.cintas')
  @include('pdf.partials.petalos')
  @include('pdf.partials.marca_agua')
  @include('pdf.partials.encabezado')
  <div class="titulo c">RECONOCIMIENTO</div>
  <div class="subtitulo c">Mecenazgo en especie · Nivel {{ $nivel['nombre'] }}</div>
  <div class="medalla"><div class="medalla-inicial">{{ $nivel['inicial'] }}</div><div class="nivel">MECENAS</div></div>
  <div class="liston uno"></div><div class="liston dos"></div>
  <div class="otorga c">Se otorga el presente reconocimiento a</div>
  <div class="nombre c">{{ $receptor }}</div>
  <div class="etiqueta c">{{ $etiqueta }}</div>
  <div class="texto c">
    Por su generosa y constante aportación en especie, que ha permitido llevar apoyo a familias y personas en situación de vulnerabilidad en San Martín Texmelucan y Tlaxcala.
    <strong>{{ $nivel['leyenda'] }}</strong>
  </div>
  <table class="cifras">
    <tr>
      <td><strong>{{ number_format((int) $reconocimiento->total_aportaciones) }}</strong><span>Aportaciones</span></td>
      <td><strong>{{ number_format((int) $reconocimiento->total_beneficiarios) }}</strong><span>Personas beneficiadas</span></td>
      <td><strong>{{ $reconocimiento->periodo }}</strong><span>Periodo</span></td>
    </tr>
  </table>
  @php($sello = recurso_iskali_base64(config('iskali.institucion.sello')))
  @if ($sello)<img class="sello" src="{{ $sello }}" alt="Sello de prueba">@endif
  <img class="qr" src="{{ qr_base64($urlVerificacion) }}" alt="Código QR de verificación">
  <div class="fecha c">Emitido el {{ \Illuminate\Support\Carbon::parse($reconocimiento->fecha_emision)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</div>
  <div class="folio c">{{ $reconocimiento->folio }}</div>
  <div class="autenticidad c">Verifique su autenticidad escaneando el código QR</div>
  <div class="lema c">{{ config('iskali.institucion.lema') }}</div>
  @foreach (config('iskali.institucion.firmas') as $indice => $firma)
    @php($firmaImagen = recurso_iskali_base64($firma['imagen']))
    <div class="firma {{ $indice === 0 ? 'una' : 'dos' }}">
      @if ($firmaImagen)<img src="{{ $firmaImagen }}" alt="">@else<div style="height:12mm;"></div>@endif
      <div class="linea">{{ $firma['cargo'] }}</div>
      <div class="nombre-firma">{{ $firma['nombre'] }}</div>
    </div>
  @endforeach
</div>
</body>
</html>

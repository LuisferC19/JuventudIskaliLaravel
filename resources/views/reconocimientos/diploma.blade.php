<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <style>
    @page { margin: 20px; }
    body { margin: 0; font-family: "DejaVu Sans", sans-serif; color: #173b37; }
    .watermark { position: fixed; width: 430px; height: 430px; left: 50%; top: 50%; margin-left: -215px; margin-top: -215px; opacity: 0.08; z-index: -1; }
    .certificate { width: 100%; height: 750px; box-sizing: border-box; border: 12px solid #0aafa0; outline: 3px solid #087f74; outline-offset: -22px; padding: 38px 70px; text-align: center; position: relative; }
    .logo { float: left; width: 160px; max-height: 54px; object-fit: contain; }
    .logo-fallback { float: left; width: 160px; height: 54px; font-family: Fredoka, "DejaVu Sans", sans-serif; text-align: center; }
    .logo-fallback .juventud { color: #B5007F; font-size: 13px; line-height: 18px; letter-spacing: 3px; }
    .logo-fallback .iskali { color: #00909A; font-size: 28px; font-weight: bold; line-height: 34px; letter-spacing: 2px; }
    .seal { position: absolute; top: 24px; right: 94px; width: 82px; height: 82px; }
    .mascot { position: absolute; top: 30px; right: 18px; width: 60px; }
    h1 { margin: 82px 0 8px; font-size: 38px; color: #087f74; }
    .award { font-size: 16px; margin-top: 20px; }
    .receiver { font-size: 32px; font-weight: bold; margin: 12px 0 18px; }
    .description { width: 75%; margin: 0 auto; font-size: 16px; line-height: 1.5; }
    .campaign { margin-top: 12px; font-size: 14px; }
    .folio { margin-top: 18px; font-size: 17px; font-weight: bold; color: #087f74; }
    .signature { position: absolute; bottom: 45px; width: 220px; color: #173b37; }
    .signature.one { left: 12%; }
    .signature.two { right: 12%; }
    .signature img { display: block; max-width: 170px; max-height: 38px; margin: 0 auto 3px; }
    .signature-line { border-top: 1px solid #173b37; padding-top: 6px; }
  </style>
</head>
<body>
  @php($logo = recurso_iskali_base64(config('iskali.institucion.logo')))
  @php($sello = recurso_iskali_base64(config('iskali.institucion.sello')))
  @php($mascota = recurso_iskali_base64('mascota-iski.png'))
  @if ($logo)
    <img class="watermark" src="{{ $logo }}" alt="">
  @endif
  <div class="certificate">
    @if ($logo)
      <img class="logo" src="{{ $logo }}" alt="Colectivo Juventud Iskali">
    @else
      <div class="logo-fallback"><div class="juventud">- JUVENTUD -</div><div class="iskali">ISKALI</div></div>
    @endif
    @if ($sello)<img class="seal" src="{{ $sello }}" alt="Sello de prueba">@endif
    @if ($mascota)<img class="mascot" src="{{ $mascota }}" alt="Mascota Iski">@endif
    <h1>Diploma de agradecimiento</h1>
    <div class="award">Se otorga a:</div>
    <div class="receiver">{{ $receptor }}</div>
    <div class="description">{{ $reconocimiento->descripcion }}</div>
    @if ($campana)<div class="campaign">Por su participación en: <strong>{{ $campana }}</strong></div>@endif
    <div class="campaign">{{ \Illuminate\Support\Carbon::parse($reconocimiento->fecha_emision)->locale('es')->translatedFormat('d \d\e F \d\e Y') }}</div>
    <div class="folio">Folio: {{ $reconocimiento->folio }}</div>
    @foreach (config('iskali.institucion.firmas') as $indice => $firma)
      @php($firmaImagen = recurso_iskali_base64($firma['imagen']))
      <div class="signature {{ $indice === 0 ? 'one' : 'two' }}">
        @if ($firmaImagen)<img src="{{ $firmaImagen }}" alt="">@else<div style="height:38px;"></div>@endif
        <div class="signature-line"><strong>{{ $firma['nombre'] }}</strong><br>{{ $firma['cargo'] }}</div>
      </div>
    @endforeach
  </div>
</body>
</html>

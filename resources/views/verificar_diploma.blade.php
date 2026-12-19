<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Verificación de diploma | Juventud Iskali</title>
  <style>
    body{margin:0;padding:32px;background:#FFFDF8;color:#2B2B3A;font-family:Arial,sans-serif}
    main{max-width:640px;margin:40px auto;padding:32px;border:2px solid #00909A;border-radius:12px;text-align:center}
    img{max-width:180px;max-height:80px;margin-bottom:16px}
    h1{color:#00909A}dt{font-weight:bold;margin-top:14px}dd{margin:4px 0}
    .error{color:#B5007F}
  </style>
</head>
<body>
<main>
  @php($logo = recurso_iskali_base64(config('iskali.institucion.logo')))
  @if ($logo)<img src="{{ $logo }}" alt="Colectivo Juventud Iskali">@else<h2 style="color:#00909A;">ISKALI</h2>@endif
  @if ($reconocimiento)
    <h1>Diploma auténtico</h1>
    <dl>
      <dt>Folio</dt><dd>{{ $reconocimiento->folio }}</dd>
      <dt>Otorgado a</dt><dd>{{ $receptor ?: 'Donador anónimo' }}</dd>
      <dt>Nivel</dt><dd>{{ $reconocimiento->nivel ?: 'Voluntariado' }}</dd>
      <dt>Periodo</dt><dd>{{ $reconocimiento->periodo }}</dd>
      <dt>Fecha de emisión</dt><dd>{{ \Illuminate\Support\Carbon::parse($reconocimiento->fecha_emision)->locale('es')->translatedFormat('j \d\e F \d\e Y') }}</dd>
    </dl>
  @else
    <h1 class="error">Folio no encontrado</h1>
  @endif
</main>
</body>
</html>

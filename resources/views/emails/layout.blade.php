<!doctype html>
<html lang="es">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ $titulo ?? config('iskali.institucion.nombre') }}</title>
</head>
<body style="margin:0;padding:0;background-color:#f3f5f6;font-family:Arial,Helvetica,sans-serif;color:#2B2B3A;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f3f5f6;padding:24px 8px;">
    <tr>
      <td align="center">
        <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%;max-width:600px;background-color:#ffffff;border-collapse:collapse;">
          <tr><td style="height:8px;background-color:#00909A;font-size:0;line-height:0;">&nbsp;</td></tr>
          <tr>
            <td align="center" style="padding:24px 24px 8px;">
              @php($logoPath = resource_path('img/logos-sellos-firmas-iskali/'.config('iskali.institucion.logo')))
              @if (is_file($logoPath) && isset($message))
                <img src="{{ $message->embed($logoPath) }}" width="180" alt="Juventud Iskali" style="display:block;width:180px;max-width:100%;height:auto;border:0;">
              @else
                <strong style="font-size:22px;color:#00909A;">JUVENTUD ISKALI</strong>
              @endif
            </td>
          </tr>
          <tr>
            <td style="padding:12px 32px 0;">
              <h1 style="margin:0;color:#B5007F;font-size:24px;line-height:1.3;text-align:center;">@yield('titulo')</h1>
            </td>
          </tr>
          <tr>
            <td style="padding:20px 32px 28px;font-size:16px;line-height:1.6;">
              @yield('cuerpo')
            </td>
          </tr>
          @hasSection('url_boton')
            <tr>
              <td align="center" style="padding:0 24px 28px;">
                <table role="presentation" cellspacing="0" cellpadding="0" border="0">
                  <tr><td align="center" bgcolor="#00909A" style="border-radius:4px;">
                    <a href="@yield('url_boton')" style="display:inline-block;padding:13px 24px;color:#ffffff;text-decoration:none;font-weight:bold;">@yield('texto_boton')</a>
                  </td></tr>
                </table>
              </td>
            </tr>
          @endif
          <tr>
            <td align="center" style="padding:18px 24px;background-color:#f7f8f8;color:#00909A;font-size:13px;font-weight:bold;letter-spacing:1px;">
              JUNTOS SUMAMOS ESFUERZOS
            </td>
          </tr>
          <tr><td style="height:6px;background-color:#00909A;font-size:0;line-height:0;">&nbsp;</td></tr>
        </table>
      </td>
    </tr>
  </table>
</body>
</html>

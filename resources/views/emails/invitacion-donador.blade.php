@php
  $template = file_get_contents(base_path('diseno-iskali/diseno-iskali/correos/invitacion-donador.html'));
  $template = str_replace('{{url_logo}}', $url_logo, $template);
  $template = str_replace('{{enlace}}', $enlace, $template);
  echo $template;
@endphp

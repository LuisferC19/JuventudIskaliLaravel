@php($logo = recurso_iskali_base64(config('iskali.institucion.logo')))
@if ($logo)
  <img class="abs" src="{{ $logo }}" alt="Colectivo Juventud Iskali" style="left:113.5mm;top:14mm;width:70mm;height:auto;">
@else
  <div class="abs c fre" style="left:103.5mm;top:14mm;width:90mm;color:#B5007F;font-size:4mm;line-height:5mm;letter-spacing:2.2mm;">- JUVENTUD -</div>
  <div class="abs c fre" style="left:103.5mm;top:18mm;width:90mm;color:#00909A;font-size:13mm;font-weight:bold;line-height:14mm;letter-spacing:.8mm;">ISKALI</div>
@endif

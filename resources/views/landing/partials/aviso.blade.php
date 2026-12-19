@php($avisoKey = 'iskali_aviso_'.$aviso['id'].'_'.$aviso['updated_at'])
<aside class="aviso" data-aviso-clave="{{ $avisoKey }}">
  <div class="wrap aviso__inner">
    @if($aviso['imagen'])
      <img class="aviso__imagen" src="{{ $aviso['imagen'] }}" alt="{{ $aviso['alt'] }}" loading="lazy">
    @endif
    <div><strong>{{ $aviso['titulo'] }}</strong>@if($aviso['texto'])<span>{{ $aviso['texto'] }}</span>@endif</div>
    @if($aviso['boton_texto'] && $aviso['boton_url'])<a class="btn btn--mag" href="{{ $aviso['boton_url'] }}">{{ $aviso['boton_texto'] }}</a>@endif
    <button class="aviso__close" type="button" aria-label="Cerrar aviso">×</button>
  </div>
</aside>

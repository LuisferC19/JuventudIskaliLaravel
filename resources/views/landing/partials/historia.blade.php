<section class="historia">
  <div class="wrap">
    <h2 data-reveal>{!! titulo_resaltado($ajustes['titulo_historia']) !!}</h2>
    <div class="timeline" data-reveal>
      <div class="tl__rail" aria-hidden="true"><i class="tl__fill"></i></div>
      <div class="tl__years" role="group" aria-label="Años">
        @foreach($hitos as $hito)<button class="tl__year" type="button" data-year="{{ $hito['anio'] }}" data-title="{{ $hito['titulo'] }}" data-text="{{ $hito['texto'] }}" data-img="{{ $hito['imagen'] }}" data-alt="{{ $hito['alt'] }}" aria-pressed="false"><i></i><span>{{ $hito['anio'] }}</span></button>@endforeach
      </div>
      <div class="tl__pane" aria-live="polite">
        <figure class="tl__fig">@if($hitos[0]['imagen'])<img class="ph" data-image-fallback src="{{ $hitos[0]['imagen'] }}" alt="{{ $hitos[0]['alt'] }}" loading="lazy" width="900" height="506">@endif<span class="image-fallback" data-image-placeholder @if($hitos[0]['imagen']) hidden @endif>Foto no disponible</span></figure>
        <div class="tl__txt"><p class="tl__y" id="tl-year"></p><h3 id="tl-title"></h3><p id="tl-text"></p></div>
      </div>
    </div>
  </div>
</section>

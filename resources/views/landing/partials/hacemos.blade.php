<section class="section hacemos dots" data-scroller>
  <svg class="wave" style="color:var(--lavanda)" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true"><path d="M0 34C240 4 480 64 720 34s480-30 720 0v30H0z"/></svg>
  <div class="wrap--wide hacemos__top"><h2 data-reveal>{!! titulo_resaltado($ajustes['titulo_hacemos'], 'hacemos.') !!}</h2><div class="hacemos__btn"><button class="btn btn--line" type="button" data-dir="-1" aria-label="Anterior"><svg class="i" aria-hidden="true"><use href="#left"/></svg></button><button class="btn btn--line" type="button" data-dir="1" aria-label="Siguiente"><svg class="i" aria-hidden="true"><use href="#right"/></svg></button></div></div>
  <div class="strip" data-track tabindex="0" aria-label="Ejes de trabajo">
    @foreach($ejes as $index=>$eje)
    <article class="eje" tabindex="0">
      <figure class="eje__img"><div class="eje__crop">@if($eje['imagen'])<img class="ph" data-image-fallback src="{{ $eje['imagen'] }}" alt="{{ $eje['alt'] }}" loading="lazy" width="800" height="500">@endif<span class="image-fallback" data-image-placeholder @if($eje['imagen']) hidden @endif>Foto no disponible</span></div><span class="ico {{ ['ico--mag','ico--teal','ico--lila','ico--sun'][$index%4] }}"><svg class="i" aria-hidden="true"><use href="#{{ ['heart','leaf','hand','book'][$index%4] }}"/></svg></span></figure>
      <div class="eje__body">
        <h3>{{ $eje['nombre'] }}</h3>
        <p>{{ $eje['descripcion'] }}</p>
        <ul>
          @foreach(array_slice($eje['proyectos'],0,5) as $proyecto)
            <li>{{ $proyecto }}</li>
          @endforeach
          @if(count($eje['proyectos'])>5)
            <li class="more">y {{ count($eje['proyectos'])-5 }} más…</li>
          @endif
        </ul>
      </div>
    </article>
    @endforeach
  </div>
</section>

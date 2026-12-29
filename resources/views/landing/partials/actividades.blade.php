<section id="actividades" class="section noticias">
  <div class="wrap noticias__grid">
    <div class="noticias__main" data-scroller>
      <div class="noticias__head"><h2 data-reveal>{!! titulo_resaltado($ajustes['titulo_noticias'], 'actividades') !!}</h2><div class="noticias__btn"><button class="btn btn--line" type="button" data-dir="-1" aria-label="Anterior"><svg class="i" aria-hidden="true"><use href="#left"/></svg></button><button class="btn btn--line" type="button" data-dir="1" aria-label="Siguiente"><svg class="i" aria-hidden="true"><use href="#right"/></svg></button></div></div>
      <div class="slides" data-track tabindex="0" aria-label="Noticias, desliza para ver más">
        @forelse($publicaciones as $publicacion)
        <div class="slide"><button class="news" type="button" data-modal data-title="{{ $publicacion['titulo'] }}" data-date="{{ $publicacion['fecha'] }}" data-text="{{ $publicacion['descripcion'] }}" data-image="{{ $publicacion['imagen'] }}" data-alt="{{ $publicacion['alt'] }}">@if($publicacion['imagen'])<img class="ph" data-image-fallback src="{{ $publicacion['imagen'] }}" alt="{{ $publicacion['alt'] }}" loading="lazy" width="640" height="360">@endif<span class="image-fallback" data-image-placeholder @if($publicacion['imagen']) hidden @endif>Foto no disponible</span><span class="news__cap"><b>{{ $publicacion['titulo'] }}</b><small>{{ $publicacion['fecha'] }}</small></span></button></div>
        @empty
        <p class="muted">Pronto compartiremos nuestras noticias y actividades.</p>
        @endforelse
      </div>
    </div>
    <aside class="calendario card" aria-labelledby="cal-t" data-reveal="right">
      <h3 id="cal-t">Calendario de actividades</h3>
      <div class="cal" id="cal-grid" aria-label="Calendario de próximas actividades"></div>
      <div class="cal__detail" id="cal-detail"><b data-t></b><small><span data-d></span> · <span data-z></span></small><p class="loc"><svg class="i" aria-hidden="true"><use href="#lock"/></svg><span>El punto de encuentro se muestra a las personas voluntarias al iniciar sesión.</span></p><a class="btn btn--teal" href="#ayudar">Quiero participar</a></div>
      @if(count($actividades) === 0)<p class="muted">No hay actividades próximas publicadas.</p>@endif
      <noscript><ul>@foreach($actividades as $actividad)<li>{{ $actividad['titulo'] }} · {{ \Illuminate\Support\Carbon::parse($actividad['fecha_iso'])->locale('es')->translatedFormat('j \\d\\e F \\d\\e Y') }} · {{ $actividad['zona'] }}</li>@endforeach</ul></noscript>
    </aside>
  </div>
  <script type="application/json" id="landing-eventos">@json($actividades)</script>
</section>

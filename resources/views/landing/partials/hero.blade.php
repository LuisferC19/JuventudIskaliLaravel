<section id="inicio" class="hero">
  <span class="shape shape--teal" aria-hidden="true" data-speed=".06"></span><span class="shape shape--sun" aria-hidden="true" data-speed=".14"></span><span class="shape shape--lila" aria-hidden="true" data-speed=".1"></span>
  <div class="wrap--wide hero__in">
    @php($lineasHero = array_values(array_filter(preg_split('/\R/', (string) $ajustes['hero_titulo']), fn ($linea) => trim($linea) !== '')))
    <h1 class="hero__h1">@foreach(array_slice($lineasHero, 0, 3) as $indice => $linea)<span class="line l{{ $indice + 1 }}"><span>{!! titulo_resaltado(trim($linea)) !!}</span></span>@endforeach</h1>
    <p class="lead hero__lead">{{ $ajustes['hero_texto'] }}</p>
    <div class="hero__cta"><a class="btn btn--mag btn--lg" href="{{ route('registro') }}">Únete <svg class="i i--go" aria-hidden="true"><use href="#arrow"/></svg></a><a class="btn btn--line btn--lg" href="#acopios">Cómo donar en especie</a></div>
    <div class="quick" aria-label="Accesos rápidos">
      <a class="chip" href="{{ route('registro', ['tipo'=>'voluntario']) }}"><svg class="i" aria-hidden="true"><use href="#users"/></svg> Crear cuenta de voluntario</a>
      <a class="chip" href="#acopios"><svg class="i" aria-hidden="true"><use href="#pin"/></svg> Puntos de acopio</a><a class="chip" href="#actividades"><svg class="i" aria-hidden="true"><use href="#cal"/></svg> Actividades</a>
      @if($whatsapp)<a class="chip" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer"><svg class="i" aria-hidden="true"><use href="#phone"/></svg> WhatsApp y redes</a>@endif
    </div>
  </div>
  <div class="hero__iski-wrap"><img class="hero__iski floaty" src="{{ asset('img/landing/mascota-iski-1.png') }}" alt="Iski, la mascota del colectivo" width="300" height="380"></div>
  <a class="scrollcue" href="#nosotros" aria-label="Seguir bajando"><span>Baja y conócenos</span><svg class="i" aria-hidden="true"><use href="#arrow"/></svg></a>
</section>

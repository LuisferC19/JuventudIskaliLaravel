<section id="aliados" class="section aliados">
  <div class="wrap"><h2 data-reveal>{!! titulo_resaltado($ajustes['titulo_aliados']) !!}</h2>
    <div class="marquee" aria-label="Logos de aliados y colaboradores"><div class="marquee__track">@foreach($aliados as $aliado)<div class="logo-card">@if($aliado['url'])<a href="{{ $aliado['url'] }}" target="_blank" rel="noopener noreferrer" aria-label="{{ $aliado['nombre'] }}">@endif<img src="{{ $aliado['logo'] ?: asset('img/landing/imagen-prueba.jpg') }}" alt="Logo de {{ $aliado['nombre'] }}" loading="lazy" width="110" height="110">@if($aliado['url'])</a>@endif</div>@endforeach</div></div>
    @if(count($aliados))<button class="pause" type="button" aria-pressed="false"><svg class="i" aria-hidden="true"><use href="#pause"/></svg><span>Pausar</span></button>@endif
  </div>
</section>

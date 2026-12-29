<section id="redes" class="section redes">
  <svg class="wave" style="color:var(--texto)" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true"><path d="M0 34C240 4 480 64 720 34s480-30 720 0v30H0z"/></svg>
  <div class="wrap"><h2 data-reveal>{!! titulo_resaltado($ajustes['titulo_redes']) !!}</h2><div class="redes__grid">
    @if(url_segura($ajustes['red_instagram'] ?? null))<a class="red red--ig" href="{{ url_segura($ajustes['red_instagram']) }}" target="_blank" rel="noopener noreferrer" data-reveal="scale"><b>Instagram</b><span>{{ $ajustes['sitio_titulo'] }}</span></a>@endif
    @if(url_segura($ajustes['red_tiktok'] ?? null))<a class="red red--tt" href="{{ url_segura($ajustes['red_tiktok']) }}" target="_blank" rel="noopener noreferrer" data-reveal="scale"><b>TikTok</b><span>{{ $ajustes['sitio_titulo'] }}</span></a>@endif
    @if(url_segura($ajustes['red_facebook'] ?? null))<a class="red red--fb" href="{{ url_segura($ajustes['red_facebook']) }}" target="_blank" rel="noopener noreferrer" data-reveal="scale"><b>Facebook</b><span>{{ $ajustes['sitio_titulo'] }}</span></a>@endif
    @if($whatsapp)<a class="red red--wa" href="{{ $whatsapp }}" target="_blank" rel="noopener noreferrer" data-reveal="scale"><b>WhatsApp</b><span>Escríbenos directamente</span></a>@endif
  </div></div>
</section>

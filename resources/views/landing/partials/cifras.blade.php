<section class="cifras" aria-label="Nuestro impacto">
  <svg class="wave" viewBox="0 0 1440 64" preserveAspectRatio="none" aria-hidden="true"><path d="M0 34C240 4 480 64 720 34s480-30 720 0v30H0z"/></svg>
  <div class="wrap cifras__grid">
    <div class="cifra"><b data-count="{{ $cifras['voluntarios'] }}">{{ $cifras['voluntarios'] }}</b><span>voluntarias y voluntarios activos</span></div>
    <div class="cifra"><b data-count="{{ $cifras['familias'] }}">{{ $cifras['familias'] }}</b><span>personas o familias apoyadas</span></div>
    <div class="cifra"><b data-count="{{ $cifras['articulos'] }}">{{ number_format($cifras['articulos'],0,'.',',') }}</b><span>artículos recibidos</span></div>
    <div class="cifra"><b data-count="{{ $cifras['campanas'] }}">{{ $cifras['campanas'] }}</b><span>campañas activas ahora</span></div>
  </div>
</section>

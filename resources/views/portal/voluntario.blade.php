@extends('layouts.portal')
@section('title', 'Mi portal | Juventud Iskali')
@section('hero')
  <div class="portal-hero-inner">
    <p class="portal-eyebrow">Portal del voluntariado</p>
    <h1>Hola, {{ $voluntario->nombre }}.</h1>
    <p>Tu tiempo y energía hacen posible cada jornada.</p>
  </div>
@endsection
@section('content')
  <section class="portal-grid portal-grid-two">
    <article class="tarjeta">
      <p class="portal-eyebrow">Bolsa 1</p>
      <h2>Puntos para canjear</h2>
      <p class="portal-puntos">{{ number_format($bolsa->puntos_canjeables) }}</p>
      <a class="boton boton-primario" href="{{ route('portal.premios') }}">Explorar premios</a>
    </article>
    <article class="tarjeta">
      <p class="portal-eyebrow">Bolsa 2</p>
      <h2>Historial para campamentos</h2>
      <p class="portal-puntos">{{ number_format($bolsa->puntos_campamento) }}</p>
      @if ($campamento)
        @if ($bolsa->campamento_bloqueado)
          <div class="aviso aviso-error">Tienes {{ $bolsa->faltas_injustificadas }} faltas injustificadas. Al llegar a 2, no se puede participar en campamentos.</div>
        @elseif ($puntosRestantes === 0)
          <p>¡Ya calificas! · {{ $campamento->nombre }}</p>
        @else
          <p>Te faltan {{ $puntosRestantes }} puntos para {{ $campamento->nombre }}.</p>
        @endif
        <progress class="barra-progreso" value="{{ min(100, (int) round($bolsa->puntos_campamento / max(1, $campamento->umbral_puntos) * 100)) }}" max="100" aria-label="Progreso del campamento"></progress>
        <small>{{ $campamento->umbral_puntos }} puntos · {{ str_replace('_', ' ', ucfirst($campamento->zona)) }}</small>
      @else
        <p class="texto-suave">Aún no hay un campamento abierto para tu sede.</p>
      @endif
      <a class="boton boton-secundario" href="{{ route('portal.campamentos') }}">Ver campamentos</a>
    </article>
  </section>

  <section class="tarjeta">
    <div class="portal-section-heading">
      <h2>Mis próximas jornadas</h2>
      <a class="boton boton-secundario" href="{{ route('portal.actividades') }}">Explorar actividades</a>
    </div>
    <div class="lista-reglada">
      @forelse ($actividades as $actividad)
        <div class="fila-reglada">
          <div><strong>{{ $actividad->titulo }}</strong><small>{{ \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('d/m/Y · H:i') }} · {{ str_replace('_', ' ', ucfirst($actividad->zona)) }}</small></div>
          <a class="boton boton-primario" href="{{ route('portal.credencial', $actividad->id_actividad) }}">Mi credencial</a>
        </div>
      @empty
        <p class="estado-vacio">Aún no tienes actividades inscritas. Explora las próximas jornadas.</p>
      @endforelse
    </div>
  </section>

  <section class="portal-grid portal-grid-two">
    <article class="tarjeta">
      <div class="portal-section-heading"><h2>Avisos recientes</h2><a href="{{ route('notificaciones.index') }}">Ver todos</a></div>
      <div class="lista-reglada">
        @forelse ($notificaciones as $notificacion)
          <div class="fila-reglada fila-simple"><div><strong>{{ $notificacion->asunto }}</strong><small>{{ $notificacion->mensaje }}</small></div></div>
        @empty
          <p class="estado-vacio">No tienes avisos recientes.</p>
        @endforelse
      </div>
    </article>
    <article class="tarjeta tarjeta-accion">
      <h2>Un recuerdo de tu jornada</h2>
      <p>Descarga tu tarjeta de cumpleaños para compartirla.</p>
      <a class="boton boton-primario" href="{{ route('portal.tarjeta') }}">Descargar mi tarjeta de cumpleaños</a>
    </article>
  </section>
@endsection

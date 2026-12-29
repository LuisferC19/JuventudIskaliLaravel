@extends('layouts.portal')
@section('title', 'Mi portal de donador | Juventud Iskali')
@section('hero')
  <div class="portal-hero-inner">
    <p class="portal-eyebrow">Tu impacto cuenta</p>
    <h1>Hola, {{ auth()->user()->nombre }}.</h1>
    <p>Gracias por sumar esfuerzos con Juventud Iskali.</p>
  </div>
@endsection
@section('content')
  <section class="portal-grid portal-grid-two">
    <article class="tarjeta">
      <p class="portal-eyebrow">Mis donaciones</p>
      <h2>{{ $donaciones->count() }}</h2>
      <p>Aportaciones registradas</p>
    </article>
    <article class="tarjeta">
      <p class="portal-eyebrow">Puntos acumulados</p>
      <p class="portal-puntos">{{ number_format($puntos) }}</p>
    </article>
  </section>
  <section class="tarjeta">
    <div class="portal-section-heading">
      <h2>Historial de mis donaciones</h2>
      <a class="boton boton-secundario" href="{{ route('portal.donador') }}">Ver detalle completo</a>
    </div>
    <div class="lista-reglada">
      @forelse ($donaciones as $donacion)
        <div class="fila-reglada">
          <div>
            <strong>{{ $donacion->detalle_especie ?: 'Donación en especie' }}</strong>
            <small>{{ \Illuminate\Support\Carbon::parse($donacion->fecha_recepcion)->format('d/m/Y') }} · {{ $donacion->campana ?: 'Sin campaña' }}</small>
          </div>
          @if ($donacion->cantidad !== null)
            <strong>{{ $donacion->cantidad }} {{ $donacion->unidad_medida }}</strong>
          @endif
          <span class="chip">{{ ucfirst($donacion->estado) }}</span>
        </div>
      @empty
        <p class="estado-vacio">Aún no tienes donaciones registradas.</p>
      @endforelse
    </div>
  </section>
@endsection

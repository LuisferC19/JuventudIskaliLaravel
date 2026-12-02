@extends('layouts.portal')
@section('title', 'Campamentos | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Bolsa 2 · {{ number_format($bolsa->puntos_campamento) }} puntos</p><h1>Campamentos abiertos</h1><p>Consulta tu avance y los requisitos de cada campamento.</p></div>
@endsection
@section('content')
  <section class="portal-grid portal-grid-two">
    @forelse ($campamentos as $campamento)
      <article class="tarjeta">
        <span class="chip">{{ $campamento->califica ? 'Calificas' : ($bolsa->campamento_bloqueado ? 'No disponible por faltas' : 'Te faltan '.$campamento->restantes.' puntos') }}</span>
        <h2>{{ $campamento->nombre }}</h2>
        <p>{{ $campamento->descripcion }}</p>
        <p>{{ \Illuminate\Support\Carbon::parse($campamento->fecha_inicio)->format('d/m/Y') }}@if ($campamento->fecha_fin)–{{ \Illuminate\Support\Carbon::parse($campamento->fecha_fin)->format('d/m/Y') }}@endif · {{ str_replace('_', ' ', ucfirst($campamento->zona)) }}</p>
        <p>Cupo: {{ $campamento->cupo ?: 'Sin límite indicado' }} · Umbral: {{ $campamento->umbral_puntos }} puntos</p>
        @if ($bolsa->campamento_bloqueado)
          <p class="aviso aviso-error">Tienes {{ $bolsa->faltas_injustificadas }} faltas injustificadas; 2 faltas bloquean el acceso a campamentos.</p>
        @endif
        <progress class="barra-progreso" value="{{ $campamento->progreso }}" max="100" aria-label="Progreso hacia el umbral del campamento"></progress>
      </article>
    @empty
      <p class="estado-vacio">No hay campamentos abiertos disponibles para tu sede en este momento.</p>
    @endforelse
  </section>
@endsection

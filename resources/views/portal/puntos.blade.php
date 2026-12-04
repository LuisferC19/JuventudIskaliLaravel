@extends('layouts.portal')
@section('title', 'Mis puntos | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Tu recorrido</p><h1>Historial de puntos</h1><p>Las dos bolsas te acompañan con propósitos distintos: la Bolsa 1 se puede canjear y la Bolsa 2 cuenta para campamentos.</p></div>
@endsection
@section('content')
  <section class="portal-grid portal-grid-three">
    <article class="tarjeta"><p class="portal-eyebrow">Total ganado</p><h2>{{ number_format($resumen['ganados']) }} puntos</h2></article>
    <article class="tarjeta"><p class="portal-eyebrow">Total canjeado</p><h2>{{ number_format($resumen['canjeados']) }} puntos</h2></article>
    <article class="tarjeta"><p class="portal-eyebrow">Faltas injustificadas</p><h2>{{ $resumen['faltas'] }}</h2></article>
  </section>
  <section class="tarjeta">
    <h2>Movimientos recientes</h2>
    <div class="lista-reglada">
      @forelse ($movimientos as $movimiento)
        <div class="fila-reglada fila-movimiento">
          <div><strong>{{ ucfirst($movimiento->tipo) }}</strong><small>{{ $movimiento->actividad ?: $movimiento->motivo ?: 'Movimiento de puntos' }} · {{ \Illuminate\Support\Carbon::parse($movimiento->fecha)->format('d/m/Y H:i') }}</small></div>
          <span class="movimiento-puntos {{ $movimiento->puntos_canjeables >= 0 ? 'positivo' : 'negativo' }}">Bolsa 1 {{ $movimiento->puntos_canjeables > 0 ? '+' : '' }}{{ $movimiento->puntos_canjeables }}</span>
          <span class="movimiento-puntos {{ $movimiento->puntos_campamento >= 0 ? 'positivo' : 'negativo' }}">Bolsa 2 {{ $movimiento->puntos_campamento > 0 ? '+' : '' }}{{ $movimiento->puntos_campamento }}</span>
        </div>
      @empty
        <p class="estado-vacio">Todavía no hay movimientos de puntos. Tus próximas jornadas aparecerán aquí.</p>
      @endforelse
    </div>
    {{ $movimientos->links() }}
  </section>
@endsection

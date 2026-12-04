@extends('layouts.portal')
@section('title', 'Premios | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Bolsa 1 · {{ number_format($bolsa->puntos_canjeables) }} puntos</p><h1>Catálogo de premios</h1><p>Canjea los puntos que has ganado con tu participación.</p></div>
@endsection
@section('content')
  <section class="portal-grid portal-grid-two">
    @forelse ($premios as $premio)
      @php($faltantes = max(0, (int) $premio->costo_puntos - (int) $bolsa->puntos_canjeables))
      <article class="tarjeta">
        <span class="chip">{{ $premio->stock > 0 ? 'Quedan '.$premio->stock : 'Agotado' }}</span>
        <h2>{{ $premio->nombre }}</h2>
        <p>{{ $premio->descripcion ?: 'Premio del catálogo de Juventud Iskali.' }}</p>
        <p><strong>{{ $premio->costo_puntos }} puntos</strong></p>
        @if ($faltantes > 0)<p class="texto-suave">Te faltan {{ $faltantes }} puntos.</p>@endif
        @if ($premio->stock > 0 && $faltantes === 0)
          <form class="form-canje-directo" method="POST" action="{{ route('portal.canjear', $premio->id_premio) }}">
            @csrf
            <button class="boton boton-primario boton-confirmar-canje" type="submit" data-action="{{ route('portal.canjear', $premio->id_premio) }}" data-nombre="{{ $premio->nombre }}">Canjear</button>
          </form>
        @else
          <button class="boton boton-primario" type="button" disabled>{{ $premio->stock > 0 ? 'Te faltan '.$faltantes.' puntos' : 'Sin existencias' }}</button>
        @endif
      </article>
    @empty
      <p class="estado-vacio">Por ahora no hay premios disponibles en el catálogo.</p>
    @endforelse
  </section>
  <section class="tarjeta">
    <h2>Mis canjes</h2>
    <div class="lista-reglada">
      @forelse ($canjes as $canje)
        <div class="fila-reglada"><div><strong>{{ $canje->premio }}</strong><small>{{ \Illuminate\Support\Carbon::parse($canje->fecha_solicitud)->format('d/m/Y') }} · {{ $canje->puntos_usados }} puntos</small></div><span class="chip">{{ ucfirst($canje->estado) }}</span></div>
      @empty
        <p class="estado-vacio">Aún no tienes canjes registrados.</p>
      @endforelse
    </div>
  </section>
  <div class="modal" id="modal-canje" role="dialog" aria-modal="true" aria-labelledby="modal-canje-titulo">
    <div class="modal-contenido">
      <h2 id="modal-canje-titulo">Confirmar canje</h2>
      <p>¿Quieres solicitar el premio <strong id="nombre-premio-canje"></strong>?</p>
      <form method="POST" id="form-canje" action="">
        @csrf
        <button class="boton boton-primario" type="submit">Confirmar canje</button>
        <button class="boton boton-secundario" type="button" id="cerrar-modal-canje">Seguir explorando</button>
      </form>
    </div>
  </div>
  <script>
    const modalCanje = document.getElementById('modal-canje');
    document.querySelectorAll('.boton-confirmar-canje').forEach((boton) => boton.addEventListener('click', (event) => {
      event.preventDefault();
      document.getElementById('nombre-premio-canje').textContent = boton.dataset.nombre;
      document.getElementById('form-canje').action = boton.dataset.action;
      modalCanje.classList.add('abierto');
      document.getElementById('form-canje').querySelector('button[type="submit"]').focus();
    }));
    document.getElementById('cerrar-modal-canje').addEventListener('click', () => modalCanje.classList.remove('abierto'));
    modalCanje.addEventListener('click', (event) => { if (event.target === modalCanje) modalCanje.classList.remove('abierto'); });
  </script>
@endsection

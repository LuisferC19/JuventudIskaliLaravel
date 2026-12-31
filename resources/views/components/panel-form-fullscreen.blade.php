@props([
    'titulo',
    'subtitulo',
    'icono' => 'user',
    'accion',
    'volver' => 'usuarios.index',
    'metodo' => 'POST',
    'guardar' => 'Guardar',
])
<div class="capa capa--full panel-fullscreen" x-data="{ cerrarConfirmado: false }" x-cloak>
  <div class="pantalla">
    <header class="pantalla__cab">
      <a class="pantalla__volver" href="{{ route($volver) }}">‹ Volver</a>
      <span class="pantalla__ico"><x-panel-icono :nombre="$icono"/></span>
      <div><h2>{{ $titulo }}</h2><small>{{ $subtitulo }}</small></div>
    </header>
    <form method="POST" action="{{ $accion }}">
      @csrf
      @if($metodo !== 'POST') @method($metodo) @endif
      <div class="pantalla__cuerpo">
        <aside class="pantalla__lado">
          <div class="guia">
            <img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt="">
            <p>El rol decide qué puede ver cada quien.</p>
          </div>
        </aside>
        <section class="pantalla__form">
          {{ $slot }}
        </section>
      </div>
      <footer class="pantalla__pie">
        <a class="btn-s" href="{{ route('usuarios.index') }}">Cancelar</a>
        <button type="submit" class="btn-p"><span>{{ $guardar }}</span></button>
      </footer>
    </form>
  </div>
</div>

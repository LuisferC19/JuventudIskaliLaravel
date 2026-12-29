@props(['titulo', 'texto', 'accion', 'metodo' => 'POST', 'boton' => 'Confirmar', 'peligro' => false])
<div class="panel-confirmar" x-data="{ abierto: false }">
  <button type="button" class="btn-i {{ $peligro ? 'btn-s--bad' : '' }}" @click="abierto = true" {{ $attributes }}>{{ $slot }}</button>
  <div class="capa panel-confirmar__capa" x-show="abierto" x-cloak @keydown.escape.window="abierto = false">
    <div class="modal" role="dialog" aria-modal="true" aria-label="{{ $titulo }}">
      <span class="modal__ico {{ $peligro ? 'tono-magenta' : 'tono-teal' }}">!</span>
      <h2>{{ $titulo }}</h2>
      <p>{{ $texto }}</p>
      <form method="POST" action="{{ $accion }}" class="modal__bot">
        @csrf
        @if($metodo !== 'POST') @method($metodo) @endif
        <button type="button" class="btn-s" @click="abierto = false">Cancelar</button>
        <button type="submit" class="{{ $peligro ? 'btn-p btn-p--bad' : 'btn-p' }}">{{ $boton }}</button>
      </form>
    </div>
  </div>
</div>

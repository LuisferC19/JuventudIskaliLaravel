@props(['tipo' => 'ok', 'texto'])
<div class="panel-aviso panel-aviso--{{ $tipo }}" role="status">
  <span>{{ $tipo === 'ok' ? '✓' : '!' }}</span>
  <p>{{ $texto }}</p>
</div>

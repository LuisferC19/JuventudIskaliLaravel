@extends('layouts.panel')
@section('title','Detalle de donador | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>{{ $nombre }}</h1><p>Historial y datos del donador.</p></div><a class="hb hb--l" href="{{ route('donadores.index') }}">Volver</a></header>
  <div class="g">
    <section class="card c5"><h2>Datos</h2><dl class="datos">
      <div><dt>Correo</dt><dd>{{ $donador->email ?: 'Sin correo' }}</dd></div>
      <div><dt>Teléfono</dt><dd>{{ $donador->telefono ?: '—' }}</dd></div>
      <div><dt>Puntos</dt><dd>{{ number_format((float)$donador->puntos_acumulados,0) }}</dd></div>
      <div><dt>Nivel</dt><dd>{{ $donador->nivel?->nombre ?: '—' }}</dd></div>
      <div><dt>Estado</dt><dd>{{ $donador->activo ? 'Activo' : 'Inactivo' }}</dd></div>
    </dl></section>
    <section class="card c7"><h2>Historial de donaciones</h2>
      <div class="panel-table-scroll"><table class="tabla"><thead><tr><th>Donación</th><th>Producto</th><th>Campaña</th><th>Cantidad</th><th>Estado</th></tr></thead><tbody>
      @forelse($historico as $fila)<tr><td>#{{ $fila->id_donacion }}</td><td>{{ $fila->producto ?: '—' }}</td><td>{{ $fila->campana ?: 'General' }}</td><td>{{ $fila->cantidad }}</td><td>{{ ucfirst($fila->estado) }}</td></tr>@empty<tr><td colspan="5" class="panel-empty">Todavía no tiene donaciones.</td></tr>@endforelse
      </tbody></table></div>
    </section>
  </div>
</div>
@endsection

@extends('layouts.panel')
@section('title','Movimientos de inventario | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Movimientos de inventario</h1><p>Historial de entradas, salidas y ajustes.</p></div><a class="hb" href="{{ route('inventario.index') }}"><x-panel-icono nombre="box"/> Volver al inventario</a></header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Historial</h2></div>
    <form method="GET" action="{{ route('inventario.movimientos') }}" class="herr">
      <label class="panel-field"><span>Tipo de bien</span><select name="tipo_bien"><option value="">Todos</option>@foreach($inventario as $bien)<option value="{{ $bien->id_tipo_bien }}" @selected((string)($tipoBienSeleccionado ?? '') === (string)$bien->id_tipo_bien)>{{ $bien->tipo_bien }}</option>@endforeach</select></label>
      <button type="submit" class="btn-s">Filtrar</button>
    </form>
    <x-panel-tabla caption="Movimientos de inventario">
      <thead><tr><th>Fecha</th><th>Tipo de bien</th><th>Movimiento</th><th>Cantidad</th><th>Antes</th><th>Después</th><th>Usuario</th></tr></thead>
      <tbody>
      @forelse($movimientos as $movimiento)
        <tr><td>{{ $movimiento->fecha ? \Illuminate\Support\Carbon::parse($movimiento->fecha)->locale('es')->isoFormat('DD MMM YYYY H:mm') : '—' }}</td><td><strong>{{ $movimiento->tipo_bien }}</strong></td><td>{{ ucfirst($movimiento->tipo_movimiento) }}</td><td>{{ number_format((float)$movimiento->cantidad,2) }} {{ $movimiento->unidad_medida }}</td><td>{{ number_format((float)$movimiento->cantidad_anterior,2) }}</td><td>{{ number_format((float)$movimiento->cantidad_posterior,2) }}</td><td>{{ $movimiento->usuario ?: '—' }}</td></tr>
      @empty
        <tr><td colspan="7" class="panel-empty">No hay movimientos.</td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
  </section>
</div>
@endsection

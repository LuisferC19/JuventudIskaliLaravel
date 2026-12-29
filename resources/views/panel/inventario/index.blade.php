@extends('layouts.panel')
@section('title','Inventario | Juventud Iskali')
@section('content')
<div class="panel-page">
  <header class="pagh"><div><h1>Inventario</h1><p>Consulta lo que hay en almacén.</p></div>
    <a class="hb" href="{{ route('inventario.movimientos') }}"><x-panel-icono nombre="download"/> Ver historial</a>
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif
  <section class="card">
    <div class="card__cab"><h2>Existencias por tipo de bien</h2></div>
    <div class="herr">
      <form class="panel-search" method="GET" action="{{ route('inventario.index') }}"><x-panel-icono nombre="search"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar tipo de bien"></form>
    </div>
    <x-panel-tabla caption="Inventario por tipo de bien">
      <thead><tr><th>Tipo de bien</th><th>Unidad</th><th>Recibido</th><th>Entregado</th><th>Disponible</th><th>Última actualización</th></tr></thead>
      <tbody>
      @forelse($inventario as $bien)
        <tr>
          <td><strong>{{ $bien->tipo_bien }}</strong></td><td>{{ $bien->unidad_medida }}</td>
          <td>{{ number_format((float)$bien->cantidad_total_recibida,2) }}</td>
          <td>{{ number_format((float)$bien->cantidad_total_entregada,2) }}</td>
          <td><strong>{{ number_format((float)$bien->cantidad_disponible,2) }}</strong></td>
          <td>{{ $bien->ultima_actualizacion ? \Illuminate\Support\Carbon::parse($bien->ultima_actualizacion)->locale('es')->isoFormat('DD MMM YYYY H:mm') : '—' }}</td>
        </tr>
      @empty
        <tr><td colspan="6" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay tipos de bien registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$inventario"/>
  </section>

  @can('permiso',['inventario','editar'])
  <section class="card">
    <div class="card__cab"><h2>Ajuste manual</h2></div>
    <form method="POST" action="{{ route('inventario.ajustar') }}" class="form">
      @csrf
      <label class="panel-field"><span>Tipo de bien <em>*</em></span><select name="id_tipo_bien" required>@foreach($tiposBien as $bien)<option value="{{ $bien->id_tipo_bien }}">{{ $bien->tipo_bien }}</option>@endforeach</select></label>
      <x-panel-campo name="cantidad_total_recibida" label="Cantidad recibida nueva" type="number" value="{{ old('cantidad_total_recibida') }}" required/>
      <x-panel-campo name="cantidad_total_entregada" label="Cantidad entregada nueva" type="number" value="{{ old('cantidad_total_entregada') }}" required/>
      <label class="panel-field panel-field--full"><span>Motivo <em>*</em></span><textarea name="motivo" rows="3" required>{{ old('motivo') }}</textarea></label>
      <button type="submit" class="btn-p">Registrar ajuste</button>
    </form>
  </section>
  @endcan
</div>
@endsection

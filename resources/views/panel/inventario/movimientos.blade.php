@extends('layouts.panel')
@section('title','Movimientos de inventario | Juventud Iskali')
@section('content')
<div class="panel-page" x-data="{ clase: '' }">
  <header class="pagh">
    <div><h1>Inventario</h1><p>Historial de entradas, salidas y ajustes.</p></div>
    <a class="btn-s" href="{{ route('inventario.index') }}"><x-panel-icono nombre="box" class="ico--s"/><span>Volver a existencias</span></a>
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <nav class="panel-seg-tabs" aria-label="Secciones de inventario">
    <a href="{{ route('inventario.index') }}">Lo que hay</a>
    <a class="on" href="{{ route('inventario.movimientos') }}">Historial</a>
  </nav>

  <section class="card">
    <div class="card__cab"><h2>Historial de movimientos</h2></div>
    <div class="herr herr--stack">
      <form method="GET" action="{{ route('inventario.movimientos') }}" class="herr" style="margin-bottom:0">
        <label class="panel-field" style="min-width:min(18rem,100%)">
          <span>Tipo de bien</span>
          <select name="tipo_bien" onchange="this.form.submit()">
            <option value="">Todos</option>
            @foreach($inventario as $bien)
              <option value="{{ $bien->id_tipo_bien }}" @selected((string)($tipoBienSeleccionado ?? '') === (string)$bien->id_tipo_bien)>{{ $bien->tipo_bien }}</option>
            @endforeach
          </select>
        </label>
        <button type="submit" class="btn-s">Filtrar</button>
      </form>
      <div class="panel-tabs" role="group" aria-label="Filtrar por tipo de movimiento">
        <button type="button" :aria-pressed="clase === ''" @click="clase = ''">Todos</button>
        <button type="button" :aria-pressed="clase === 'entrada'" @click="clase = 'entrada'">Entradas</button>
        <button type="button" :aria-pressed="clase === 'salida'" @click="clase = 'salida'">Salidas</button>
        <button type="button" :aria-pressed="clase === 'ajuste'" @click="clase = 'ajuste'">Ajustes</button>
      </div>
    </div>
    <x-panel-tabla caption="Movimientos de inventario">
      <thead><tr><th>Fecha</th><th>Tipo</th><th>Qué</th><th>Quién</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($movimientos as $movimiento)
        @php
          $tipoMov = strtolower((string) $movimiento->tipo_movimiento);
          $claseEt = $tipoMov === 'entrada' ? 'ok' : ($tipoMov === 'salida' ? 'w' : 'n');
          $cantidad = rtrim(rtrim(number_format((float) $movimiento->cantidad, 2), '0'), '.');
        @endphp
        <tr x-show="clase === '' || clase === '{{ $tipoMov }}'">
          <td><strong>{{ $movimiento->fecha ? \Illuminate\Support\Carbon::parse($movimiento->fecha)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</strong><small>{{ $movimiento->fecha ? \Illuminate\Support\Carbon::parse($movimiento->fecha)->format('H:i') : '' }}</small></td>
          <td><span class="et et--{{ $claseEt }}">{{ ucfirst($movimiento->tipo_movimiento) }}</span></td>
          <td><strong>{{ $movimiento->tipo_bien }} · {{ $cantidad }} {{ $movimiento->unidad_medida }}</strong><small>{{ $movimiento->motivo ?: ('Antes: '.rtrim(rtrim(number_format((float)$movimiento->cantidad_anterior,2),'0'),'.').' → Después: '.rtrim(rtrim(number_format((float)$movimiento->cantidad_posterior,2),'0'),'.')) }}</small></td>
          <td>{{ $movimiento->usuario ?: '—' }}</td>
          <td><div class="acc-t">
            @if(!empty($movimiento->puede_revertirse_ajuste))
              @can('permiso',['inventario','editar'])
                <form method="POST" action="{{ route('inventario.revertirAjuste') }}">
                  @csrf
                  <input type="hidden" name="id_tipo_bien" value="{{ $movimiento->id_tipo_bien }}">
                  <button type="submit" class="btn-s">Deshacer</button>
                </form>
              @endcan
            @endif
          </div></td>
        </tr>
      @empty
        <tr><td colspan="5" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay movimientos.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
  </section>
</div>
@endsection

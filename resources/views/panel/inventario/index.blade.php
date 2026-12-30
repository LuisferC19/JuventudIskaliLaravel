@extends('layouts.panel')
@section('title','Inventario | Juventud Iskali')
@section('content')
@php
  $abrirAjuste = $errors->hasAny(['id_tipo_bien','cantidad_total_recibida','cantidad_total_entregada','motivo','inventario']);
  $bienInicial = old('id_tipo_bien', $tiposBien->first()?->id_tipo_bien ?? '');
@endphp
<div class="panel-page" x-data="{
  ajuste: {{ $abrirAjuste ? 'true' : 'false' }},
  bienId: '{{ $bienInicial }}',
  recibida: '{{ old('cantidad_total_recibida', '') }}',
  entregada: '{{ old('cantidad_total_entregada', '') }}',
  abrir(id, rec, ent) {
    this.bienId = String(id ?? '');
    this.recibida = rec !== undefined ? String(rec) : '';
    this.entregada = ent !== undefined ? String(ent) : '';
    this.ajuste = true;
  }
}">
  <header class="pagh">
    <div><h1>Inventario</h1><p>Revisa lo que hay en almacén y corrige cantidades.</p></div>
    @can('permiso',['inventario','editar'])
      <button type="button" class="btn-p" @click="abrir('{{ $bienInicial }}', '', '')"><x-panel-icono nombre="plus" class="ico--s"/><span>Ajustar cantidades</span></button>
    @endcan
  </header>
  @if(session('success'))<x-panel-aviso tipo="ok" :texto="session('success')"/>@endif
  @if(session('error'))<x-panel-aviso tipo="bad" :texto="session('error')"/>@endif
  @if($errors->any())<x-panel-aviso tipo="bad" :texto="$errors->first()"/>@endif

  <nav class="panel-seg-tabs" aria-label="Secciones de inventario">
    <a class="on" href="{{ route('inventario.index') }}">Lo que hay</a>
    <a href="{{ route('inventario.movimientos') }}">Historial</a>
  </nav>

  <section class="card">
    <div class="card__cab"><h2>Lo que hay en almacén</h2></div>
    <div class="herr herr--stack">
      <form class="panel-search" method="GET" action="{{ route('inventario.index') }}">
        <x-panel-icono nombre="search" class="ico--s"/><input type="search" name="buscar" value="{{ request('buscar') }}" placeholder="Buscar tipo de bien…" aria-label="Buscar tipo de bien">
      </form>
    </div>
    <x-panel-tabla caption="Inventario por tipo de bien">
      <thead><tr><th>Qué</th><th>Llegó</th><th>Se entregó</th><th>Queda</th><th>¿Alcanza?</th><th>Última vez</th><th>Acciones</th></tr></thead>
      <tbody>
      @forelse($inventario as $bien)
        @php
          $recibido = (float) $bien->cantidad_total_recibida;
          $entregado = (float) $bien->cantidad_total_entregada;
          $disponible = (float) $bien->cantidad_disponible;
          $pct = $recibido > 0 ? max(0, min(100, (int) round(($disponible / $recibido) * 100))) : 0;
          $poco = $pct < 20;
        @endphp
        <tr>
          <td><strong>{{ $bien->tipo_bien }}</strong><small>En {{ $bien->unidad_medida }}</small></td>
          <td>{{ rtrim(rtrim(number_format($recibido, 2), '0'), '.') }}</td>
          <td>{{ rtrim(rtrim(number_format($entregado, 2), '0'), '.') }}</td>
          <td>
            <div class="mini">
              <small>{{ rtrim(rtrim(number_format($disponible, 2), '0'), '.') }} · {{ $pct }}%</small>
              <div class="prog__b"><i class="{{ $poco ? 'bad' : '' }}" style="--p:{{ $pct }}%"></i></div>
            </div>
          </td>
          <td><span class="et et--{{ $poco ? 'bad' : 'ok' }}">{{ $poco ? 'Queda poco' : 'Sí' }}</span></td>
          <td>
            <strong>{{ $bien->ultima_actualizacion ? \Illuminate\Support\Carbon::parse($bien->ultima_actualizacion)->locale('es')->isoFormat('DD MMM YYYY') : '—' }}</strong>
            <small>{{ $bien->actualizado_por ?: '—' }}</small>
          </td>
          <td><div class="acc-t">
            @can('permiso',['inventario','editar'])
              <button type="button" class="btn-s" @click="abrir({{ $bien->id_tipo_bien }}, '{{ $recibido }}', '{{ $entregado }}')">Ajustar</button>
            @endcan
          </div></td>
        </tr>
      @empty
        <tr><td colspan="7" class="panel-empty"><img src="{{ asset('img/panel/mascota-iski-1.png') }}" alt=""><strong>No hay tipos de bien registrados.</strong></td></tr>
      @endforelse
      </tbody>
    </x-panel-tabla>
    <x-panel-paginado :paginador="$inventario"/>
  </section>

  @can('permiso',['inventario','editar'])
  <div class="capa panel-confirmar__capa" x-show="ajuste" x-cloak @keydown.escape.window="ajuste = false" @click.self="ajuste = false">
    <form method="POST" action="{{ route('inventario.ajustar') }}" class="modal modal--form" role="dialog" aria-modal="true" aria-label="Ajustar cantidades">
      @csrf
      <h2>Ajustar cantidades</h2>
      <p>Actualiza las cantidades y escribe el motivo del ajuste.</p>
      <div class="form">
        <label class="panel-field panel-field--full">
          <span>Tipo de bien <em>*</em></span>
          <select name="id_tipo_bien" x-model="bienId" required>
            @foreach($tiposBien as $bien)
              <option value="{{ $bien->id_tipo_bien }}">{{ $bien->tipo_bien }}</option>
            @endforeach
          </select>
          @error('id_tipo_bien')<small class="panel-field__error">{{ $message }}</small>@enderror
        </label>
        <label class="panel-field">
          <span>Llegó (total recibido) <em>*</em></span>
          <input name="cantidad_total_recibida" type="number" step="0.01" min="0" x-model="recibida" required>
          @error('cantidad_total_recibida')<small class="panel-field__error">{{ $message }}</small>@enderror
        </label>
        <label class="panel-field">
          <span>Se entregó (total) <em>*</em></span>
          <input name="cantidad_total_entregada" type="number" step="0.01" min="0" x-model="entregada" required>
          @error('cantidad_total_entregada')<small class="panel-field__error">{{ $message }}</small>@enderror
        </label>
        <label class="panel-field panel-field--full">
          <span>Motivo <em>*</em></span>
          <textarea name="motivo" rows="3" required>{{ old('motivo') }}</textarea>
          @error('motivo')<small class="panel-field__error">{{ $message }}</small>@enderror
        </label>
      </div>
      <div class="modal__bot">
        <button type="button" class="btn-s" @click="ajuste = false">Cancelar</button>
        <button type="submit" class="btn-p">Guardar ajuste</button>
      </div>
    </form>
  </div>
  @endcan
</div>
@endsection

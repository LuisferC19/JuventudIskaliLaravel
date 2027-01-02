@extends('layouts.panel')
@section('title','Editar donación | Juventud Iskali')
@section('content')
@php
  $especie = $donacion->especie;
  $tipo = $especie?->tipoBien;
@endphp
<x-panel-form-fullscreen titulo="Editar donación pendiente" subtitulo="#{{ $donacion->id_donacion }}" accion="{{ route('donaciones.update',$donacion->id_donacion) }}" metodo="PUT" guardar="Guardar cambios">
  <div class="form">
    <div class="panel-form-section">Quién dona</div>
    <div class="panel-field panel-field--full"><span>Donador</span><input value="{{ $donacion->donador?->fisico?->nombre ? trim(($donacion->donador->fisico->nombre).' '.($donacion->donador->fisico->apellido ?? '')) : ($donacion->donador?->moral?->razon_social ?? ($donacion->donador?->grupo?->nombre_grupo ?? 'Donante anónimo')) }}" readonly></div>
    <label class="panel-field"><span>Punto de acopio <em>*</em></span><select name="id_punto" required><option value="">Selecciona un punto</option>@foreach($puntosAcopio as $punto)<option value="{{ $punto->id_punto }}" @selected(old('id_punto',$donacion->id_punto)==$punto->id_punto)>{{ $punto->nombre }}</option>@endforeach</select></label>
    <label class="panel-field"><span>Campaña</span><select name="id_campana"><option value="">Donación general</option>@foreach($todasCampanas as $campana)<option value="{{ $campana->id_campana }}" @selected(old('id_campana',$donacion->id_campana)==$campana->id_campana)>{{ $campana->nombre }}</option>@endforeach</select></label>
    <x-panel-campo name="fecha_recepcion" label="Fecha de recepción" type="date" :value="old('fecha_recepcion',$donacion->fecha_recepcion?->format('Y-m-d') ?? now()->toDateString())" required/>
    <x-panel-campo name="evidencia_url" label="URL de evidencia" type="url" :value="old('evidencia_url',$donacion->evidencia_url)" maxlength="255"/>
    <div class="panel-form-section">Producto donado</div>
    <label class="panel-field"><span>Producto <em>*</em></span><input name="productos[0][producto]" list="lista-productos" maxlength="100" required value="{{ old('productos.0.producto',$tipo?->nombre ?? '') }}"></label>
    <label class="panel-field"><span>Unidad <em>*</em></span><select name="productos[0][unidad_medida]" required>@foreach(['pieza','par','kg','litro','caja','paquete','kit'] as $unidad)<option value="{{ $unidad }}" @selected(old('productos.0.unidad_medida',$tipo?->unidad_medida ?? $especie?->unidad_medida)===$unidad)>{{ ucfirst($unidad) }}</option>@endforeach</select></label>
    <label class="panel-field"><span>Cantidad <em>*</em></span><input name="productos[0][cantidad]" type="number" min="0.01" step="0.01" required value="{{ old('productos.0.cantidad',$especie?->cantidad) }}"></label>
    <label class="panel-field panel-field--full"><span>Descripción</span><textarea name="productos[0][descripcion]" rows="3">{{ old('productos.0.descripcion',$especie?->descripcion) }}</textarea></label>
    <datalist id="lista-productos">@foreach($tiposBien as $bien)<option value="{{ $bien->nombre }}"></option>@endforeach</datalist>
  </div>
</x-panel-form-fullscreen>
@endsection

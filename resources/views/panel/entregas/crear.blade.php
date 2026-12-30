@extends('layouts.panel')
@section('title','Nueva entrega | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nueva entrega" subtitulo="Lo que tiene * es obligatorio." accion="{{ route('entregas.store') }}" guardar="Registrar entrega">
  <div class="form">
    <div class="panel-form-section">Qué se entrega y a quién</div>
    <label class="panel-field panel-field--full"><span>Donación verificada <em>*</em></span><select name="id_donacion" required><option value="">Selecciona una donación verificada</option>@foreach($donaciones as $donacion)<option value="{{ $donacion->id_donacion }}" @selected(old('id_donacion')==$donacion->id_donacion)>#{{ $donacion->id_donacion }} · {{ $donacion->tipo_donacion }} · {{ $donacion->donador }} · {{ $donacion->cantidad }} {{ $donacion->unidad_medida }}</option>@endforeach</select>@error('id_donacion')<small class="panel-field__error">{{ $message }}</small>@enderror</label>
    <label class="panel-field panel-field--full"><span>Beneficiario <em>*</em></span><select name="id_beneficiario" required><option value="">Selecciona un beneficiario</option>@foreach($beneficiarios as $beneficiario)<option value="{{ $beneficiario->id_beneficiario }}" @selected(old('id_beneficiario', request('beneficiario')) == $beneficiario->id_beneficiario)>{{ $beneficiario->nombre }}</option>@endforeach</select>@error('id_beneficiario')<small class="panel-field__error">{{ $message }}</small>@enderror</label>
    <div class="panel-form-section">Registro</div>
    <x-panel-campo name="cantidad_entregada" label="Cantidad entregada" type="number" value="{{ old('cantidad_entregada') }}" required/>
    <x-panel-campo name="fecha_entrega" label="Fecha y hora" type="datetime-local" value="{{ old('fecha_entrega') }}" required/>
    <x-panel-campo name="evidencia_url" label="URL de evidencia" type="url" value="{{ old('evidencia_url') }}" full/>
    <label class="panel-field panel-field--full"><span>Observaciones</span><textarea name="observaciones" rows="4">{{ old('observaciones') }}</textarea></label>
  </div>
</x-panel-form-fullscreen>
@endsection

@extends('layouts.panel')
@section('title','Editar entrega | Juventud Iskali')
@section('content')
@php($fecha=isset($entrega)?\Illuminate\Support\Carbon::parse($entrega->fecha_entrega)->format('Y-m-d\TH:i'):'')
<x-panel-form-fullscreen titulo="Editar entrega" subtitulo="#{{ $entrega->id_entrega }}" accion="{{ route('entregas.update',$entrega->id_entrega) }}" metodo="PUT" guardar="Guardar cambios">
  <div class="form">
    <div class="panel-form-section">Qué se entrega y a quién</div>
    <div class="panel-field panel-field--full"><span>Donación</span><input value="#{{ $entrega->id_donacion }}" readonly></div>
    <label class="panel-field panel-field--full"><span>Beneficiario <em>*</em></span><select name="id_beneficiario" required>@foreach($beneficiarios as $beneficiario)<option value="{{ $beneficiario->id_beneficiario }}" @selected(old('id_beneficiario',$entrega->id_beneficiario)==$beneficiario->id_beneficiario)>{{ $beneficiario->nombre }}</option>@endforeach</select></label>
    <div class="panel-form-section">Registro</div>
    <x-panel-campo name="cantidad_entregada" label="Cantidad entregada" type="number" :value="old('cantidad_entregada',$entrega->cantidad_entregada)" required/>
    <x-panel-campo name="fecha_entrega" label="Fecha y hora" type="datetime-local" :value="old('fecha_entrega',$fecha)" required/>
    <x-panel-campo name="evidencia_url" label="URL de evidencia" type="url" :value="old('evidencia_url',$entrega->evidencia_url)" full/>
    <label class="panel-field panel-field--full"><span>Observaciones</span><textarea name="observaciones" rows="4">{{ old('observaciones',$entrega->observaciones) }}</textarea></label>
  </div>
</x-panel-form-fullscreen>
@endsection

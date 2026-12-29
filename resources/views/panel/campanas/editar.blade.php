@extends('layouts.panel')
@section('title','Editar campaña | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Editar campaña" subtitulo="#{{ $campana->id_campana }}" accion="{{ route('campanas.update',$campana->id_campana) }}" metodo="PUT" guardar="Actualizar campaña">
  <div class="form">
    <div class="panel-form-section">Datos de la campaña</div>
    <x-panel-campo name="nombre" label="Nombre" :value="old('nombre',$campana->nombre)" required full maxlength="150"/>
    <label class="panel-field panel-field--full"><span>Descripción</span><textarea name="descripcion" rows="4">{{ old('descripcion',$campana->descripcion) }}</textarea></label>
    <label class="panel-field"><span>Tipo de meta <em>*</em></span><select name="tipo_meta" required><option value="especie" @selected(old('tipo_meta',$campana->tipo_meta)==='especie')>En especie</option><option value="servicio" @selected(old('tipo_meta',$campana->tipo_meta)==='servicio')>Servicio</option></select></label>
    <x-panel-campo name="meta_cantidad" label="Meta de acopio" type="number" :value="old('meta_cantidad',$campana->meta_cantidad)" required/>
    <x-panel-campo name="fecha_inicio" label="Fecha de inicio" type="date" :value="old('fecha_inicio',$campana->fecha_inicio->format('Y-m-d'))" required/>
    <x-panel-campo name="fecha_cierre" label="Fecha de cierre" type="date" :value="old('fecha_cierre',$campana->fecha_cierre->format('Y-m-d'))" required/>
    <div class="panel-field"><span>Estado</span><input value="{{ ucfirst($campana->estado) }}" readonly></div>
    <x-panel-campo name="imagen_url" label="URL de imagen" type="url" :value="old('imagen_url',$campana->imagen_url)" full/>
  </div>
</x-panel-form-fullscreen>
@endsection

@extends('layouts.panel')
@section('title','Nueva campaña | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nueva campaña" subtitulo="Lo que tiene * es obligatorio." accion="{{ route('campanas.store') }}" guardar="Guardar campaña">
  <div class="form">
    <div class="panel-form-section">Datos de la campaña</div>
    <x-panel-campo name="nombre" label="Nombre" required full maxlength="150" value="{{ old('nombre') }}"/>
    <label class="panel-field panel-field--full"><span>Descripción</span><textarea name="descripcion" rows="4">{{ old('descripcion') }}</textarea>@error('descripcion')<small class="panel-field__error">{{ $message }}</small>@enderror</label>
    <label class="panel-field"><span>Tipo de meta <em>*</em></span><select name="tipo_meta" required><option value="">Selecciona</option><option value="especie" @selected(old('tipo_meta')==='especie')>En especie</option><option value="servicio" @selected(old('tipo_meta')==='servicio')>Servicio</option></select>@error('tipo_meta')<small class="panel-field__error">{{ $message }}</small>@enderror</label>
    <x-panel-campo name="meta_cantidad" label="Meta de acopio" type="number" value="{{ old('meta_cantidad','0') }}" required/>
    <x-panel-campo name="fecha_inicio" label="Fecha de inicio" type="date" value="{{ old('fecha_inicio') }}" required/>
    <x-panel-campo name="fecha_cierre" label="Fecha de cierre" type="date" value="{{ old('fecha_cierre') }}" required/>
    <x-panel-campo name="imagen_url" label="URL de imagen" type="url" value="{{ old('imagen_url') }}" full/>
  </div>
</x-panel-form-fullscreen>
@endsection

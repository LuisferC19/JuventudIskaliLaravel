@extends('layouts.panel')
@section('title', 'Editar actividad | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Editar actividad" subtitulo="{{ $actividad->titulo }}" accion="{{ route('planning.update', $actividad->id_actividad) }}" metodo="PUT" volver="planning.index" guardar="Guardar cambios">
  <div class="form">
    <x-panel-campo name="titulo" label="Título" :value="old('titulo', $actividad->titulo)" required full maxlength="150"/>
    <x-panel-campo name="descripcion" label="Descripción" type="textarea" :value="old('descripcion', $actividad->descripcion)" rows="3" full/>
    <x-panel-campo name="fecha_inicio" label="Inicio" type="datetime-local" :value="old('fecha_inicio', $actividad->fecha_inicio->format('Y-m-d\TH:i'))" required/>
    <x-panel-campo name="fecha_fin" label="Fin" type="datetime-local" :value="old('fecha_fin', $actividad->fecha_fin?->format('Y-m-d\TH:i'))" required/>
    <label class="panel-field">
      <span>Zona <em>*</em></span>
      <select name="zona" required>
        <option value="">— Selecciona —</option>
        <option value="san_martin" @selected(old('zona', $actividad->zona) === 'san_martin')>San Martín</option>
        <option value="tlaxcala" @selected(old('zona', $actividad->zona) === 'tlaxcala')>Tlaxcala</option>
        <option value="ambas" @selected(old('zona', $actividad->zona) === 'ambas')>Ambas</option>
      </select>
      @error('zona')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Estado <em>*</em></span>
      <select name="estado" required>
        <option value="planeada" @selected(old('estado', $actividad->estado) === 'planeada')>Planeada</option>
        <option value="en_curso" @selected(old('estado', $actividad->estado) === 'en_curso')>En curso</option>
        <option value="completada" @selected(old('estado', $actividad->estado) === 'completada')>Completada</option>
        <option value="cancelada" @selected(old('estado', $actividad->estado) === 'cancelada')>Cancelada</option>
      </select>
      @error('estado')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field panel-field--full" x-data="{ puntos: {{ (int) old('puntos', $actividad->puntos) }} }">
      <span>Puntos por asistencia (5 a 20) <em>*</em></span>
      <div class="rango"><input type="range" name="puntos" min="5" max="20" x-model="puntos" value="{{ (int) old('puntos', $actividad->puntos) }}" required><output x-text="puntos">{{ (int) old('puntos', $actividad->puntos) }}</output></div>
      @error('puntos')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <div class="panel-field panel-field--full panel-field--switch">
      <span>Publicar en el sitio web</span>
      <label class="panel-switch"><input type="hidden" name="publicar_en_web" value="0"><input type="checkbox" name="publicar_en_web" value="1" @checked(old('publicar_en_web', $actividad->publicar_en_web)) aria-label="Publicar en el sitio web"><span></span></label>
    </div>
  </div>
</x-panel-form-fullscreen>
@endsection

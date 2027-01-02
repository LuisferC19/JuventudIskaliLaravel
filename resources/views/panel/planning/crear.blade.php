@extends('layouts.panel')
@section('title', 'Nueva actividad | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nueva actividad" :subtitulo="$dia ? \Illuminate\Support\Carbon::parse($dia)->locale('es')->isoFormat('D MMM YYYY') : 'Lo que tiene * es obligatorio.'" accion="{{ route('planning.store') }}" volver="planning.index" guardar="Registrar">
  <div class="form">
    <x-panel-campo name="titulo" label="Título" :value="old('titulo', '')" required full maxlength="150"/>
    <x-panel-campo name="descripcion" label="Descripción" type="textarea" :value="old('descripcion', '')" rows="3" full/>
    <x-panel-campo name="fecha_inicio" label="Inicio" type="datetime-local" :value="old('fecha_inicio', $dia ? $dia.'T10:00' : '')" required/>
    <x-panel-campo name="fecha_fin" label="Fin" type="datetime-local" :value="old('fecha_fin', $dia ? $dia.'T12:00' : '')" required/>
    <label class="panel-field">
      <span>Zona <em>*</em></span>
      <select name="zona" required>
        <option value="">— Selecciona —</option>
        <option value="san_martin" @selected(old('zona', '') === 'san_martin')>San Martín</option>
        <option value="tlaxcala" @selected(old('zona', '') === 'tlaxcala')>Tlaxcala</option>
        <option value="ambas" @selected(old('zona', '') === 'ambas')>Ambas</option>
      </select>
      @error('zona')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Estado <em>*</em></span>
      <select name="estado" required>
        <option value="planeada" @selected(old('estado', 'planeada') === 'planeada')>Planeada</option>
        <option value="en_curso" @selected(old('estado', 'planeada') === 'en_curso')>En curso</option>
        <option value="completada" @selected(old('estado', 'planeada') === 'completada')>Completada</option>
        <option value="cancelada" @selected(old('estado', 'planeada') === 'cancelada')>Cancelada</option>
      </select>
      @error('estado')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field panel-field--full" x-data="{ puntos: {{ (int) old('puntos', 10) }} }">
      <span>Puntos por asistencia (5 a 20) <em>*</em></span>
      <div class="rango"><input type="range" name="puntos" min="5" max="20" x-model="puntos" value="{{ (int) old('puntos', 10) }}" required><output x-text="puntos">{{ (int) old('puntos', 10) }}</output></div>
      @error('puntos')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <div class="panel-field panel-field--full panel-field--switch">
      <span>Publicar en el sitio web</span>
      <label class="panel-switch"><input type="hidden" name="publicar_en_web" value="0"><input type="checkbox" name="publicar_en_web" value="1" @checked(old('publicar_en_web', false)) aria-label="Publicar en el sitio web"><span></span></label>
    </div>
  </div>
</x-panel-form-fullscreen>
@endsection

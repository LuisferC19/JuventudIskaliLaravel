@extends('layouts.panel')
@section('title', 'Editar actividad | Juventud Iskali')
@section('content')
@php
  $inicio = \Illuminate\Support\Carbon::parse($actividad->fecha_inicio)->format('Y-m-d\TH:i');
  $fin = \Illuminate\Support\Carbon::parse($actividad->fecha_fin)->format('Y-m-d\TH:i');
@endphp
<x-panel-form-fullscreen
  titulo="Editar actividad"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ route('planning.update', $actividad->id_actividad) }}"
  volver="planning.index"
  metodo="PUT"
  guardar="Guardar cambios"
>
  <div class="form">
    <div class="panel-form-section">Datos de la actividad</div>
    <x-panel-campo name="titulo" label="Título" type="text" :value="old('titulo', $actividad->titulo)" required full maxlength="150"/>
    <x-panel-campo name="descripcion" label="Descripción" type="textarea" :value="old('descripcion', $actividad->descripcion)" rows="3" full/>

    <div class="panel-form-section">Cuándo y dónde</div>
    <x-panel-campo name="fecha_inicio" label="Fecha y hora de inicio" type="datetime-local" :value="old('fecha_inicio', $inicio)" required/>
    <x-panel-campo name="fecha_fin" label="Fecha y hora de fin" type="datetime-local" :value="old('fecha_fin', $fin)" required/>
    <label class="panel-field">
      <span>Zona <em>*</em></span>
      <select id="zona" name="zona" required>
        <option value="san_martin" @selected(old('zona', $actividad->zona) === 'san_martin')>San Martín</option>
        <option value="tlaxcala" @selected(old('zona', $actividad->zona) === 'tlaxcala')>Tlaxcala</option>
        <option value="ambas" @selected(old('zona', $actividad->zona) === 'ambas')>Ambas</option>
      </select>
      @error('zona')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Estado <em>*</em></span>
      <select id="estado" name="estado" required>
        <option value="planeada" @selected(old('estado', $actividad->estado) === 'planeada')>Planeada</option>
        <option value="en_curso" @selected(old('estado', $actividad->estado) === 'en_curso')>En curso</option>
        <option value="completada" @selected(old('estado', $actividad->estado) === 'completada')>Completada</option>
        <option value="cancelada" @selected(old('estado', $actividad->estado) === 'cancelada')>Cancelada</option>
      </select>
      @error('estado')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>

    <div class="panel-form-section">Puntos y responsable</div>
    <x-panel-campo name="puntos" label="Puntos por asistencia (5 a 20)" type="number" :value="old('puntos', $actividad->puntos)" required min="5" max="20"/>
    <label class="panel-field">
      <span>Responsable</span>
      <select id="id_usuario_responsable" name="id_usuario_responsable">
        <option value="">— Selecciona —</option>
        @foreach($usuarios as $u)
          <option value="{{ $u->id_usuario }}" @selected(old('id_usuario_responsable', $actividad->id_responsable) == $u->id_usuario)>{{ $u->nombre }} {{ $u->apellido }}</option>
        @endforeach
      </select>
      @error('id_usuario_responsable')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <div class="panel-field panel-field--full panel-field--switch">
      <span>Mostrar en la página pública</span>
      <label class="panel-switch"><input type="hidden" name="publicar_en_web" value="0"><input type="checkbox" name="publicar_en_web" id="publicar_en_web" value="1" @checked(old('publicar_en_web', $actividad->publicar_en_web)) aria-label="Publicar en web"><span></span></label>
    </div>
    <small style="grid-column:1/-1;color:var(--muted);font-size:.75rem;">En la página pública solo se muestra el título, la fecha y la zona. El lugar y los puntos nunca se publican.</small>
  </div>
</x-panel-form-fullscreen>
@endsection
@extends('layouts.panel')
@section('title', 'Nuevo voluntario | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="Nuevo voluntario"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ route('voluntarios.store') }}"
  volver="voluntarios.index"
  guardar="Registrar voluntario"
>
  <div class="form">
    <div class="panel-form-section">Persona</div>
    <label class="panel-field panel-field--full">
      <span>Usuario <em>*</em></span>
      <select id="id_usuario" name="id_usuario" required>
        <option value="">— Selecciona —</option>
        @foreach($usuariosDisponibles as $u)
          <option value="{{ $u->id_usuario }}" @selected(old('id_usuario') == $u->id_usuario)>{{ $u->nombre }} {{ $u->apellido }} · {{ $u->email }}</option>
        @endforeach
      </select>
      @error('id_usuario')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <x-panel-campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date" :value="old('fecha_nacimiento')" required max="{{ now()->subYears(15)->toDateString() }}" help="Desde los 15 años. Se usa para la tarjeta de cumpleaños."/>
    <x-panel-campo name="telefono_contacto" label="Teléfono de contacto" type="tel" :value="old('telefono_contacto')" maxlength="20" placeholder="10 dígitos"/>

    <div class="panel-form-section">Colaboración</div>
    <label class="panel-field">
      <span>Zona asignada <em>*</em></span>
      <select id="zona_asignada" name="zona_asignada" required>
        <option value="">— Selecciona —</option>
        <option value="san_martin" @selected(old('zona_asignada') === 'san_martin')>San Martín</option>
        <option value="tlaxcala" @selected(old('zona_asignada') === 'tlaxcala')>Tlaxcala</option>
        <option value="ambas" @selected(old('zona_asignada') === 'ambas')>Ambas</option>
        <option value="otra" @selected(old('zona_asignada') === 'otra')>Otra</option>
      </select>
      @error('zona_asignada')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Disponibilidad <em>*</em></span>
      <select id="disponibilidad" name="disponibilidad" required>
        <option value="">— Selecciona —</option>
        <option value="tiempo_completo" @selected(old('disponibilidad') === 'tiempo_completo')>Tiempo completo</option>
        <option value="medio_tiempo" @selected(old('disponibilidad') === 'medio_tiempo')>Medio tiempo</option>
        <option value="fines_semana" @selected(old('disponibilidad') === 'fines_semana')>Fines de semana</option>
        <option value="bajo_demanda" @selected(old('disponibilidad') === 'bajo_demanda')>Cuando me necesiten</option>
      </select>
      @error('disponibilidad')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <x-panel-campo name="fecha_ingreso" label="Fecha de ingreso" type="date" :value="old('fecha_ingreso', now()->format('Y-m-d'))" required/>
    <div class="panel-field panel-field--full panel-field--switch">
      <span>Voluntario activo</span>
      <label class="panel-switch"><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" id="activo" value="1" @checked(old('activo', true)) aria-label="Voluntario activo"><span></span></label>
    </div>
    <x-panel-campo name="notas" label="Notas" type="textarea" :value="old('notas')" rows="3" full/>
  </div>
</x-panel-form-fullscreen>
@endsection

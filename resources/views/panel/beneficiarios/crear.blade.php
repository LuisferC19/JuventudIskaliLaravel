@extends('layouts.panel')
@section('title','Nuevo beneficiario | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nuevo beneficiario" subtitulo="Lo que tiene * es obligatorio." accion="{{ route('beneficiarios.store') }}" guardar="Registrar beneficiario">
  <div class="form" x-data="{tipo:'{{ old('tipo_persona','fisica') }}'}">
    <div class="panel-form-section">Identificación</div>
    <label class="panel-field panel-field--full"><span>Tipo <em>*</em></span><select name="tipo_persona" x-model="tipo" required><option value="fisica">Persona física</option><option value="moral">Empresa / organización</option><option value="grupo">Grupo comunitario</option></select></label>
    <template x-if="tipo==='fisica'"><div class="form" style="grid-column:1/-1">
      <div class="panel-form-section">Datos personales</div>
      <x-panel-campo name="nombre" label="Nombre" required maxlength="100"/>
      <x-panel-campo name="apellido" label="Apellido" required maxlength="100"/>
      <x-panel-campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date"/>
      <x-panel-campo name="curp" label="CURP" maxlength="18"/>
    </div></template>
    <template x-if="tipo==='moral'"><div class="form" style="grid-column:1/-1">
      <div class="panel-form-section">Datos de la empresa u organización</div>
      <x-panel-campo name="razon_social" label="Nombre de la empresa" required full maxlength="150"/>
      <x-panel-campo name="rfc" label="RFC" maxlength="13"/>
    </div></template>
    <template x-if="tipo==='grupo'"><div class="form" style="grid-column:1/-1">
      <div class="panel-form-section">Datos del grupo</div>
      <x-panel-campo name="nombre_grupo" label="Nombre del grupo" required full maxlength="150"/>
      <x-panel-campo name="representante" label="Representante" full maxlength="150"/>
    </div></template>
    <div class="panel-form-section">Ubicación y estado</div>
    <label class="panel-field panel-field--full"><span>Comunidad <em>*</em></span><select name="id_comunidad" required><option value="">Selecciona una comunidad</option>@foreach($comunidades as $comunidad)<option value="{{ $comunidad->id_comunidad }}" @selected(old('id_comunidad')==$comunidad->id_comunidad)>{{ $comunidad->nombre }}</option>@endforeach</select>@error('id_comunidad')<small class="panel-field__error">{{ $message }}</small>@enderror</label>
    <x-panel-campo name="direccion" label="Dirección" maxlength="255" full/>
    <x-panel-campo name="telefono" label="Teléfono" maxlength="15"/>
    <label class="panel-field"><span>Estado <em>*</em></span><select name="estado" required><option value="activo" @selected(old('estado','activo')==='activo')>Activo</option><option value="en_espera" @selected(old('estado')==='en_espera')>En espera</option><option value="inactivo" @selected(old('estado')==='inactivo')>Inactivo</option></select></label>
  </div>
</x-panel-form-fullscreen>
@endsection

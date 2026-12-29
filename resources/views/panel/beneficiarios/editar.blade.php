@extends('layouts.panel')
@section('title','Editar beneficiario | Juventud Iskali')
@section('content')
@php($tipoActual=$beneficiario->fisico?'fisica':'moral')
<x-panel-form-fullscreen titulo="Editar beneficiario" subtitulo="#{{ $beneficiario->id_beneficiario }}" accion="{{ route('beneficiarios.update',$beneficiario->id_beneficiario) }}" metodo="PUT" guardar="Guardar cambios">
  <div class="form" x-data="{tipo:'{{ old('tipo_persona',$tipoActual) }}'}">
    <div class="panel-form-section">Identificación</div>
    <label class="panel-field panel-field--full"><span>Tipo <em>*</em></span><select name="tipo_persona" x-model="tipo" required><option value="fisica">Persona física</option><option value="moral">Persona moral / organización</option></select></label>
    <template x-if="tipo==='fisica'"><div class="form" style="grid-column:1/-1">
      <div class="panel-form-section">Datos personales</div>
      <x-panel-campo name="nombre" label="Nombre" :value="old('nombre',data_get($beneficiario,'fisico.nombre'))" required maxlength="100"/>
      <x-panel-campo name="apellido" label="Apellido" :value="old('apellido',data_get($beneficiario,'fisico.apellido'))" required maxlength="100"/>
      <x-panel-campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date" :value="old('fecha_nacimiento',data_get($beneficiario,'fisico.fecha_nacimiento')?->format('Y-m-d'))"/>
      <x-panel-campo name="curp" label="CURP" :value="old('curp',data_get($beneficiario,'fisico.curp'))" maxlength="18"/>
    </div></template>
    <template x-if="tipo==='moral'"><div class="form" style="grid-column:1/-1">
      <div class="panel-form-section">Datos de la organización</div>
      <x-panel-campo name="razon_social" label="Nombre de la empresa" :value="old('razon_social',data_get($beneficiario,'moral.razon_social'))" required full maxlength="150"/>
      <x-panel-campo name="rfc" label="RFC" :value="old('rfc',data_get($beneficiario,'moral.rfc'))" maxlength="13"/>
    </div></template>
    <div class="panel-form-section">Ubicación y estado</div>
    <label class="panel-field panel-field--full"><span>Comunidad <em>*</em></span><select name="id_comunidad" required><option value="">Selecciona una comunidad</option>@foreach($comunidades as $comunidad)<option value="{{ $comunidad->id_comunidad }}" @selected(old('id_comunidad',$beneficiario->id_comunidad)==$comunidad->id_comunidad)>{{ $comunidad->nombre }}</option>@endforeach</select></label>
    <x-panel-campo name="direccion" label="Dirección" :value="old('direccion',$beneficiario->direccion)" maxlength="255" full/>
    <x-panel-campo name="telefono" label="Teléfono" :value="old('telefono',$beneficiario->telefono)" maxlength="15"/>
    <label class="panel-field"><span>Estado <em>*</em></span><select name="estado" required><option value="activo" @selected(old('estado',$beneficiario->estado)==='activo')>Activo</option><option value="en_espera" @selected(old('estado',$beneficiario->estado)==='en_espera')>En espera</option><option value="inactivo" @selected(old('estado',$beneficiario->estado)==='inactivo')>Inactivo</option></select></label>
  </div>
</x-panel-form-fullscreen>
@endsection

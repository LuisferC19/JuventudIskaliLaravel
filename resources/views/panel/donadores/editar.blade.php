@extends('layouts.panel')
@section('title','Editar donador | Juventud Iskali')
@section('content')
@php($tipoActual = $donador->fisico ? 'fisica' : ($donador->moral ? 'moral' : ($donador->grupo ? 'grupo' : 'anonimo')))
<x-panel-form-fullscreen titulo="Editar donador" subtitulo="#{{ $donador->id_donador }}" accion="{{ route('donadores.update',$donador->id_donador) }}" metodo="PUT" guardar="Guardar cambios">
  <div class="form" x-data="{ tipo: '{{ old('tipo_persona',$tipoActual) }}' }">
    <div class="panel-form-section">Tipo de donador</div>
    <label class="panel-field panel-field--full"><span>Tipo <em>*</em></span>
      <select name="tipo_persona" x-model="tipo" required>
        <option value="fisica">Persona física</option><option value="moral">Persona moral / empresa</option><option value="grupo">Grupo</option><option value="anonimo">Anónimo</option>
      </select>
    </label>
    <template x-if="tipo === 'fisica'">
      <div class="form" style="grid-column:1/-1">
        <div class="panel-form-section">Datos personales</div>
        <x-panel-campo name="nombre" label="Nombre" :value="data_get($donador,'fisico.nombre')" required maxlength="100"/>
        <x-panel-campo name="apellido" label="Apellido" :value="data_get($donador,'fisico.apellido')" required maxlength="100"/>
        <x-panel-campo name="curp" label="CURP" :value="data_get($donador,'fisico.curp')" maxlength="18"/>
        <x-panel-campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date" :value="data_get($donador,'fisico.fecha_nacimiento')"/>
      </div>
    </template>
    <template x-if="tipo === 'moral'">
      <div class="form" style="grid-column:1/-1">
        <div class="panel-form-section">Datos de la organización</div>
        <x-panel-campo name="razon_social" label="Razón social" :value="data_get($donador,'moral.razon_social')" required full maxlength="150"/>
        <x-panel-campo name="rfc" label="RFC" :value="data_get($donador,'moral.rfc')" maxlength="13"/>
        <x-panel-campo name="representante_legal" label="Representante legal" :value="data_get($donador,'moral.representante_legal')" maxlength="200"/>
        <x-panel-campo name="giro_comercial" label="Giro comercial" :value="data_get($donador,'moral.giro_comercial')" maxlength="100"/>
      </div>
    </template>
    <template x-if="tipo === 'grupo'">
      <div class="form" style="grid-column:1/-1">
        <div class="panel-form-section">Datos del grupo</div>
        <x-panel-campo name="nombre_grupo" label="Nombre del grupo" :value="data_get($donador,'grupo.nombre_grupo')" required full maxlength="150"/>
        <x-panel-campo name="representante" label="Representante" :value="data_get($donador,'grupo.representante')" full maxlength="200"/>
      </div>
    </template>
    <div class="panel-form-section">Información de contacto</div>
    <x-panel-campo name="email" label="Correo electrónico" type="email" :value="$donador->email" maxlength="150" full/>
    <x-panel-campo name="telefono" label="Teléfono" :value="$donador->telefono" maxlength="15"/>
    <x-panel-campo name="puntos_acumulados" label="Puntos acumulados" type="number" :value="$donador->puntos_acumulados"/>
    <label class="panel-field"><span>Activo</span><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo',$donador->activo))></label>
  </div>
</x-panel-form-fullscreen>
@endsection

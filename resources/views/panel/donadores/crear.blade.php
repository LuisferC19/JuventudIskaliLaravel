@extends('layouts.panel')
@section('title','Nuevo donador | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen titulo="Nuevo donador" subtitulo="Lo que tiene * es obligatorio." accion="{{ route('donadores.store') }}" guardar="Registrar">
  <div class="form" x-data="{ tipo: '{{ old('tipo_persona','fisica') }}' }">
    <div class="panel-form-section">Tipo de donador</div>
    <label class="panel-field panel-field--full"><span>Tipo <em>*</em></span>
      <select name="tipo_persona" x-model="tipo" required>
        <option value="fisica">Persona física</option><option value="moral">Persona moral / empresa</option><option value="grupo">Grupo</option><option value="anonimo">Anónimo</option>
      </select>
    </label>
    <div class="panel-form-section" x-show="tipo === 'fisica'">Datos personales</div>
    <template x-if="tipo === 'fisica'">
      <div class="form" style="grid-column:1/-1">
        <x-panel-campo name="nombre" label="Nombre" required maxlength="100"/>
        <x-panel-campo name="apellido" label="Apellido" required maxlength="100"/>
        <x-panel-campo name="curp" label="CURP" maxlength="18" help="18 caracteres"/>
        <x-panel-campo name="fecha_nacimiento" label="Fecha de nacimiento" type="date"/>
      </div>
    </template>
    <div class="panel-form-section" x-show="tipo === 'moral'">Datos de la organización</div>
    <template x-if="tipo === 'moral'">
      <div class="form" style="grid-column:1/-1">
        <x-panel-campo name="razon_social" label="Razón social" required full maxlength="150"/>
        <x-panel-campo name="rfc" label="RFC" maxlength="13"/>
        <x-panel-campo name="representante_legal" label="Representante legal" maxlength="200"/>
        <x-panel-campo name="giro_comercial" label="Giro comercial" maxlength="100"/>
      </div>
    </template>
    <div class="panel-form-section" x-show="tipo === 'grupo'">Datos del grupo</div>
    <template x-if="tipo === 'grupo'">
      <div class="form" style="grid-column:1/-1">
        <x-panel-campo name="nombre_grupo" label="Nombre del grupo" required full maxlength="150"/>
        <x-panel-campo name="representante" label="Representante" full maxlength="200"/>
      </div>
    </template>
    <div class="panel-form-section">Información de contacto</div>
    <x-panel-campo name="email" label="Correo electrónico" type="email" maxlength="150" full :required="false"/>
    <x-panel-campo name="telefono" label="Teléfono" maxlength="15" help="10 dígitos"/>
    <x-panel-campo name="puntos_acumulados" label="Puntos acumulados" type="number" value="0"/>
    <label class="panel-field"><span>Activo</span><input type="hidden" name="activo" value="0"><input type="checkbox" name="activo" value="1" @checked(old('activo', true))></label>
  </div>
</x-panel-form-fullscreen>
@endsection

@extends('layouts.panel')
@section('title', 'Nuevo usuario | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="Nuevo usuario"
  subtitulo="Lo que tiene * es obligatorio."
  accion="{{ route('usuarios.store') }}"
  guardar="Registrar"
>
  <div class="form" x-data="{ rol: {{ old('id_rol') ? (int) old('id_rol') : 'null' }} }">
    <div class="panel-form-section">Datos personales</div>
    <x-panel-campo name="nombre" label="Nombre" value="" required minlength="2" maxlength="100" placeholder="Ej: Juan" autocomplete="given-name"/>
    <x-panel-campo name="apellido" label="Apellido" value="" required minlength="2" maxlength="100" placeholder="Ej: García López" autocomplete="family-name"/>
    <x-panel-campo name="email" label="Correo electrónico" type="email" value="" required full maxlength="150" placeholder="correo@iskali.mx" autocomplete="email"/>

    <div class="panel-form-section">Acceso</div>
    <x-panel-campo name="password" label="Contraseña" type="password" required minlength="8" autocomplete="new-password" placeholder="Mínimo 8 caracteres" help="Debe tener mayúscula y número."/>
    <x-panel-campo name="confirmar_password" label="Confirmar contraseña" type="password" required minlength="8" autocomplete="new-password" placeholder="Repite la contraseña"/>

    <label class="panel-field">
      <span>Rol <em>*</em></span>
      <select id="id_rol" name="id_rol" required x-model="rol" @change="$nextTick(() => document.querySelector('#campo-sede')?.toggleAttribute('hidden', !['coordinador'].includes([...document.querySelector('#id_rol').selectedOptions].map(o => o.dataset.slug)[0] || '')))">
        <option value="">Selecciona un rol</option>
        @foreach($roles as $rol)
          <option value="{{ $rol->id_rol }}" data-slug="{{ $rol->slug }}" @selected(old('id_rol') == $rol->id_rol)>{{ $rol->nombre }}</option>
        @endforeach
      </select>
      @error('id_rol')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Estado <em>*</em></span>
      <select id="estatus" name="estatus" required>
        @foreach(['PENDIENTE' => 'Pendiente', 'ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo', 'BLOQUEADO' => 'Bloqueado'] as $valor => $texto)
          <option value="{{ $valor }}" @selected(old('estatus', 'ACTIVO') === $valor)>{{ $texto }}</option>
        @endforeach
      </select>
    </label>
    <div class="panel-field panel-field--full" id="campo-sede" hidden>
      <label for="sede"><span>Sede <em>*</em></span></label>
      <select id="sede" name="sede">
        <option value="">Selecciona una sede</option>
        @foreach(['san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas'] as $valor => $texto)
          <option value="{{ $valor }}" @selected(old('sede') === $valor)>{{ $texto }}</option>
        @endforeach
      </select>
      @error('sede')<small class="panel-field__error">{{ $message }}</small>@enderror
    </div>
  </div>
</x-panel-form-fullscreen>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const rol = document.getElementById('id_rol');
  const sede = document.getElementById('sede');
  const campo = document.getElementById('campo-sede');
  const actualizar = () => {
    const coordinador = rol?.selectedOptions[0]?.dataset.slug === 'coordinador';
    campo.hidden = !coordinador;
    sede.required = coordinador;
    if (!coordinador) sede.value = '';
  };
  rol?.addEventListener('change', actualizar);
  actualizar();
});
</script>
@endsection

@extends('layouts.panel')
@section('title', 'Editar usuario | Juventud Iskali')
@section('content')
<x-panel-form-fullscreen
  titulo="Editar usuario"
  subtitulo="#{{ $usuario->id_usuario }} · Creado {{ $usuario->created_at?->format('d/m/Y') ?? '—' }}"
  accion="{{ route('usuarios.update', $usuario->id_usuario) }}"
  metodo="PUT"
  guardar="Guardar cambios"
>
  <div class="form">
    <div class="panel-form-section">Datos personales</div>
    <x-panel-campo name="nombre" label="Nombre" :value="$usuario->nombre" required minlength="2" maxlength="100" autocomplete="given-name"/>
    <x-panel-campo name="apellido" label="Apellido" :value="$usuario->apellido" required minlength="2" maxlength="100" autocomplete="family-name"/>
    <x-panel-campo name="email" label="Correo electrónico" type="email" :value="$usuario->email" required full maxlength="150" autocomplete="email"/>

    <div class="panel-form-section">Acceso</div>
    <x-panel-campo name="password" label="Nueva contraseña" type="password" minlength="8" autocomplete="new-password" placeholder="Dejar vacío para no cambiarla" help="Debe tener mayúscula y número."/>
    <x-panel-campo name="confirmar_password" label="Confirmar contraseña" type="password" minlength="8" autocomplete="new-password" placeholder="Repite la nueva contraseña"/>

    <label class="panel-field">
      <span>Rol <em>*</em></span>
      <select id="id_rol" name="id_rol" required>
        @foreach($roles as $rol)
          <option value="{{ $rol->id_rol }}" data-slug="{{ $rol->slug }}" @selected(old('id_rol', $usuario->id_rol) == $rol->id_rol)>{{ $rol->nombre }}</option>
        @endforeach
      </select>
      @error('id_rol')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <label class="panel-field">
      <span>Estado <em>*</em></span>
      <select id="estatus" name="estatus" required>
        @foreach(['PENDIENTE' => 'Pendiente', 'ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo', 'BLOQUEADO' => 'Bloqueado'] as $valor => $texto)
          <option value="{{ $valor }}" @selected(old('estatus', $usuario->estatus) === $valor)>{{ $texto }}</option>
        @endforeach
      </select>
      @error('estatus')<small class="panel-field__error">{{ $message }}</small>@enderror
    </label>
    <div class="panel-field panel-field--full" id="campo-sede" hidden>
      <label for="sede"><span>Sede <em>*</em></span></label>
      <select id="sede" name="sede">
        <option value="">Selecciona una sede</option>
        @foreach(['san_martin' => 'San Martín', 'tlaxcala' => 'Tlaxcala', 'ambas' => 'Ambas'] as $valor => $texto)
          <option value="{{ $valor }}" @selected(old('sede', $usuario->sede) === $valor)>{{ $texto }}</option>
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
  };
  rol?.addEventListener('change', actualizar);
  actualizar();
});
</script>
@endsection

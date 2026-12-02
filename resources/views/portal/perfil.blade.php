@extends('layouts.portal')
@section('title', 'Mi perfil | Mi portal')
@section('hero')
  <div class="portal-hero-inner"><p class="portal-eyebrow">Tu cuenta</p><h1>Mi perfil</h1><p>Consulta tus datos y mantén al día tu información de contacto.</p></div>
@endsection
@section('content')
  <section class="tarjeta">
    <h2>Datos del perfil</h2>
    <dl class="perfil-datos">
      <div><dt>Nombre</dt><dd>{{ auth()->user()->nombre }} {{ auth()->user()->apellido }}</dd></div>
      <div><dt>Correo</dt><dd>{{ auth()->user()->email }}</dd></div>
      <div><dt>Sede</dt><dd>{{ str_replace('_', ' ', ucfirst($voluntario->zona_asignada)) }}</dd></div>
      <div><dt>Fecha de ingreso</dt><dd>{{ $voluntario->fecha_ingreso ? \Illuminate\Support\Carbon::parse($voluntario->fecha_ingreso)->format('d/m/Y') : 'No registrada' }}</dd></div>
    </dl>
  </section>
  <section class="tarjeta">
    <h2>Contacto y disponibilidad</h2>
    <form method="POST" action="{{ route('portal.perfil.update') }}" class="portal-form">
      @csrf
      @method('PUT')
      <label>Teléfono
        <input class="portal-input" name="telefono_contacto" type="tel" maxlength="20" value="{{ old('telefono_contacto', $voluntario->telefono_contacto) }}">
      </label>
      <label>Disponibilidad
        <select class="portal-select" name="disponibilidad" required>
          @foreach (['tiempo_completo' => 'Tiempo completo', 'medio_tiempo' => 'Medio tiempo', 'fines_semana' => 'Fines de semana', 'bajo_demanda' => 'Bajo demanda'] as $valor => $etiqueta)
            <option value="{{ $valor }}" @selected(old('disponibilidad', $voluntario->disponibilidad) === $valor)>{{ $etiqueta }}</option>
          @endforeach
        </select>
      </label>
      <button class="boton boton-primario" type="submit">Guardar datos</button>
    </form>
  </section>
  <section class="tarjeta">
    <h2>Cambiar contraseña</h2>
    <form method="POST" action="{{ route('portal.perfil.password') }}" class="portal-form">
      @csrf
      <label>Contraseña actual
        <input class="portal-input" name="contrasena_actual" type="password" autocomplete="current-password" required>
      </label>
      <label>Nueva contraseña
        <input class="portal-input" name="contrasena" type="password" autocomplete="new-password" minlength="8" required>
      </label>
      <label>Confirma la nueva contraseña
        <input class="portal-input" name="contrasena_confirmation" type="password" autocomplete="new-password" minlength="8" required>
      </label>
      <button class="boton boton-secundario" type="submit">Actualizar contraseña</button>
    </form>
  </section>
@endsection

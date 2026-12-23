@extends('layouts.app')
@section('title', 'Registro | Juventud Iskali')
@section('body-class', 'auth-iski')
@section('content')
<main class="iski-auth">
  <span class="iski-auth__shape iski-auth__shape--one"></span>
  <span class="iski-auth__shape iski-auth__shape--two"></span>
  <span class="iski-auth__shape iski-auth__shape--three"></span>
  <button type="button" class="iski-theme" aria-label="Cambiar tema">◐</button>

  <div class="iski-auth__column">
    <div class="iski-mascot-wrap">
      <p class="iski-bubble">¡Vamos! Son pocos pasos.</p>
      <img class="iski-mascot" src="{{ asset('img/landing/mascota-iski-1.png') }}" alt="Iski, mascota de Juventud Iskali">
    </div>

    <section class="iski-card" aria-labelledby="register-title">
      <h1 id="register-title">Únete como voluntaria o voluntario</h1>
      <p class="iski-lead">Llena tu solicitud; la Directiva la revisa antes de activar tu cuenta.</p>

      @if (session('success'))
        <div class="iski-notice" role="status">{{ session('success') }}</div>
      @endif

      @if ($errors->any())
        <div class="iski-error" role="alert">
          <strong>No pudimos enviar tu solicitud</strong>
          <div>Revisa los campos marcados y vuelve a intentarlo.</div>
        </div>
      @endif

      <form method="POST" action="{{ route('registro.store') }}" id="registerForm" class="iski-form">
        @csrf
        <div class="iski-row">
          <div class="iski-field">
            <label for="nombre">Nombre(s)</label>
            <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" maxlength="100" autocomplete="given-name" required @error('nombre') aria-invalid="true" @enderror>
            @error('nombre')<span class="iski-field-error">{{ $message }}</span>@enderror
          </div>
          <div class="iski-field">
            <label for="apellido">Apellido(s)</label>
            <input type="text" id="apellido" name="apellido" value="{{ old('apellido') }}" maxlength="100" autocomplete="family-name" required @error('apellido') aria-invalid="true" @enderror>
            @error('apellido')<span class="iski-field-error">{{ $message }}</span>@enderror
          </div>
        </div>

        <div class="iski-field">
          <label for="email">Correo electrónico</label>
          <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150" autocomplete="email" required @error('email') aria-invalid="true" @enderror>
          @error('email')<span class="iski-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="iski-row">
          <div class="iski-field">
            <label for="fecha_nacimiento">Fecha de nacimiento</label>
            <input type="date" id="fecha_nacimiento" name="fecha_nacimiento" value="{{ old('fecha_nacimiento') }}" max="{{ now()->toDateString() }}" autocomplete="bday" required @error('fecha_nacimiento') aria-invalid="true" @enderror>
            @error('fecha_nacimiento')<span class="iski-field-error">{{ $message }}</span>@enderror
          </div>
          <div class="iski-field">
            <label for="telefono_contacto">Teléfono (opcional)</label>
            <input type="tel" id="telefono_contacto" name="telefono_contacto" value="{{ old('telefono_contacto') }}" maxlength="20" autocomplete="tel" inputmode="tel">
          </div>
        </div>

        <div class="iski-field">
          <label for="zona_asignada">¿En qué zona quieres participar?</label>
          <select id="zona_asignada" name="zona_asignada" required @error('zona_asignada') aria-invalid="true" @enderror>
            <option value="">Selecciona una zona...</option>
            <option value="san_martin" @selected(old('zona_asignada') === 'san_martin')>San Martín Texmelucan</option>
            <option value="tlaxcala" @selected(old('zona_asignada') === 'tlaxcala')>Tlaxcala</option>
          </select>
          @error('zona_asignada')<span class="iski-field-error">{{ $message }}</span>@enderror
        </div>

        <div class="iski-row">
          <div class="iski-field">
            <label for="password">Contraseña</label>
            <div class="iski-password">
              <input type="password" id="password" name="password" autocomplete="new-password" required @error('password') aria-invalid="true" @enderror>
              <button class="iski-password-toggle" type="button" aria-label="Mostrar contraseña">Mostrar</button>
            </div>
            @error('password')<span class="iski-field-error">{{ $message }}</span>@enderror
          </div>
          <div class="iski-field">
            <label for="password_confirm">Confirmar contraseña</label>
            <input type="password" id="password_confirm" name="password_confirm" autocomplete="new-password" required @error('password_confirm') aria-invalid="true" @enderror>
            @error('password_confirm')<span class="iski-field-error">{{ $message }}</span>@enderror
          </div>
        </div>
        <small class="iski-caps" role="status">La tecla Bloq Mayús está activada.</small>

        <button type="submit" class="iski-submit" data-label="Solicitar acceso">Solicitar acceso</button>
      </form>

      <p class="iski-pie">¿Ya tienes cuenta? <a href="{{ route('login') }}">Inicia sesión</a></p>
      <p class="iski-pie iski-back"><a href="{{ route('landing') }}">← Volver al inicio</a></p>
    </section>
  </div>
</main>
@endsection

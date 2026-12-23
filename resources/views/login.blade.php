@extends('layouts.app')
@section('title', 'Iniciar sesión | Juventud Iskali')
@section('body-class', 'auth-iski')
@section('content')
<main class="iski-auth">
  <span class="iski-auth__shape iski-auth__shape--one"></span>
  <span class="iski-auth__shape iski-auth__shape--two"></span>
  <span class="iski-auth__shape iski-auth__shape--three"></span>
  <button type="button" class="iski-theme" aria-label="Cambiar tema">◐</button>

  <div class="iski-auth__column iski-auth__column--login">
    <div class="iski-mascot-wrap">
      <p class="iski-bubble">¡Hola! Soy Iski.</p>
      <img class="iski-mascot" src="{{ asset('img/landing/mascota-iski-1.png') }}" alt="Iski, mascota de Juventud Iskali">
    </div>

    <section class="iski-card" aria-labelledby="login-title">
      <h1 id="login-title">Iniciar sesión</h1>
      <p class="iski-lead">Entra con el correo con el que te registraste.</p>

      @if (session('success'))
        <div class="iski-notice" role="status">{{ session('success') }}</div>
      @endif

      @if ($errors->any())
        @php
          $intentosRestantes = $errors->has('intentos_restantes') ? (int) $errors->first('intentos_restantes') : null;
          $intentosMaximos = $errors->has('intentos_maximos') ? (int) $errors->first('intentos_maximos') : 5;
        @endphp
        <div class="iski-error" role="alert" aria-live="assertive">
          <strong>{{ $errors->has('cuenta_bloqueada') ? 'Cuenta bloqueada' : ($errors->has('acceso_limitado') ? 'Acceso pausado por seguridad' : 'No pudimos iniciar sesión') }}</strong>
          <div>{{ $errors->first('email') ?: $errors->first() }}</div>
          @if (! is_null($intentosRestantes))
            <div>{{ $intentosRestantes > 0 ? $intentosRestantes.' de '.$intentosMaximos.' intentos disponibles' : 'Intentos agotados' }}</div>
          @endif
        </div>
        @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') || $errors->has('intentos_restantes'))
          @php
            $telefono = preg_replace('/\D/', '', (string) ($contactoWhatsapp ?? config('iskali.contacto.whatsapp')));
            $whatsapp = str_starts_with($telefono, '52') ? $telefono : '52'.$telefono;
            $correo = trim((string) ($contactoCorreo ?? config('iskali.contacto.correo')));
          @endphp
          <div class="iski-support" role="note">
            <strong>¿Necesitas ayuda para ingresar? Contacta a Coordinación</strong>
            <div class="iski-support-actions">
              <a href="mailto:{{ $correo }}?subject={{ rawurlencode('Solicitud de acceso - Juventud Iskali') }}">Correo: {{ $correo }}</a>
              <a href="https://wa.me/{{ $whatsapp }}?text={{ rawurlencode('Hola, tengo problemas para ingresar a mi cuenta en el sistema de Juventud Iskali.') }}" target="_blank" rel="noopener noreferrer">WhatsApp: {{ $telefono }}</a>
            </div>
          </div>
        @endif
      @endif

      <form method="POST" action="{{ route('login.authenticate') }}" id="loginForm" class="iski-form">
        @csrf
        <div class="iski-field">
          <label for="email">Correo electrónico</label>
          <input id="email" name="email" type="email" autocomplete="username" autocapitalize="off" spellcheck="false" maxlength="150" value="{{ old('email') }}" required>
        </div>
        <div class="iski-field">
          <label for="password">Contraseña</label>
          <div class="iski-password">
            <input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" required>
            <button class="iski-password-toggle" type="button" aria-label="Mostrar contraseña">Mostrar</button>
          </div>
          <small class="iski-caps" role="status">La tecla Bloq Mayús está activada.</small>
        </div>
        <a class="iski-forgot" href="{{ route('recuperar_password') }}">¿Olvidaste tu contraseña?</a>
        <button type="submit" class="iski-submit" data-label="Iniciar sesión">Iniciar sesión</button>
      </form>

      <p class="iski-pie">¿Primera vez? <a href="{{ route('registro') }}">Únete al colectivo</a></p>
      <p class="iski-pie iski-back"><a href="{{ route('landing') }}">← Volver al inicio</a></p>
    </section>
  </div>
</main>
@endsection

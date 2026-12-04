@extends('layouts.app')
@section('title', 'Iniciar sesión | Juventud Iskali')
@section('content')
<div class="login-container">
  <div class="login-header">
    <div class="login-brand">Juventud Iskali<span>.</span></div>
    <h1 class="login-title">Iniciar Sesión</h1>
  </div>

  @if (session('success'))
    <div class="success-message" role="status">
      <span class="success-icon" aria-hidden="true">✓</span>
      <div class="notice-text">{{ session('success') }}</div>
    </div>
  @endif

  <!-- ══ KOALA ISKI ══════════════════════════════════════════════════════════ -->
  <div style="text-align:center; position:relative; margin-bottom:-20px; z-index:10;">

    <div id="iskiBurbuja" style="
      display:none;
      position:absolute;
      bottom:158px;
      left:50%;
      transform:translateX(-50%);
      background:#ffffff;
      border:2px solid #1D9E75;
      border-radius:12px;
      padding:10px 16px;
      font-size:13px;
      color:#085041;
      max-width:230px;
      min-width:140px;
      text-align:center;
      box-shadow:0 4px 16px rgba(0,0,0,0.12);
      z-index:20;
      font-family:'DM Sans', sans-serif;
      line-height:1.5;
    ">
      <span id="iskiTexto">...</span>
      <div style="
        position:absolute;
        bottom:-10px;
        left:50%;
        transform:translateX(-50%);
        width:0; height:0;
        border-left:8px solid transparent;
        border-right:8px solid transparent;
        border-top:10px solid #1D9E75;
      "></div>
    </div>

    <img
      id="iski"
      src="{{ asset('img/Mascota_Iski_1.jpeg') }}"
      alt="Iski, mascota de Fundación Iskali"
      title="¡Haz clic para hablar con Iski!"
      style="
        width:150px;
        cursor:pointer;
        transition:transform 0.3s ease;
        filter:drop-shadow(0 4px 8px rgba(0,0,0,0.15));
      "
      onclick="iskiHabla()"
    >
  </div>
  <!-- ══ FIN KOALA ══ -->

  <form method="POST" action="{{ route('login.authenticate') }}" id="loginForm" class="{{ $errors->has('intentos_restantes') ? 'has-login-error' : '' }}">

    @csrf

    @if ($errors->any())
      <div class="error-message {{ $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') ? 'error-message-blocked' : 'error-message-warning' }}" role="alert" aria-live="assertive">
        <span class="error-icon" aria-hidden="true">{{ $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') ? '×' : '!' }}</span>
        <div class="error-text">
          <strong>{{ $errors->has('cuenta_bloqueada') ? 'Cuenta bloqueada' : ($errors->has('acceso_limitado') ? 'Acceso pausado por seguridad' : 'No pudimos iniciar sesión') }}</strong>
          <span>{{ $errors->first('email') ?: $errors->first() }}</span>

          @if ($errors->has('intentos_restantes'))
            @php
              $intentosRestantes = (int) $errors->first('intentos_restantes');
              $intentosMaximos = (int) ($errors->first('intentos_maximos') ?: 5);
            @endphp
            @if ($intentosRestantes > 0)
              <div class="attempt-counter" aria-label="Te quedan {{ $intentosRestantes }} de {{ $intentosMaximos }} intentos">
              <span class="attempt-count">{{ (int) $errors->first('intentos_restantes') }}</span>
                <span>de {{ $intentosMaximos }} intentos disponibles</span>
              </div>
              <div class="attempt-track" role="img" aria-label="{{ $intentosMaximos - $intentosRestantes }} intentos usados de {{ $intentosMaximos }}">
                @for ($intento = 1; $intento <= $intentosMaximos; $intento++)
                  <span class="{{ $intento <= ($intentosMaximos - $intentosRestantes) ? 'attempt-used' : '' }}"></span>
                @endfor
              </div>
            @else
              <div class="attempt-counter attempt-counter-blocked">
                <span>Intentos agotados</span>
              </div>
            @endif
          @endif
        </div>
      </div>

      @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') || $errors->has('intentos_restantes'))
        @php
          $telefono = preg_replace('/\D/', '', (string) ($contactoWhatsapp ?? '2481602590'));
          $whatsapp = str_starts_with($telefono, '52') ? $telefono : '52'.$telefono;
          $correo = trim((string) ($contactoCorreo ?? 'Fernandocort7@gmail.com'));
          $asunto = rawurlencode('Solicitud de desbloqueo de cuenta - Juventud Iskali');
          $mensajeWhatsapp = rawurlencode('Hola, tengo problemas para ingresar a mi cuenta en el sistema de Juventud Iskali.');
        @endphp
        <div class="login-support {{ $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') ? 'login-support-blocked' : '' }}" role="note">
          <div class="support-heading">
            <span class="support-avatar" aria-hidden="true">
              @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado'))
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <rect x="5" y="10" width="14" height="10" rx="3"></rect>
                  <path d="M8 10V7a4 4 0 0 1 8 0v3"></path>
                  <path d="M12 14v2"></path>
                </svg>
              @else
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8">
                  <circle cx="12" cy="12" r="9"></circle>
                  <path d="M9.8 9a2.3 2.3 0 0 1 4.5.7c0 1.8-2.3 2-2.3 3.3"></path>
                  <path d="M12 16.5v.1"></path>
                </svg>
              @endif
            </span>
            <div>
              <strong>{{ $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') ? '¿Necesitas ayuda para ingresar? Contacta a Coordinación' : '¿Necesitas ayuda para ingresar?' }}</strong>
              <span>{{ $errors->has('cuenta_bloqueada') ? 'Un administrador puede revisar tu cuenta y ayudarte a recuperar el acceso.' : ($errors->has('acceso_limitado') ? 'Espera un momento o comunícate con Coordinación para recibir apoyo.' : 'Estamos para ayudarte si tienes dificultades para ingresar.') }}</span>
            </div>
          </div>
          @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado'))
            <div class="support-status">
              <span></span>
              {{ $errors->has('cuenta_bloqueada') ? 'Cuenta bloqueada: solicita el desbloqueo' : 'Acceso pausado temporalmente' }}
            </div>
          @endif
          <div class="login-support-actions">
            <a href="mailto:{{ $correo }}?subject={{ $asunto }}" class="support-link">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <rect x="3" y="5" width="18" height="14" rx="3"></rect>
                <path d="M4 7l8 6 8-6"></path>
              </svg>
              <span class="support-link-copy">
                <small>Correo</small>
                <strong>{{ $correo }}</strong>
              </span>
            </a>
            <a href="https://wa.me/{{ $whatsapp }}?text={{ $mensajeWhatsapp }}" target="_blank" rel="noopener noreferrer" class="support-link support-link-whatsapp">
              <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                <path d="M20 11.5A8 8 0 0 1 8.2 18.8L4 20l1.3-4A8 8 0 1 1 20 11.5z"></path>
                <path d="M9 8.5c.3-.5.6-.5 1-.1l.7 1.1c.2.3.1.6-.1.8l-.5.5c.7 1.4 1.7 2.4 3.1 3.1l.5-.5c.2-.2.5-.3.8-.1l1.1.7c.4.3.4.6.1 1-.4.7-1 1.1-1.8.9-3-.6-5.5-3.1-6.1-6.1-.1-.6.3-1.1.9-1.5z"></path>
              </svg>
              <span class="support-link-copy">
                <small>WhatsApp</small>
                <strong>2481602590</strong>
              </span>
            </a>
          </div>
        </div>
      @endif
    @endif

    <div class="form-group">
      <label class="form-label" for="email">Correo Electrónico</label>
      <input
        type="email"
        id="email"
        name="email"
        class="form-input"
        placeholder="admin@iskali.com"
        value="{{ old('email') }}"
        required
      >
    </div>

    <div class="form-group">
      <label class="form-label" for="password">Contraseña</label>
      <input
        type="password"
        id="password"
        name="password"
        class="form-input"
        placeholder="••••••••"
        required
      >
      <!-- Link recuperar contraseña -->
      <div class="forgot-link-wrap">
        <a href="{{ route('recuperar_password') }}" class="forgot-link">
          ¿Olvidaste tu contraseña?
        </a>
      </div>
    </div>

    <button type="submit" class="btn-login">
      Iniciar Sesión
    </button>

    <!-- Separador -->
    <div class="login-divider">
      <span>¿Eres nuevo?</span>
    </div>

    <!-- Botón Crear cuenta -->
    <a href="{{ route('registro') }}" class="btn-create-account">
      Crear nueva cuenta
    </a>

  </form>

  <div class="login-footer">
    <a href="{{ route('landing') }}">← Volver al inicio</a>
  </div>
</div>

<!-- ══ LÓGICA DE ISKI ═════════════════════════════════════════════════════ -->
<script>
let burbujaTimer;

function mostrarBurbuja(texto) {
  clearTimeout(burbujaTimer);
  document.getElementById('iskiTexto').textContent = texto;
  document.getElementById('iskiBurbuja').style.display = 'block';
  burbujaTimer = setTimeout(function () {
    document.getElementById('iskiBurbuja').style.display = 'none';
  }, 4500);
}

function iskiHabla() {
  const img = document.getElementById('iski');
  img.style.transform = 'scale(1.1) rotate(-6deg)';
  setTimeout(function () { img.style.transform = 'scale(1)'; }, 350);
  mostrarBurbuja('¡Hola! Soy Iski 👋');
}

document.addEventListener('DOMContentLoaded', function () {

  setTimeout(function () {
    iskiHabla();
  }, 1000);

  document.getElementById('email')?.addEventListener('focus', function () {
    iskiHabla();
  });

  document.getElementById('password')?.addEventListener('focus', function () {
    mostrarBurbuja('¡No miro la contraseña!');
  });

  @if ($errors->has('intentos_restantes'))
    document.getElementById('password')?.focus({ preventScroll: true });
  @endif

  document.getElementById('loginForm')?.addEventListener('submit', function () {
    iskiHabla();
  });

});
</script>
<!-- ══ FIN LÓGICA ISKI ══ -->
@endsection

@extends('layouts.app')
@section('title', 'Iniciar sesión | Juventud Iskali')
@section('body-class', 'auth-login')
@section('content')
@php
  $estadoLogin = session('success')
      ? 'ok'
      : ($errors->has('cuenta_bloqueada') ? 'bloqueada' : ($errors->has('acceso_limitado') ? 'pausada' : ($errors->any() ? 'error' : null)));
  $intentosRestantes = $errors->has('intentos_restantes') ? (int) $errors->first('intentos_restantes') : null;
  $intentosMaximos = $errors->has('intentos_maximos') ? (int) $errors->first('intentos_maximos') : 5;
  $usados = $intentosRestantes === null ? 0 : max(0, $intentosMaximos - $intentosRestantes);
  $configLogin = [
      'estado' => $estadoLogin,
      'max' => $intentosMaximos,
      'usados' => $usados,
      'email' => old('email', ''),
      'errores' => ['email' => $errors->first('email')],
  ];
  $contactoCorreo = trim((string) $contactoCorreo);
  $contactoWhatsapp = trim((string) $contactoWhatsapp);
  $contactoWhatsappUrl = whatsapp_landing_url($contactoWhatsapp);
@endphp
<main class="b" x-data="loginForm(@js($configLogin))" @input="intento = false" :data-intento="intento">
  <span class="forma g1"></span>
  <span class="forma g2"></span>
  <span class="forma g3"></span>

  <button type="button" class="tema" @click="$store.tema.alternar()" :aria-label="$store.tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'">
    <svg x-show="$store.tema.valor !== 'dark'" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    <svg x-show="$store.tema.valor === 'dark'" x-cloak viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
  </button>

  <div class="b__col b__col--login">
    <div class="b__asoma">
      <p class="burbuja" x-text="iskiTexto" aria-live="polite"></p>
      <div class="b__iski">
        <x-iski :estado="'iskiEstado'" />
      </div>
    </div>

    <section class="b__tarjeta" aria-labelledby="titulo">
      <h1 id="titulo">Iniciar sesión</h1>
      <p class="lead">Entra con el correo con el que te registraste.</p>

      @if ($errors->any())
        @php
          $tituloError = $errors->has('cuenta_bloqueada')
              ? 'Cuenta bloqueada'
              : ($errors->has('acceso_limitado') ? 'Acceso pausado por seguridad' : 'No pudimos iniciar sesión');
          $textoError = $errors->first('email') ?: 'Revisa tus datos e inténtalo otra vez.';
        @endphp
        <div class="aviso {{ $errors->has('cuenta_bloqueada') ? 'aviso--bloqueada' : ($errors->has('acceso_limitado') ? 'aviso--pausada' : 'aviso--error') }}" role="alert">
          <span class="aviso__ico">!</span>
          <div>
            <strong>{{ $tituloError }}</strong>
            <span>{{ $textoError }}</span>
            @if (! is_null($intentosRestantes))
              <span>{{ $intentosRestantes > 0 ? 'Te quedan '.$intentosRestantes.' de '.$intentosMaximos.' intentos' : 'Intentos agotados' }}</span>
            @endif
          </div>
        </div>
      @endif

      <template x-if="aviso">
        <div class="aviso" :class="'aviso--' + aviso.tipo" :role="aviso.tipo === 'ok' ? 'status' : 'alert'">
          <span class="aviso__ico" x-text="aviso.icono" aria-hidden="true"></span>
          <div><strong x-text="aviso.titulo"></strong><span x-text="aviso.texto"></span></div>
        </div>
      </template>

      @if (session('success'))
        <noscript><div class="aviso aviso--ok" role="status"><span class="aviso__ico">✓</span><div><strong>Listo, bienvenido</strong><span>{{ session('success') }}</span></div></div></noscript>
      @endif

      @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') || $errors->has('intentos_restantes'))
        <div class="puntos" aria-label="Intentos usados">
          <template x-for="n in max" :key="n"><i :class="{ usado: n <= usados }"></i></template>
        </div>
      @endif

      @if ($errors->any() && ($contactoCorreo !== '' || $contactoWhatsappUrl))
        <div class="soporte" role="note">
          <p>¿Necesitas ayuda para ingresar? Contacta a Coordinación</p>
          <div class="soporte__acc">
            @if ($contactoCorreo !== '')
              <a href="mailto:{{ $contactoCorreo }}">Correo: {{ $contactoCorreo }}</a>
            @endif
            @if ($contactoWhatsappUrl)
              <a href="{{ $contactoWhatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp: {{ $contactoWhatsapp }}</a>
            @endif
          </div>
        </div>
      @endif

      <form x-ref="form" method="POST" action="{{ route('login.authenticate') }}" @submit.prevent="enviar()" novalidate>
        @csrf
        <div class="campo" :class="{ 'campo--error': touched.email && errEmail }">
          <label for="email">Correo electrónico</label>
          <input id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false"
                 maxlength="150" placeholder="nombre@correo.com" x-model="email" @focus="foco = 'email'" @blur="blur('email')"
                 :aria-invalid="touched.email && !!errEmail" aria-describedby="email-msg" required>
          <p class="campo__msg" id="email-msg" x-show="touched.email && errEmail" x-text="errEmail" x-cloak></p>
        </div>

        <div class="campo" :class="{ 'campo--error': touched.password && errPassword }">
          <label for="password">Contraseña</label>
          <div class="campo__input">
            <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" maxlength="255" x-model="password"
                   @focus="foco = 'password'" @blur="blur('password')" @keydown="teclas($event)" @keyup="teclas($event)"
                   :aria-invalid="touched.password && !!errPassword" aria-describedby="password-msg" required>
            <button type="button" class="ojo" @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
              <svg x-show="!show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg x-show="show" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
          </div>
          <p class="campo__msg campo__msg--aviso" x-show="caps && foco === 'password'" x-cloak>Tienes activadas las mayúsculas.</p>
          <p class="campo__msg" id="password-msg" x-show="touched.password && errPassword" x-text="errPassword" x-cloak></p>
        </div>

        <p class="pie"><a class="enlace" href="{{ route('recuperar_password') }}">¿Olvidaste tu contraseña?</a></p>
        <button class="btn btn--primario" type="submit" :disabled="loading || bloqueado" :aria-busy="loading">
          <span x-show="!loading" class="cargando">Iniciar sesión</span>
          <span x-show="loading" x-cloak class="cargando"><i class="spinner"></i> Ingresando…</span>
        </button>
      </form>

      <p class="pie">¿Primera vez? <a class="enlace" href="{{ route('registro') }}">Únete al colectivo</a></p>
      <p class="pie"><a class="enlace" href="{{ route('landing') }}">← Volver al inicio</a></p>
    </section>
  </div>
</main>
@endsection

@extends('layouts.app')
@section('title', 'Recuperar contraseña | Juventud Iskali')
@section('body-class', 'auth-recovery')
@section('content')
@php
  $configRecuperacion = [
      'demo' => false,
      'paso' => session()->has('success') ? 'enviado' : 'solicitar',
      'aviso' => $errors->has('token') ? 'token' : ($errors->has('limite') ? 'limite' : null),
      'email' => old('email', session('email_enviado', '')),
      'errores' => ['email' => $errors->first('email')],
  ];
  $contactoCorreo = trim((string) cms_ajuste('contacto_correo', ''));
  $contactoWhatsapp = trim((string) cms_ajuste('contacto_whatsapp', ''));
  $contactoWhatsappUrl = whatsapp_landing_url($contactoWhatsapp);
@endphp
<main class="b" x-data="recuperarForm(@js($configRecuperacion))" @input="intento = false" :data-intento="intento">
  <span class="iski-auth__shape iski-auth__shape--one"></span>
  <span class="iski-auth__shape iski-auth__shape--two"></span>
  <span class="iski-auth__shape iski-auth__shape--three"></span>

  <button type="button" class="iski-theme" @click="$store.tema.alternar()" :aria-label="$store.tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'">
    <svg x-show="$store.tema.valor !== 'dark'" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    <svg x-show="$store.tema.valor === 'dark'" x-cloak viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
  </button>

  <div class="b__col">
    <div class="b__asoma">
      <p class="iski-bubble" x-text="iskiTexto" aria-hidden="true"></p>
      <div class="b__iski">
        <x-iski :estado="'iskiEstado'" />
      </div>
      <svg class="vuela" x-show="paso === 'enviado'" x-cloak viewBox="0 0 48 34" aria-hidden="true"><rect x="2" y="3" width="44" height="28" rx="5" fill="#fff" stroke="#057A6F" stroke-width="2.5"/><path d="m4 7 20 15L44 7" stroke="#057A6F" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/><circle cx="40" cy="6" r="6" fill="#C2185B"/></svg>
    </div>

    <section class="b__tarjeta iski-card" aria-labelledby="titulo">
      <ol class="pasos" aria-label="Progreso de la recuperación">
        <template x-for="(p, i) in pasos" :key="i">
          <li :class="{ hecho: indice > i, actual: indice === i }" :aria-current="indice === i ? 'step' : null">
            <span class="pasos__n">
              <template x-if="indice > i"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></template>
              <template x-if="indice <= i"><span x-text="i + 1"></span></template>
            </span>
            <span x-text="p"></span>
          </li>
        </template>
      </ol>

      <template x-if="paso === 'solicitar'">
        <div class="panel">
          <div class="insignia insignia--llave" aria-hidden="true">
            <svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="4.2"/><path d="m11 12 9.5-9.5M17 6l3 3M14.5 8.5l2.5 2.5"/></svg>
          </div>
          <h1 id="titulo" class="t">¿Olvidaste tu contraseña?</h1>
          <p class="iski-lead">Escribe tu correo y te enviamos un enlace para crear una nueva. No pasa nada, a todos nos pasa.</p>

          <template x-if="aviso === 'token'">
            <div class="aviso aviso--error iski-error" role="alert">
              <span class="aviso__ico" aria-hidden="true">!</span>
              <div><strong>No pudimos continuar</strong><span>El enlace de recuperación no es válido o ya expiró. Pide uno nuevo aquí abajo.</span></div>
            </div>
          </template>
          <template x-if="aviso === 'limite'">
            <div class="aviso aviso--pausada iski-error" role="alert">
              <span class="aviso__ico" aria-hidden="true">!</span>
              <div><strong>Demasiadas solicitudes</strong><span>Espera un minuto antes de pedir otro enlace.</span></div>
            </div>
          </template>

          <form x-ref="formSolicitar" method="POST" action="{{ route('recuperar_password.store') }}" @submit.prevent="intento = true; solicitar()" novalidate>
            @csrf
            <div class="campo iski-field" :class="{ 'campo--error': errores.email || (touched.email && errEmail) }">
              <label for="email">Correo electrónico registrado</label>
              <div class="campo__input campo__input--ico" :class="{ 'con-ok': touched.email && !errEmail }">
                <svg class="campo__ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                <input id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false"
                       maxlength="150" placeholder="nombre@correo.com" x-model="email" autofocus
                       @focus="foco = 'email'" @blur="blur('email')" @input="editar('email')"
                       :aria-invalid="!!errores.email || (touched.email && !!errEmail)" aria-describedby="email-msg" required>
                <span class="campo__ok" x-show="touched.email && !errEmail" x-cloak aria-hidden="true"><svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></span>
              </div>
              <p class="campo__msg iski-field-error" id="email-msg" x-show="errores.email || (touched.email && errEmail)" x-text="errores.email || errEmail" x-cloak></p>
            </div>
            <button class="btn btn--primario iski-submit" type="submit" :disabled="loading" :aria-busy="loading">
              <span x-show="!loading" class="cargando">Enviarme el enlace <svg class="fl" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
              <span x-show="loading" x-cloak class="cargando"><i class="spinner"></i> Enviando…</span>
            </button>
          </form>
          <p class="pie pie--dos iski-pie"><a class="enlace" href="{{ route('login') }}">← Volver a iniciar sesión</a><a class="enlace" href="{{ route('landing') }}">Volver al inicio</a></p>
        </div>
      </template>

      <template x-if="paso === 'enviado'">
        <div class="panel">
          <div class="insignia" aria-hidden="true">
            <svg class="sobre" viewBox="0 0 48 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
              <g class="carta"><rect x="11" y="9" width="26" height="20" rx="2" fill="var(--iski-card)"/><path d="M16 15h16M16 20h10" stroke-width="2"/></g>
              <path d="M5 17v17a3 3 0 0 0 3 3h32a3 3 0 0 0 3-3V17L24 29z" fill="var(--iski-card)"/>
              <path class="tapa" d="M5 17 24 5l19 12-19 12z" fill="var(--iski-card)"/>
            </svg>
          </div>
          <h1 id="titulo" class="t">Revisa tu correo</h1>
          <p class="iski-lead">Si el correo está asociado a una cuenta activa, te enviamos un enlace para restablecer tu contraseña.</p>
          <p class="chip-correo" x-show="correoOculto"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span x-text="correoOculto"></span></p>
          <div class="vigencia" role="status">
            <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/></svg>
            <span>El enlace es válido por <b>60 minutos</b> y solo se puede usar una vez.</span>
          </div>
          <ul class="consejos">
            <li>Mira también en <b>spam</b> o correo no deseado.</li>
            <li>Si pides otro enlace, el anterior deja de funcionar.</li>
          </ul>
          <div class="reenvio">
            <div class="anillo" aria-hidden="true">
              <svg viewBox="0 0 36 36"><circle class="pista" cx="18" cy="18" r="15.9"/><circle class="prog" cx="18" cy="18" r="15.9" pathLength="100" :style="'stroke-dashoffset:' + (100 - anillo)"/></svg>
              <b x-text="resta > 0 ? mmss : '✓'"></b>
            </div>
            <button type="button" class="btn btn--sec iski-submit" :disabled="resta > 0 || loading" @click="solicitar(true)">
              <span x-show="!loading" x-text="resta > 0 ? 'Reenviar en ' + resta + ' s' : 'Reenviar enlace'"></span>
              <span x-show="loading" x-cloak class="cargando"><i class="spinner"></i> Enviando…</span>
            </button>
          </div>
          <p class="sr" role="status" x-text="resta === 0 ? 'Ya puedes reenviar el enlace.' : ''"></p>
          <form x-ref="formReenviar" method="POST" action="{{ route('recuperar_password.store') }}" hidden>
            @csrf
            <input type="hidden" name="email" :value="email">
          </form>
          <p class="pie iski-pie"><button type="button" class="btn--ghost enlace" @click="otroCorreo()">Usar otro correo</button></p>
          @if ($contactoCorreo !== '' || $contactoWhatsappUrl)
            <div class="soporte iski-support">
              <p>¿Sigue sin llegar? Escríbele a Coordinación.</p>
              <div class="soporte__acc iski-support-actions">
                @if ($contactoCorreo !== '')
                  <a href="mailto:{{ $contactoCorreo }}"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>Correo: {{ $contactoCorreo }}</a>
                @endif
                @if ($contactoWhatsappUrl)
                  <a href="{{ $contactoWhatsappUrl }}" target="_blank" rel="noopener noreferrer"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12a9 9 0 0 1-13.4 7.8L3 21l1.3-4.4A9 9 0 1 1 21 12z"/></svg>WhatsApp: {{ $contactoWhatsapp }}</a>
                @endif
              </div>
            </div>
          @endif
          <p class="pie iski-pie"><a class="enlace" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
        </div>
      </template>
    </section>
  </div>
</main>
@endsection

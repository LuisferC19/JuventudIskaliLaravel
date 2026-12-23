@extends('layouts.app')
@section('title', 'Restablecer contraseña | Juventud Iskali')
@section('body-class', 'auth-recovery')
@section('content')
@php
  $configRecuperacion = [
      'demo' => false,
      'paso' => 'nueva',
      'aviso' => null,
      'email' => '',
      'errores' => [
          'password' => $errors->first('password'),
          'confirm' => $errors->first('password_confirm'),
      ],
  ];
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

      <div class="panel">
        <div class="insignia insignia--candado" aria-hidden="true">
          <svg viewBox="0 0 24 24"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path class="arco" d="M8 11V7.5a4 4 0 0 1 8 0V11"/><circle cx="12" cy="16" r="1.2" fill="currentColor"/></svg>
        </div>
        <h1 id="titulo" class="t">Crea tu nueva contraseña</h1>
        <p class="iski-lead">Elige una que no uses en otros sitios. Al guardarla, el enlace deja de funcionar.</p>

        <form x-ref="formNueva" method="POST" action="{{ route('recuperar_password.update', $token) }}" @submit.prevent="intento = true; guardar()" novalidate>
          @csrf
          <div class="campo iski-field" :class="{ 'campo--error': errores.password || (touched.password && errPassword) }">
            <label for="password">Nueva contraseña</label>
            <div class="campo__input campo__input--ico">
              <svg class="campo__ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg>
              <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password" placeholder="Mínimo 8 caracteres" x-model="password"
                     @focus="foco = 'password'" @blur="blur('password')" @input="editar('password')" @keydown="teclas($event)" @keyup="teclas($event)"
                     :aria-invalid="!!errores.password || (touched.password && !!errPassword)" aria-describedby="reglas password-msg" required>
              <button type="button" class="ojo iski-password-toggle" @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                <svg x-show="!show" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="show" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
              </button>
            </div>
            <p class="campo__msg campo__msg--aviso" x-show="caps && foco" x-cloak>Tienes activadas las mayúsculas.</p>
            <p class="campo__msg iski-field-error" id="password-msg" x-show="errores.password || (touched.password && errPassword)" x-text="errores.password || errPassword" x-cloak></p>
            <div class="fuerza" :data-n="fuerza" x-show="password" x-cloak>
              <div class="fuerza__barras" aria-hidden="true"><template x-for="n in 4" :key="n"><i :class="{ on: n === fuerza }"></i></template></div>
              <p class="fuerza__txt"><span>Seguridad</span><span x-text="fuerzaTxt" aria-live="polite"></span></p>
            </div>
            <ul class="reglas" id="reglas" aria-label="Requisitos de la contraseña">
              <template x-for="r in reglas" :key="r.id">
                <li :class="{ ok: r.ok }"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></i><span x-text="r.txt"></span><span class="sr" x-text="r.ok ? '(cumplido)' : '(pendiente)'"></span></li>
              </template>
            </ul>
          </div>

          <div class="campo iski-field" :class="{ 'campo--error': errores.confirm || (touched.confirm && errConfirm) }" style="margin-top:1.2rem">
            <label for="password_confirm">Confirma la contraseña</label>
            <div class="campo__input campo__input--ico">
              <svg class="campo__ico" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg>
              <input id="password_confirm" name="password_confirm" :type="showC ? 'text' : 'password'" autocomplete="new-password" placeholder="Repítela" x-model="confirm"
                     @focus="foco = 'confirm'" @blur="blur('confirm')" @input="editar('confirm')" @keydown="teclas($event)" @keyup="teclas($event)"
                     :aria-invalid="!!errores.confirm || (touched.confirm && !!errConfirm)" aria-describedby="confirm-msg" required>
              <button type="button" class="ojo iski-password-toggle" @click="showC = !showC" :aria-pressed="showC" :aria-label="showC ? 'Ocultar confirmación' : 'Mostrar confirmación'">
                <svg x-show="!showC" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                <svg x-show="showC" x-cloak viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
              </button>
            </div>
            <p class="coincide" x-show="coincide" x-cloak role="status"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Las dos coinciden</p>
            <p class="campo__msg iski-field-error" id="confirm-msg" x-show="errores.confirm || (touched.confirm && errConfirm)" x-text="errores.confirm || errConfirm" x-cloak></p>
          </div>
          <button class="btn btn--primario iski-submit" type="submit" :disabled="loading" :aria-busy="loading">
            <span x-show="!loading" class="cargando">Guardar contraseña <svg class="fl" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
            <span x-show="loading" x-cloak class="cargando"><i class="spinner"></i> Guardando…</span>
          </button>
        </form>
        <p class="pie iski-pie"><a class="enlace" href="{{ route('login') }}">Cancelar y volver a iniciar sesión</a></p>
      </div>
    </section>
  </div>
</main>
@endsection

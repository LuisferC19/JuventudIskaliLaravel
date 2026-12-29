@extends('layouts.publico-login')
@section('title', 'Iniciar sesión | Juventud Iskali')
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
<main class="relative grid min-h-screen items-start justify-items-center overflow-hidden bg-iskali-lavender px-4 pt-[4.5rem] pb-[9rem] transition-colors duration-300"
      x-data="loginForm(@js($configLogin))" @input="intento = false" :data-intento="intento">
  <span class="pointer-events-none absolute -left-32 -top-32 size-96 rounded-full bg-iskali-teal/22"></span>
  <span class="pointer-events-none absolute -right-16 bottom-[10%] size-56 rounded-full bg-iskali-yellow/50"></span>
  <span class="pointer-events-none absolute right-[18%] top-[12%] size-24 rounded-full bg-iskali-magenta-soft/35"></span>

  <button type="button" class="fixed right-4 top-4 z-40 grid size-[2.9rem] place-items-center rounded-full border-2 border-iskali-border bg-iskali-card text-iskali-text shadow-iskali transition-transform duration-[250ms] hover:rotate-[18deg] hover:scale-[1.05]"
          @click="$store.tema.alternar()"
          :aria-label="$store.tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'">
    <svg x-show="$store.tema.valor !== 'dark'" class="size-[1.4rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    <svg x-show="$store.tema.valor === 'dark'" x-cloak class="size-[1.4rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>
  </button>

  <div class="relative z-[1] mt-0 w-full max-w-[27rem]">
    <div class="relative h-[10.6rem]">
      <p class="absolute right-[calc(50%+8.3rem)] top-[.6rem] w-[min(12.5rem,34vw)] rounded-[16px] bg-iskali-card px-[.9rem] py-[.6rem] text-right text-[.95rem] font-extrabold leading-[1.3] text-iskali-text shadow-iskali after:absolute after:-right-[.35rem] after:top-[1.2rem] after:size-[.9rem] after:rotate-45 after:bg-iskali-card after:content-[''] max-[520px]:hidden"
         x-text="iskiTexto" aria-live="polite"></p>
      <div class="absolute left-1/2 top-0 -ml-[8rem] h-[10.6rem] w-64 [clip-path:inset(-300px_-300px_0_-300px)]">
        <div class="b__iski">
          <x-iski :estado="'iskiEstado'" />
        </div>
      </div>
    </div>

    <section class="relative rounded-iskali-lg border-2 border-iskali-border bg-iskali-card px-[clamp(1.25rem,4vw,2.25rem)] pb-7 pt-8 shadow-iskali-lg transition-colors duration-300"
             aria-labelledby="titulo">
      <h1 id="titulo" class="mb-[.4rem] text-center text-[clamp(1.9rem,3.4vw,2.5rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">
        Iniciar sesión
      </h1>
      <p class="mb-6 text-center text-iskali-muted">Entra con el correo con el que te registraste.</p>

      @if ($errors->any())
        @php
          $tituloError = $errors->has('cuenta_bloqueada')
              ? 'Cuenta bloqueada'
              : ($errors->has('acceso_limitado') ? 'Acceso pausado por seguridad' : 'No pudimos iniciar sesión');
          $textoError = $errors->first('email') ?: 'Revisa tus datos e inténtalo otra vez.';
          $claseAlerta = $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado')
              ? 'border-iskali-warning-border bg-iskali-warning-bg text-iskali-warning-text'
              : 'border-iskali-error-border bg-iskali-error-bg text-iskali-error-text';
          $claseIcono = $errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado')
              ? 'bg-[#8A5A00]'
              : 'bg-iskali-magenta';
        @endphp
        <div class="mb-5 flex gap-[.8rem] rounded-[16px] border-2 p-[.9rem_1rem] text-[.95rem] {{ $claseAlerta }}" role="alert">
          <span class="grid size-[1.8rem] flex-none place-items-center rounded-full font-black text-white {{ $claseIcono }}">!</span>
          <div class="min-w-0">
            <strong class="block font-black">{{ $tituloError }}</strong>
            <span class="block">{{ $textoError }}</span>
            @if (! is_null($intentosRestantes))
              <span class="block">{{ $intentosRestantes > 0 ? 'Te quedan '.$intentosRestantes.' de '.$intentosMaximos.' intentos' : 'Intentos agotados' }}</span>
            @endif
          </div>
        </div>
      @else
        <template x-if="aviso">
          <div class="mb-5 flex gap-[.8rem] rounded-[16px] border-2 p-[.9rem_1rem] text-[.95rem]"
               :class="{
                 'border-iskali-error-border bg-iskali-error-bg text-iskali-error-text': aviso.tipo === 'error',
                 'border-iskali-warning-border bg-iskali-warning-bg text-iskali-warning-text': aviso.tipo === 'bloqueada' || aviso.tipo === 'pausada',
                 'border-iskali-success-border bg-iskali-success-bg text-iskali-success-text': aviso.tipo === 'ok'
               }"
               :role="aviso.tipo === 'ok' ? 'status' : 'alert'">
            <span class="grid size-[1.8rem] flex-none place-items-center rounded-full bg-iskali-teal-dark font-black text-white"
                  :class="{ 'bg-iskali-magenta': aviso.tipo === 'error', 'bg-[#8A5A00]': aviso.tipo === 'bloqueada' || aviso.tipo === 'pausada' }"
                  x-text="aviso.icono" aria-hidden="true"></span>
            <div class="min-w-0"><strong class="block font-black" x-text="aviso.titulo"></strong><span class="block" x-text="aviso.texto"></span></div>
          </div>
        </template>
      @endif

      @if (session('success'))
        <noscript>
          <div class="mb-5 flex gap-[.8rem] rounded-[16px] border-2 border-iskali-success-border bg-iskali-success-bg p-[.9rem_1rem] text-[.95rem] text-iskali-success-text" role="status">
            <span class="grid size-[1.8rem] flex-none place-items-center rounded-full bg-iskali-teal-dark font-black text-white">✓</span>
            <div><strong class="block font-black">Listo, bienvenido</strong><span>{{ session('success') }}</span></div>
          </div>
        </noscript>
      @endif

      @if ($errors->has('cuenta_bloqueada') || $errors->has('acceso_limitado') || $errors->has('intentos_restantes'))
        <div class="mt-[.55rem] flex gap-[.35rem]" aria-label="Intentos usados">
          <template x-for="n in max" :key="n">
            <i class="h-2 w-[1.6rem] rounded-full bg-black/10 dark:bg-white/20" :class="{ 'bg-iskali-magenta dark:bg-iskali-magenta-soft': n <= usados }"></i>
          </template>
        </div>
      @endif

      @if ($errors->any() && ($contactoCorreo !== '' || $contactoWhatsappUrl))
        <div class="mb-5 mt-5 rounded-[16px] border-2 border-dashed border-iskali-border bg-iskali-lavender p-4 text-iskali-text" role="note">
          <p class="mb-[.6rem] font-extrabold">¿Necesitas ayuda para ingresar? Contacta a Coordinación</p>
          <div class="flex flex-wrap gap-[.6rem]">
            @if ($contactoCorreo !== '')
              <a class="flex min-w-[9rem] flex-1 items-center justify-center rounded-iskali-sm border-2 border-iskali-border bg-iskali-card px-[.8rem] py-[.65rem] font-extrabold hover:border-iskali-teal"
                 href="mailto:{{ $contactoCorreo }}">Correo: {{ $contactoCorreo }}</a>
            @endif
            @if ($contactoWhatsappUrl)
              <a class="flex min-w-[9rem] flex-1 items-center justify-center rounded-iskali-sm border-2 border-iskali-border bg-iskali-card px-[.8rem] py-[.65rem] font-extrabold hover:border-iskali-teal"
                 href="{{ $contactoWhatsappUrl }}" target="_blank" rel="noopener noreferrer">WhatsApp: {{ $contactoWhatsapp }}</a>
            @endif
          </div>
        </div>
      @endif

      <form x-ref="form" method="POST" action="{{ route('login.authenticate') }}" @submit.prevent="enviar()" novalidate>
        @csrf
        <div class="mb-[1.1rem]" :class="{ 'campo--error': touched.email && errEmail }">
          <label class="mb-[.4rem] block text-[.95rem] font-extrabold" for="email">Correo electrónico</label>
          <input class="h-[3.25rem] w-full rounded-[14px] border-2 border-iskali-border bg-iskali-card px-4 text-base text-iskali-text transition-[border-color,box-shadow] duration-150 placeholder:text-[#6F8F8A] hover:border-iskali-teal focus:border-iskali-teal-dark focus:outline-none focus:shadow-[0_0_0_4px_rgba(10,175,160,.2)] dark:placeholder:text-[#7FA39D]"
                 :class="{ 'border-iskali-magenta focus:shadow-[0_0_0_4px_rgba(194,24,91,.18)]': touched.email && errEmail }"
                 id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false"
                 maxlength="150" placeholder="nombre@correo.com" x-model="email" @input="editar('email')"
                 @focus="foco = 'email'" @blur="blur('email')" :aria-invalid="touched.email && !!errEmail"
                 aria-describedby="email-msg" required>
          <p class="mt-[.4rem] text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="email-msg"
             x-show="touched.email && errEmail" x-text="errEmail" x-cloak></p>
        </div>

        <div class="mb-[1.1rem]" :class="{ 'campo--error': touched.password && errPassword }">
          <div class="mb-[.4rem] flex items-baseline justify-between gap-4">
            <label class="block text-[.95rem] font-extrabold" for="password">Contraseña</label>
            <a class="text-[.92rem] font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]"
               href="{{ route('recuperar_password') }}">¿Olvidaste tu contraseña?</a>
          </div>
          <div class="relative">
            <input class="h-[3.25rem] w-full rounded-[14px] border-2 border-iskali-border bg-iskali-card px-4 pr-[3.4rem] text-base text-iskali-text transition-[border-color,box-shadow] duration-150 placeholder:text-[#6F8F8A] hover:border-iskali-teal focus:border-iskali-teal-dark focus:outline-none focus:shadow-[0_0_0_4px_rgba(10,175,160,.2)] dark:placeholder:text-[#7FA39D]"
                   :class="{ 'border-iskali-magenta focus:shadow-[0_0_0_4px_rgba(194,24,91,.18)]': touched.password && errPassword }"
                   id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password"
                   maxlength="255" placeholder="Tu contraseña" x-model="password"
                   @focus="foco = 'password'" @blur="blur('password')" @keydown="teclas($event)" @keyup="teclas($event)"
                   :aria-invalid="touched.password && !!errPassword" aria-describedby="password-msg" required>
            <button type="button" class="absolute right-[.35rem] top-1/2 grid size-[2.6rem] -translate-y-1/2 place-items-center rounded-[10px] text-iskali-muted hover:bg-iskali-lavender hover:text-iskali-text dark:hover:bg-[#1F2E2C]"
                    @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
              <svg x-show="!show" class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
              <svg x-show="show" x-cloak class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
            </button>
          </div>
          <p class="mt-[.4rem] text-[.9rem] font-bold text-[#8A5A00] dark:text-[#FFD27A]"
             x-show="caps && foco === 'password'" x-cloak>Tienes activadas las mayúsculas.</p>
          <p class="mt-[.4rem] text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="password-msg"
             x-show="touched.password && errPassword" x-text="errPassword" x-cloak></p>
        </div>

        <button class="inline-flex h-[3.4rem] w-full items-center justify-center gap-[.6rem] rounded-full border-0 bg-iskali-magenta text-[1.05rem] font-black text-white shadow-iskali-button transition-[transform,background,box-shadow] duration-150 enabled:hover:-translate-y-px enabled:hover:bg-[#A3134A] enabled:active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-[.55] disabled:!shadow-none"
                type="submit" :disabled="loading || bloqueado" :aria-busy="loading">
          <span x-show="!loading" class="inline-flex items-center gap-[.6rem]">Iniciar sesión</span>
          <span x-show="loading" x-cloak class="inline-flex items-center gap-[.6rem]">
            <i class="size-[1.1em] animate-spin rounded-full border-[3px] border-white/40 border-t-white"></i>
            Ingresando…
          </span>
        </button>
      </form>

      <p class="mt-[1.2rem] text-center text-[.98rem] text-iskali-muted">¿Primera vez?
        <a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]"
           href="{{ route('registro') }}">Únete al colectivo</a>
      </p>
      <p class="mt-2 text-center text-[.98rem] text-iskali-muted">
        <a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]"
           href="{{ route('landing') }}">Volver al inicio</a>
      </p>
    </section>
  </div>
</main>
@endsection

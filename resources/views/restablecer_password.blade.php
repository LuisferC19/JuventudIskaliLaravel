@extends('layouts.publico-login')
@section('title', 'Nueva contraseña | Juventud Iskali')
@section('content')
@php
  $configRecuperacion = [
      'paso' => 'nueva',
      'aviso' => null,
      'email' => $email,
      'pase' => $pase,
      'errores' => [
          'password' => $errors->first('password'),
          'confirm' => $errors->first('password_confirm'),
      ],
  ];
@endphp

<x-publico-login.recuperacion-shell :config="$configRecuperacion">
    <x-publico-login.recuperacion-pasos />

    <div class="recuperacion-panel">
        <div class="recuperacion-insignia recuperacion-insignia--candado" aria-hidden="true">
            <svg viewBox="0 0 24 24"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path class="arco" d="M8 11V7.5a4 4 0 0 1 8 0V11"/><circle cx="12" cy="16" r="1.2" fill="currentColor"/></svg>
        </div>
        <h1 id="titulo" class="mb-[.45rem] text-center text-[clamp(1.9rem,3.4vw,2.5rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">Crea tu nueva contraseña</h1>
        <p class="mb-6 text-center text-iskali-muted">Elige una que no uses en otros sitios. Al guardarla, el código deja de funcionar.</p>

        <form x-ref="formNueva" method="POST" action="{{ route('recuperar_password.update') }}" @submit.prevent="guardar()" novalidate>
            @csrf
            <input type="hidden" name="pase" :value="pase">
            <div class="mb-[1.1rem]" :class="{ 'recuperacion-campo--error': errores.password || (touched.password && errPassword) }">
                <label class="mb-[.4rem] block text-[.95rem] font-extrabold text-iskali-text" for="password">Nueva contraseña</label>
                <div class="recuperacion-input-icon relative">
                    <svg class="absolute left-4 top-1/2 h-[1.3rem] w-[1.3rem] -translate-y-1/2 fill-none stroke-iskali-muted stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg>
                    <input class="h-[3.25rem] w-full rounded-[14px] border-2 border-iskali-border bg-iskali-card pl-12 pr-12 text-base text-iskali-text transition-[border-color,box-shadow] duration-150 placeholder:text-[#6F8F8A] hover:border-iskali-teal focus:border-iskali-teal-dark focus:outline-none focus:shadow-[0_0_0_4px_rgba(10,175,160,.2)] dark:placeholder:text-[#7FA39D]"
                           :class="{ 'border-iskali-magenta focus:shadow-[0_0_0_4px_rgba(194,24,91,.18)]': errores.password || (touched.password && errPassword) }"
                           id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="new-password"
                           placeholder="Mínimo 8 caracteres" x-model="password"
                           @focus="foco = 'password'" @blur="blur('password')" @input="editar('password')" @keydown="teclas($event)" @keyup="teclas($event)"
                           :aria-invalid="!!errores.password || (touched.password && !!errPassword)" aria-describedby="reglas password-msg" required>
                    <button type="button" class="absolute right-[.35rem] top-1/2 grid size-[2.6rem] -translate-y-1/2 place-items-center rounded-[10px] text-iskali-muted hover:bg-iskali-lavender hover:text-iskali-text dark:hover:bg-[#1F2E2C]"
                            @click="show = !show" :aria-pressed="show" :aria-label="show ? 'Ocultar contraseña' : 'Mostrar contraseña'">
                        <svg x-show="!show" class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="show" x-cloak class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <p class="mt-[.4rem] text-[.9rem] font-bold text-[#8A5A00] dark:text-[#FFD27A]" x-show="caps && foco" x-cloak>Tienes activadas las mayúsculas.</p>
                <p class="mt-[.4rem] text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="password-msg"
                   x-show="errores.password || (touched.password && errPassword)" x-text="errores.password || errPassword" x-cloak></p>
                <div class="fuerza" :data-n="fuerza" x-show="password" x-cloak>
                    <div class="fuerza__barras" aria-hidden="true"><template x-for="n in 4" :key="n"><i :class="{ on: n === fuerza }"></i></template></div>
                    <p class="fuerza__txt"><span>Seguridad</span><span x-text="fuerzaTxt" aria-live="polite"></span></p>
                </div>
                <ul class="reglas" id="reglas" aria-label="Requisitos de la contraseña">
                    <template x-for="regla in reglas" :key="regla.id">
                        <li :class="{ ok: regla.ok }"><i><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg></i><span x-text="regla.txt"></span><span class="sr-only" x-text="regla.ok ? '(cumplido)' : '(pendiente)'"></span></li>
                    </template>
                </ul>
            </div>

            <div class="mb-[1.1rem] mt-5" :class="{ 'recuperacion-campo--error': errores.confirm || (touched.confirm && errConfirm) }">
                <label class="mb-[.4rem] block text-[.95rem] font-extrabold text-iskali-text" for="password_confirm">Confirma la contraseña</label>
                <div class="recuperacion-input-icon relative">
                    <svg class="absolute left-4 top-1/2 h-[1.3rem] w-[1.3rem] -translate-y-1/2 fill-none stroke-iskali-muted stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><rect x="4.5" y="11" width="15" height="10" rx="2.4"/><path d="M8 11V7.5a4 4 0 0 1 8 0V11"/></svg>
                    <input class="h-[3.25rem] w-full rounded-[14px] border-2 border-iskali-border bg-iskali-card pl-12 pr-12 text-base text-iskali-text transition-[border-color,box-shadow] duration-150 placeholder:text-[#6F8F8A] hover:border-iskali-teal focus:border-iskali-teal-dark focus:outline-none focus:shadow-[0_0_0_4px_rgba(10,175,160,.2)] dark:placeholder:text-[#7FA39D]"
                           :class="{ 'border-iskali-magenta focus:shadow-[0_0_0_4px_rgba(194,24,91,.18)]': errores.confirm || (touched.confirm && errConfirm) }"
                           id="password_confirm" name="password_confirm" :type="showC ? 'text' : 'password'" autocomplete="new-password"
                           placeholder="Repítela" x-model="confirm"
                           @focus="foco = 'confirm'" @blur="blur('confirm')" @input="editar('confirm')" @keydown="teclas($event)" @keyup="teclas($event)"
                           :aria-invalid="!!errores.confirm || (touched.confirm && !!errConfirm)" aria-describedby="confirm-msg" required>
                    <button type="button" class="absolute right-[.35rem] top-1/2 grid size-[2.6rem] -translate-y-1/2 place-items-center rounded-[10px] text-iskali-muted hover:bg-iskali-lavender hover:text-iskali-text dark:hover:bg-[#1F2E2C]"
                            @click="showC = !showC" :aria-pressed="showC" :aria-label="showC ? 'Ocultar confirmación' : 'Mostrar confirmación'">
                        <svg x-show="!showC" class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg x-show="showC" x-cloak class="size-[1.3rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M3 3l18 18M10.6 5.1A10.7 10.7 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3.2 4.2M6.6 6.6A16.6 16.6 0 0 0 2 12s3.6 7 10 7a10.3 10.3 0 0 0 4.3-.9M9.9 9.9a3 3 0 0 0 4.2 4.2"/></svg>
                    </button>
                </div>
                <p class="coincide" x-show="coincide" x-cloak role="status"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>Las dos coinciden</p>
                <p class="mt-[.4rem] text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="confirm-msg"
                   x-show="errores.confirm || (touched.confirm && errConfirm)" x-text="errores.confirm || errConfirm" x-cloak></p>
            </div>
            <button class="inline-flex h-[3.4rem] w-full items-center justify-center gap-[.6rem] rounded-full border-0 bg-iskali-magenta text-[1.05rem] font-black text-white shadow-iskali-button transition-[transform,background,box-shadow] duration-150 enabled:hover:-translate-y-px enabled:hover:bg-[#A3134A] disabled:cursor-not-allowed disabled:opacity-[.55] disabled:!shadow-none"
                    type="submit" :disabled="loading" :aria-busy="loading">
                <span x-show="!loading">Guardar contraseña →</span>
                <span x-show="loading" x-cloak class="inline-flex items-center gap-[.6rem]"><i class="h-[1.1em] w-[1.1em] animate-spin rounded-full border-[3px] border-white/40 border-t-white"></i> Guardando…</span>
            </button>
        </form>
        <p class="mt-5 text-center text-[.92rem]">
            <a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]" href="{{ route('login') }}">Cancelar y volver a iniciar sesión</a>
        </p>
    </div>
</x-publico-login.recuperacion-shell>
@endsection

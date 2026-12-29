@extends('layouts.publico-login')
@section('title', 'Recuperar cuenta | Juventud Iskali')
@section('content')
@php
  $pasoRecuperacion = session('contrasena_actualizada')
      ? 'listo'
      : session('recuperacion.paso', 'solicitar');
  $emailRecuperacion = old('email', session('recuperacion.email', ''));
  $configRecuperacion = [
      'paso' => $pasoRecuperacion,
      'aviso' => session('recuperacion_aviso'),
      'email' => $emailRecuperacion,
      'errores' => [
          'email' => $errors->first('email'),
          'codigo' => $errors->first('codigo'),
      ],
      'intentos' => (int) session('recuperacion.intentos_codigo', 0),
      'resta' => max(0, (int) session('recuperacion.reintentar_en', 0) - now()->timestamp),
      'enviosRestantes' => (int) session('recuperacion.envios_restantes', 3),
      'toast' => session('recuperacion_toast'),
      'codigoError' => (bool) session('recuperacion_codigo_error'),
  ];
@endphp

<x-publico-login.recuperacion-shell :config="$configRecuperacion">
    <x-publico-login.recuperacion-pasos />

    <template x-if="paso === 'solicitar'">
        <div class="recuperacion-panel">
            <div class="recuperacion-insignia recuperacion-insignia--llave" aria-hidden="true">
                <svg viewBox="0 0 24 24"><circle cx="8" cy="15" r="4.2"/><path d="m11 12 9.5-9.5M17 6l3 3M14.5 8.5l2.5 2.5"/></svg>
            </div>
            <h1 id="titulo" class="mb-[.45rem] text-center text-[clamp(1.9rem,3.4vw,2.5rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">¿Olvidaste tu contraseña?</h1>
            <p class="mb-6 text-center text-iskali-muted">Escribe tu correo y, si está asociado a una cuenta activa, te enviamos un código de 6 dígitos. No pasa nada, a todos nos pasa.</p>

            <template x-if="aviso">
                <div class="recuperacion-aviso recuperacion-aviso--error" role="alert">
                    <span aria-hidden="true">!</span>
                    <div>
                        <strong x-text="avisoTitulo"></strong>
                        <span x-text="avisoTexto"></span>
                    </div>
                </div>
            </template>

            <form x-ref="formSolicitar" method="POST" action="{{ route('recuperar_password.store') }}" @submit.prevent="solicitar()" novalidate>
                @csrf
                <div class="mb-[1.1rem]" :class="{ 'recuperacion-campo--error': errores.email || (touched.email && errEmail) }">
                    <label class="mb-[.4rem] block text-[.95rem] font-extrabold text-iskali-text" for="email">Correo electrónico registrado</label>
                    <div class="recuperacion-input-icon relative">
                        <svg class="absolute left-4 top-1/2 h-[1.3rem] w-[1.3rem] -translate-y-1/2 fill-none stroke-iskali-muted stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg>
                        <input class="h-[3.25rem] w-full rounded-[14px] border-2 border-iskali-border bg-iskali-card pl-12 pr-4 text-base text-iskali-text transition-[border-color,box-shadow] duration-150 placeholder:text-[#6F8F8A] hover:border-iskali-teal focus:border-iskali-teal-dark focus:outline-none focus:shadow-[0_0_0_4px_rgba(10,175,160,.2)] dark:placeholder:text-[#7FA39D]"
                               :class="{ 'border-iskali-magenta focus:shadow-[0_0_0_4px_rgba(194,24,91,.18)]': errores.email || (touched.email && errEmail) }"
                               id="email" name="email" type="email" inputmode="email" autocomplete="email" autocapitalize="none" spellcheck="false"
                               maxlength="150" placeholder="nombre@correo.com" x-model="email"
                               @focus="foco = 'email'" @blur="blur('email')" @input="editar('email')"
                               :aria-invalid="!!errores.email || (touched.email && !!errEmail)" aria-describedby="email-msg" required>
                    </div>
                    <p class="mt-[.4rem] text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="email-msg"
                       x-show="errores.email || (touched.email && errEmail)" x-text="errores.email || errEmail" x-cloak></p>
                </div>
                <button class="inline-flex h-[3.4rem] w-full items-center justify-center gap-[.6rem] rounded-full border-0 bg-iskali-magenta text-[1.05rem] font-black text-white shadow-iskali-button transition-[transform,background,box-shadow] duration-150 enabled:hover:-translate-y-px enabled:hover:bg-[#A3134A] enabled:active:translate-y-0 disabled:cursor-not-allowed disabled:opacity-[.55] disabled:!shadow-none"
                        type="submit" :disabled="loading" :aria-busy="loading">
                    <span x-show="!loading" class="inline-flex items-center gap-[.6rem]">Enviarme el código <svg class="h-[1.2rem] w-[1.2rem] fill-none stroke-current stroke-[2.4] [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg></span>
                    <span x-show="loading" x-cloak class="inline-flex items-center gap-[.6rem]"><i class="h-[1.1em] w-[1.1em] animate-spin rounded-full border-[3px] border-white/40 border-t-white"></i> Enviando…</span>
                </button>
            </form>
            <p class="mt-5 flex flex-wrap justify-center gap-x-6 gap-y-2 text-center text-[.92rem]">
                <a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]" href="{{ route('login') }}">← Volver a iniciar sesión</a>
                <a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]" href="{{ route('landing') }}">Volver al inicio</a>
            </p>
        </div>
    </template>

    <template x-if="paso === 'codigo'">
        <div class="recuperacion-panel">
            <div class="recuperacion-insignia" aria-hidden="true">
                <svg class="recuperacion-sobre" viewBox="0 0 48 40" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                    <g class="carta"><rect x="11" y="9" width="26" height="20" rx="2" fill="var(--color-iskali-card)"/><path d="M16 15h16M16 20h10" stroke-width="2"/></g>
                    <path d="M5 17v17a3 3 0 0 0 3 3h32a3 3 0 0 0 3-3V17L24 29z" fill="var(--color-iskali-card)"/>
                    <path class="tapa" d="M5 17 24 5l19 12-19 12z" fill="var(--color-iskali-card)"/>
                </svg>
            </div>
            <h1 id="titulo" class="mb-[.45rem] text-center text-[clamp(1.9rem,3.4vw,2.5rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">Escribe tu código</h1>
            <p class="mb-4 text-center text-iskali-muted">Si el correo está asociado a una cuenta activa, te enviamos un código de 6 dígitos. Escribe aquí el código para continuar.</p>
            <p class="chip-correo" x-show="correoOculto"><svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/></svg><span x-text="correoOculto"></span></p>

            <template x-if="aviso === 'limite'">
                <div class="recuperacion-aviso recuperacion-aviso--error" role="alert"><span aria-hidden="true">!</span><div><strong>Espera un momento</strong><span>Podrás pedir otro código cuando termine la cuenta atrás.</span></div></div>
            </template>
            <template x-if="codigoError">
                <div class="recuperacion-aviso recuperacion-aviso--error" role="alert"><span aria-hidden="true">!</span><div><strong>No coincide</strong><span>Revisa los 6 dígitos. Si el código venció, pide uno nuevo.</span></div></div>
            </template>

            <form x-ref="formCodigo" method="POST" action="{{ route('recuperar_password.code') }}" @submit.prevent="verificar()" novalidate>
                @csrf
                <div class="mb-[1.1rem]" :class="{ 'recuperacion-campo--error': errores.codigo || (touched.codigo && errCodigo) }">
                    <label class="mb-[.4rem] block text-[.95rem] font-extrabold text-iskali-text" for="codigo">Código de 6 dígitos</label>
                    <input class="recuperacion-codigo w-full rounded-2xl border-2 border-iskali-border bg-iskali-card px-3 py-3 text-center text-iskali-text"
                           :class="{ 'border-iskali-magenta': errores.codigo || (touched.codigo && errCodigo) }"
                           id="codigo" name="codigo" type="text" inputmode="numeric" autocomplete="one-time-code"
                           maxlength="6" x-model="codigo" @input="limpiarCodigo(); editar('codigo')"
                           @focus="foco = 'codigo'" @blur="blur('codigo')" :aria-invalid="!!errores.codigo || (touched.codigo && !!errCodigo)"
                           aria-describedby="codigo-msg" required>
                    <p class="mt-[.4rem] text-center text-[.9rem] font-bold text-iskali-magenta dark:text-[#FF8DB8]" id="codigo-msg"
                       x-show="errores.codigo || (touched.codigo && errCodigo)" x-text="errores.codigo || errCodigo" x-cloak></p>
                </div>
                <p class="ayuda-codigo">Vence en 10 minutos · 5 intentos. Revisa también spam.</p>
                <button class="inline-flex h-[3.4rem] w-full items-center justify-center gap-[.6rem] rounded-full border-0 bg-iskali-magenta text-[1.05rem] font-black text-white shadow-iskali-button transition-[transform,background,box-shadow] duration-150 enabled:hover:-translate-y-px enabled:hover:bg-[#A3134A] disabled:cursor-not-allowed disabled:opacity-[.55] disabled:!shadow-none"
                        type="submit" :disabled="loading" :aria-busy="loading">
                    <span x-show="!loading">Confirmar código</span>
                    <span x-show="loading" x-cloak class="inline-flex items-center gap-[.6rem]"><i class="h-[1.1em] w-[1.1em] animate-spin rounded-full border-[3px] border-white/40 border-t-white"></i> Revisando…</span>
                </button>
            </form>

            <div class="reenvio">
                <div class="anillo" aria-hidden="true">
                    <svg viewBox="0 0 36 36"><circle class="pista" cx="18" cy="18" r="15.9"/><circle class="prog" cx="18" cy="18" r="15.9" pathLength="100" :style="'stroke-dashoffset:' + (100 - anillo)"/></svg>
                    <b x-text="resta > 0 ? mmss : (enviosRestantes > 0 ? '✓' : '•')"></b>
                </div>
                <form x-ref="formReenviar" method="POST" action="{{ route('recuperar_password.store') }}" @submit.prevent="solicitar(true)">
                    @csrf
                    <input type="hidden" name="reenvio" value="1">
                    <button class="btn--sec" type="submit" :disabled="resta > 0 || loading || enviosRestantes <= 0">
                        <span x-text="enviosRestantes <= 0 ? 'Máximo de 3 códigos por hora' : (resta > 0 ? 'Reenviar en ' + resta + ' s' : 'Reenviar código')"></span>
                    </button>
                </form>
            </div>
            <p class="sr" role="status" x-text="resta === 0 ? 'Ya puedes pedir otro código.' : ''"></p>
            <p class="mt-3 text-center"><button type="button" class="btn--ghost" @click="otroCorreo()">Usar otro correo</button></p>
            <p class="mt-4 text-center text-[.92rem]"><a class="font-extrabold text-iskali-teal-dark underline underline-offset-[3px] hover:text-iskali-magenta dark:text-[#5FE0D2] dark:hover:text-[#FF8DB8]" href="{{ route('login') }}">Volver a iniciar sesión</a></p>
        </div>
    </template>

    <template x-if="paso === 'listo'">
        <div class="recuperacion-panel relative">
            <div class="confeti-dom" aria-hidden="true">
                <template x-for="n in 26" :key="n">
                    <i :style="'--x:' + ((n * 37) % 100) + '%;--d:' + ((n % 9) * 0.09) + 's;--dx:' + (((n * 53) % 90) - 45) + 'px;--c:' + ['#0AAFA0','#C2185B','#7C3AED','#FBBF24'][n % 4]"></i>
                </template>
            </div>
            <div class="recuperacion-insignia recuperacion-insignia--ok" aria-hidden="true">
                <svg viewBox="0 0 24 24"><path d="M5 12.5l4.5 4.5L19 7.5" stroke-width="2.6"/></svg>
            </div>
            <h1 id="titulo" class="mb-[.45rem] text-center text-[clamp(1.9rem,3.4vw,2.5rem)] font-black leading-[1.08] tracking-[-.02em] text-balance text-iskali-text">¡Contraseña actualizada!</h1>
            <p class="mb-6 text-center text-iskali-muted">Ya puedes iniciar sesión con tu nueva contraseña. Por seguridad, el código que usaste ya no funciona.</p>
            <a class="inline-flex h-[3.4rem] w-full items-center justify-center gap-[.6rem] rounded-full bg-iskali-magenta px-5 text-[1.05rem] font-black text-white no-underline shadow-iskali-button hover:bg-[#A3134A]"
               href="{{ route('login') }}">Ir a iniciar sesión →</a>
        </div>
    </template>
</x-publico-login.recuperacion-shell>
@endsection

@props(['config'])

<main class="publico-recuperacion relative grid min-h-screen items-start justify-items-center overflow-hidden bg-iskali-lavender px-4 pt-[4.5rem] pb-[9rem] transition-colors duration-300"
      x-data="recuperarForm(@js($config))" @input="intento = false" :data-intento="intento">
    <span class="pointer-events-none absolute -left-32 -top-32 size-96 rounded-full bg-iskali-teal/22"></span>
    <span class="pointer-events-none absolute -right-16 bottom-[10%] size-56 rounded-full bg-iskali-yellow/50"></span>
    <span class="pointer-events-none absolute right-[18%] top-[12%] size-24 rounded-full bg-iskali-magenta-soft/35"></span>

    <x-publico-login.tema />

    <div class="relative z-[1] mt-0 w-full max-w-[28rem]">
        <x-publico-login.mascota />

        <section class="recuperacion-tarjeta relative overflow-hidden rounded-iskali-lg border-2 border-iskali-border bg-iskali-card px-[clamp(1.25rem,4vw,2.25rem)] pb-7 pt-8 shadow-iskali-lg transition-colors duration-300"
                 aria-labelledby="titulo">
            <span class="recuperacion-franja" aria-hidden="true"></span>
            {{ $slot }}
        </section>
    </div>

    <div class="recuperacion-toast" role="status" aria-live="polite" x-show="mensaje" x-cloak x-transition.opacity>
        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
        <span x-text="mensaje"></span>
    </div>
</main>

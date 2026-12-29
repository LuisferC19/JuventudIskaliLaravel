<button type="button" class="fixed right-4 top-4 z-40 grid size-[2.9rem] place-items-center rounded-full border-2 border-iskali-border bg-iskali-card text-iskali-text shadow-iskali transition-transform duration-[250ms] hover:rotate-[18deg] hover:scale-[1.05]"
        @click="$store.tema.alternar()"
        :aria-label="$store.tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'">
    <svg x-show="$store.tema.valor !== 'dark'" class="size-[1.4rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    <svg x-show="$store.tema.valor === 'dark'" x-cloak class="size-[1.4rem] fill-none stroke-current stroke-2 [stroke-linecap:round] [stroke-linejoin:round]" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l-1.4 1.4M17.7 6.3l1.4-1.4"/></svg>
</button>

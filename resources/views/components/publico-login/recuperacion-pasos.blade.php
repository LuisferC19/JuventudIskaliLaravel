<ol class="recuperacion-pasos" aria-label="Progreso de la recuperación">
    <template x-for="(pasoNombre, indicePaso) in pasos" :key="indicePaso">
        <li :class="{ hecho: indice > indicePaso, actual: indice === indicePaso }"
            :aria-current="indice === indicePaso ? 'step' : null">
            <span class="recuperacion-pasos__numero">
                <template x-if="indice > indicePaso">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5"/></svg>
                </template>
                <template x-if="indice <= indicePaso"><span x-text="indicePaso + 1"></span></template>
            </span>
            <span x-text="pasoNombre"></span>
        </li>
    </template>
</ol>

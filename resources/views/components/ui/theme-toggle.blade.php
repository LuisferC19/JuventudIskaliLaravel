<button
    x-data="{}"
    type="button"
    class="ui-theme-toggle"
    @click="$store.theme.toggle()"
    :aria-label="$store.theme.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
    :title="$store.theme.dark ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro'"
>
    <svg x-show="!$store.theme.dark" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M4.93 4.93l1.42 1.42m11.3 11.3 1.42 1.42M2 12h2m16 0h2M4.93 19.07l1.42-1.42m11.3-11.3 1.42-1.42"/>
    </svg>
    <svg x-cloak x-show="$store.theme.dark" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
        <path d="M20.9 13A9 9 0 0 1 11 3.1 9 9 0 1 0 20.9 13Z"/>
    </svg>
</button>

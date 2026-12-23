<div
    x-data="{}"
    x-cloak
    x-show="$store.confirm.open"
    class="ui-modal-backdrop"
    @keydown.escape.window="$store.confirm.open && $store.confirm.close()"
    @click.self="$store.confirm.close()"
>
    <section
        x-show="$store.confirm.open"
        x-effect="$store.confirm.open && $nextTick(() => $store.confirm.focus())"
        class="ui-modal"
        data-ui-confirm-dialog
        role="dialog"
        aria-modal="true"
        aria-labelledby="ui-confirm-title"
        aria-describedby="ui-confirm-message"
        @keydown.tab="$store.confirm.trap($event)"
    >
        <h2 id="ui-confirm-title">Confirmar acción</h2>
        <p id="ui-confirm-message" x-text="$store.confirm.message"></p>
        <div class="ui-modal__actions">
            <button type="button" class="ui-btn ui-btn--secondary" data-ui-confirm-cancel @click="$store.confirm.close()">Cancelar</button>
            <button type="button" class="ui-btn ui-btn--danger" @click="$store.confirm.accept()" x-text="$store.confirm.okText"></button>
        </div>
    </section>
</div>

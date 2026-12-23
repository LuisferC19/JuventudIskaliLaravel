<div x-data="{}" class="ui-toast-stack" aria-live="polite" aria-relevant="additions">
    <template x-for="item in $store.toast.items" :key="item.id">
        <section
            class="ui-toast"
            :class="'ui-toast--' + item.type"
            :role="item.type === 'error' ? 'alert' : 'status'"
            @mouseenter="$store.toast.pause(item.id)"
            @mouseleave="$store.toast.resume(item.id)"
        >
            <div class="ui-toast__body">
                <p class="ui-toast__message" x-text="item.message"></p>
                <button type="button" class="ui-toast__close" aria-label="Cerrar aviso" @click="$store.toast.dismiss(item.id)">Cerrar</button>
            </div>
            <div class="ui-toast__progress" aria-hidden="true">
                <span :class="{ 'is-paused': item.paused }" :style="'animation-duration:' + item.duration + 'ms'"></span>
            </div>
        </section>
    </template>
</div>

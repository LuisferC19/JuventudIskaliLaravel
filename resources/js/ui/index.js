import '@fontsource-variable/nunito';
import Alpine from 'alpinejs';
import '../../css/iskali-ui.css';

if (!window.Alpine) {
    window.Alpine = Alpine;

    Alpine.data('uiSubmitButton', (initiallyLoading = false) => ({
        loading: initiallyLoading,
        init() {
            const form = this.$el.form;
            if (!form || this.$el.type !== 'submit') return;

            form.addEventListener('submit', (event) => {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    form.reportValidity();
                    return;
                }
                if (form.hasAttribute('data-confirm')) return;
                this.loading = true;
            });
        },
    }));

    Alpine.store('theme', {
        dark: false,
        init() {
            this.dark = document.documentElement.classList.contains('dark');
        },
        toggle() {
            this.set(!this.dark);
        },
        set(dark) {
            this.dark = dark;
            document.documentElement.classList.toggle('dark', dark);
            try {
                window.localStorage.setItem('iskali.tema', dark ? 'dark' : 'light');
            } catch (_error) {
                // Theme remains active for this page when storage is unavailable.
            }
        },
    });

    Alpine.store('toast', {
        items: [],
        nextId: 1,
        show(type, message, duration = 5000) {
            const item = {
                id: this.nextId++,
                type,
                message,
                duration,
                remaining: duration,
                timeout: null,
                startedAt: null,
                paused: false,
            };
            this.items.push(item);
            this.start(item);
            return item.id;
        },
        start(item) {
            item.paused = false;
            item.startedAt = Date.now();
            item.timeout = window.setTimeout(() => this.dismiss(item.id), item.remaining);
        },
        pause(id) {
            const item = this.items.find((toast) => toast.id === id);
            if (!item || item.paused) return;
            window.clearTimeout(item.timeout);
            item.remaining = Math.max(0, item.remaining - (Date.now() - item.startedAt));
            item.paused = true;
        },
        resume(id) {
            const item = this.items.find((toast) => toast.id === id);
            if (item && item.paused) this.start(item);
        },
        dismiss(id) {
            const item = this.items.find((toast) => toast.id === id);
            if (item) window.clearTimeout(item.timeout);
            this.items = this.items.filter((toast) => toast.id !== id);
        },
    });

    Alpine.store('confirm', {
        open: false,
        message: '',
        okText: 'Continuar',
        form: null,
        trigger: null,
        ask(form) {
            this.form = form;
            this.trigger = document.activeElement;
            this.message = form.dataset.confirm || '¿Deseas continuar?';
            this.okText = form.dataset.confirmOk || 'Continuar';
            this.open = true;
        },
        close() {
            this.open = false;
            const trigger = this.trigger;
            this.form = null;
            this.trigger = null;
            if (trigger && typeof trigger.focus === 'function') {
                window.setTimeout(() => trigger.focus(), 0);
            }
        },
        accept() {
            const form = this.form;
            this.open = false;
            this.form = null;
            this.trigger = null;
            if (form) {
                const confirmation = form.getAttribute('data-confirm');
                form.removeAttribute('data-confirm');
                form.requestSubmit();
                if (confirmation !== null) form.setAttribute('data-confirm', confirmation);
            }
        },
        focus() {
            const dialog = document.querySelector('[data-ui-confirm-dialog]');
            const cancel = dialog && dialog.querySelector('[data-ui-confirm-cancel]');
            if (cancel) cancel.focus();
        },
        trap(event) {
            const dialog = event.currentTarget;
            const focusable = [...dialog.querySelectorAll('button:not([disabled]), [href], input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])')];
            if (focusable.length === 0) {
                event.preventDefault();
                return;
            }
            const first = focusable[0];
            const last = focusable[focusable.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },
    });

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
        event.preventDefault();
        Alpine.store('confirm').ask(form);
    }, true);

    Alpine.start();
}

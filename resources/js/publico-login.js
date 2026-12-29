import Alpine from 'alpinejs';

const root = document.documentElement;
const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

Alpine.store('tema', {
    valor: root.dataset.theme || 'light',
    alternar() {
        this.valor = this.valor === 'dark' ? 'light' : 'dark';
        root.dataset.theme = this.valor;
        try {
            localStorage.setItem('iskali-tema', this.valor);
        } catch (_) {}
    },
});

Alpine.data('loginForm', (config = {}) => ({
    max: config.max ?? 5,
    email: config.email ?? '',
    password: '',
    errores: config.errores ?? {},
    show: false,
    caps: false,
    touched: { email: false, password: false },
    foco: null,
    loading: false,
    estado: config.estado ?? null,
    usados: config.usados ?? 0,
    intento: false,

    get restantes() { return Math.max(0, this.max - this.usados); },
    get bloqueado() { return this.estado === 'bloqueada' || this.estado === 'pausada'; },
    get errEmail() {
        if (this.errores.email) return this.errores.email;
        const value = this.email.trim();
        if (!value) return 'Escribe tu correo.';
        if (value.length > 150) return 'El correo es demasiado largo.';
        if (!regexEmail.test(value)) return 'Revisa el formato: nombre@correo.com';
        return '';
    },
    get errPassword() { return this.password ? '' : 'Escribe tu contraseña.'; },
    get aviso() {
        if (this.estado === 'error') return {
            tipo: 'error',
            icono: '!',
            titulo: 'No pudimos iniciar sesión',
            texto: 'El correo o la contraseña no coinciden. Revisa que estén bien escritos.',
        };
        if (this.estado === 'bloqueada') return {
            tipo: 'bloqueada',
            icono: '!',
            titulo: 'Cuenta bloqueada',
            texto: `Por seguridad bloqueamos la cuenta después de ${this.max} intentos fallidos. La Directiva puede desbloquearla.`,
        };
        if (this.estado === 'pausada') return {
            tipo: 'pausada',
            icono: '!',
            titulo: 'Acceso en pausa',
            texto: 'Hubo demasiados intentos desde este dispositivo. Inténtalo de nuevo en 15 minutos o escríbenos.',
        };
        if (this.estado === 'ok') return {
            tipo: 'ok',
            icono: '✓',
            titulo: 'Listo, bienvenido',
            texto: 'Entrando a tu panel…',
        };
        return null;
    },
    get iskiEstado() {
        if (this.estado === 'ok') return 'celebra';
        if (this.loading) return 'pensando';
        if (this.foco === 'password' && !this.show) return 'tapa';
        if (this.bloqueado || this.estado === 'error') return 'error';
        if (this.touched.email && !this.errEmail) return 'contento';
        return 'saludo';
    },
    get iskiTexto() {
        switch (this.iskiEstado) {
            case 'celebra': return '¡Qué bueno verte de nuevo!';
            case 'pensando': return 'Revisando tus datos…';
            case 'tapa': return 'No miro la contraseña, lo prometo.';
            case 'contento': return '¡Ese correo se ve bien!';
            case 'error':
                return this.bloqueado
                    ? 'Escríbenos y revisamos tu cuenta.'
                    : 'Casi. Revisa tus datos e inténtalo otra vez.';
        }
        return this.foco === 'email'
            ? 'Escribe el correo con el que te registraste.'
            : '¡Hola! Soy Iski.';
    },
    editar(campo) {
        this.errores[campo] = '';
    },
    blur(campo) {
        this.touched[campo] = true;
        if (campo === 'password') this.caps = false;
        if (this.foco === campo) this.foco = null;
    },
    teclas(evento) {
        this.caps = !!(evento.getModifierState && evento.getModifierState('CapsLock'));
    },
    enviar() {
        if (this.loading || this.bloqueado) return;
        this.touched.email = this.touched.password = true;
        if (this.errEmail || this.errPassword) {
            this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus());
            return;
        }
        this.email = this.email.trim().toLowerCase();
        this.loading = true;
        this.$refs.form.submit();
    },
}));

window.Alpine = Alpine;

(function () {
    const svg = document.querySelector('.iski-svg');
    if (!svg || (window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches)) return;

    let frame = 0;
    document.addEventListener('pointermove', (event) => {
        cancelAnimationFrame(frame);
        frame = requestAnimationFrame(() => {
            const rect = svg.getBoundingClientRect();
            const dx = event.clientX - (rect.left + rect.width * 0.5);
            const dy = event.clientY - (rect.top + rect.height * 0.3);
            const distance = Math.hypot(dx, dy) || 1;
            const limit = Math.min(distance / 260, 1) * 7;
            svg.style.setProperty('--px', `${((dx / distance) * limit).toFixed(1)}px`);
            svg.style.setProperty('--py', `${((dy / distance) * limit * 0.7).toFixed(1)}px`);
        });
    });
})();

Alpine.start();

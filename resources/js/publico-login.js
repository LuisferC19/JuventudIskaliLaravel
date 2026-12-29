import Alpine from 'alpinejs';

const root = document.documentElement;
const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const ayudaIskiCuenta = {
    nombre: '¿Cómo te llamas?',
    apellido: 'Tus apellidos, completos.',
    nacimiento: 'Necesitas tener 15 años o más.',
    telefono: 'Solo lo usamos para contactarte.',
    tutor: 'Pide ayuda a tu mamá, papá o tutor.',
    tutorCel: 'Su celular, por si hay que avisarles algo.',
    curp: 'La CURP es opcional.',
    razon: 'Como aparece en su RFC.',
    rfc: 'Es opcional. Son 12 caracteres.',
    representante: '¿Quién los representa?',
    grupo: '¿Cómo se llama tu grupo?',
    email: 'Aquí te avisaremos cuando tu cuenta esté lista.',
};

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

Alpine.data('recuperarForm', (config = {}) => ({
    paso: config.paso ?? 'solicitar',
    aviso: config.aviso ?? null,
    email: config.email ?? '',
    pase: config.pase ?? '',
    errores: { email: '', codigo: '', password: '', confirm: '', ...config.errores },
    codigo: '',
    password: '',
    confirm: '',
    show: false,
    showC: false,
    caps: false,
    foco: null,
    loading: false,
    intento: false,
    touched: { email: false, codigo: false, password: false, confirm: false },
    intentos: Number(config.intentos ?? 0),
    enviosRestantes: Number(config.enviosRestantes ?? 3),
    resta: Number(config.resta ?? 0),
    timer: null,
    mensaje: '',
    mTimer: null,

    init() {
        if (this.resta > 0) this.iniciarEspera(this.resta);
        if (config.toast) this.toast(config.toast);
    },
    destroy() {
        clearInterval(this.timer);
        clearTimeout(this.mTimer);
    },

    pasos: ['Tu correo', 'Tu código', 'Nueva contraseña'],
    get indice() { return { solicitar: 0, codigo: 1, nueva: 2, listo: 3 }[this.paso]; },
    get avisoTitulo() {
        if (this.aviso === 'limite') return 'Espera un momento';
        if (this.aviso === 'pase') return 'La verificación venció';
        return 'No pudimos continuar';
    },
    get avisoTexto() {
        if (this.aviso === 'limite') return 'Podrás pedir otro código cuando termine la cuenta atrás.';
        if (this.aviso === 'pase') return 'Pide un código nuevo para continuar.';
        return 'El código no es válido o ya venció. Pide otro código.';
    },
    get codigoError() { return !!config.codigoError; },
    get errEmail() {
        if (this.errores.email) return this.errores.email;
        const valor = this.email.trim();
        if (!valor) return 'Escribe tu correo.';
        if (valor.length > 150) return 'El correo es demasiado largo.';
        if (!regexEmail.test(valor)) return 'Revisa el formato: nombre@correo.com';
        return '';
    },
    get errCodigo() {
        if (this.errores.codigo) return this.errores.codigo;
        return /^\d{6}$/.test(this.codigo) ? '' : 'Escribe los 6 dígitos.';
    },
    get correoOculto() {
        const [usuario, dominio] = this.email.split('@');
        return usuario && dominio
            ? `${usuario.slice(0, 1)}${'•'.repeat(Math.max(2, Math.min(usuario.length - 1, 6)))}@${dominio}`
            : '';
    },
    get reglas() {
        return [
            { id: 'len', txt: '8 o más caracteres', ok: this.password.length >= 8 },
            { id: 'may', txt: 'Una mayúscula', ok: /[A-Z]/.test(this.password) },
            { id: 'num', txt: 'Un número', ok: /\d/.test(this.password) },
        ];
    },
    get reglasOk() { return this.reglas.every((regla) => regla.ok); },
    get fuerza() {
        if (!this.password) return 0;
        let fuerza = this.reglas.filter((regla) => regla.ok).length;
        if (this.reglasOk && (this.password.length >= 12 || /[^A-Za-z0-9]/.test(this.password))) fuerza++;
        return fuerza;
    },
    get fuerzaTxt() { return ['', 'Muy débil', 'Casi', 'Buena', 'Excelente'][this.fuerza]; },
    get errPassword() {
        if (this.errores.password) return this.errores.password;
        if (!this.password) return 'La nueva contraseña es obligatoria.';
        if (this.password.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
        if (!/[A-Z]/.test(this.password) || !/\d/.test(this.password)) return 'La contraseña debe incluir una mayúscula y un número.';
        return '';
    },
    get errConfirm() {
        if (this.errores.confirm) return this.errores.confirm;
        if (!this.confirm) return 'Confirma la nueva contraseña.';
        return this.confirm === this.password ? '' : 'La confirmación no coincide con la contraseña.';
    },
    get coincide() { return !!this.confirm && this.confirm === this.password; },
    get iskiEstado() {
        if (this.paso === 'listo') return 'celebra';
        if (this.loading) return 'pensando';
        if (this.paso === 'nueva' && this.foco && !(this.foco === 'password' ? this.show : this.showC)) return 'tapa';
        if ((this.paso === 'solicitar' && this.aviso) || this.codigoError) return 'error';
        if (this.paso === 'codigo' || (this.paso === 'nueva' && this.reglasOk && this.coincide)) return 'contento';
        if (this.paso === 'solicitar' && this.touched.email && !this.errEmail) return 'contento';
        return 'saludo';
    },
    get iskiTexto() {
        if (this.iskiEstado === 'celebra') return '¡Lo lograste! Ya puedes entrar.';
        if (this.iskiEstado === 'pensando') return this.paso === 'nueva' ? 'Guardando tu nueva contraseña…' : 'Preparando tu código…';
        if (this.iskiEstado === 'tapa') return 'No miro nada, lo prometo.';
        if (this.iskiEstado === 'error') return 'Revisa tus datos y pide otro código si venció.';
        if (this.paso === 'codigo') return '¡Enviado! Revisa tu bandeja y el spam.';
        if (this.paso === 'nueva' && this.reglasOk && this.coincide) return '¡Perfecta! Se ve segura.';
        if (this.paso === 'nueva') return 'Elige una contraseña que sí recuerdes.';
        if (this.iskiEstado === 'contento') return '¡Ese correo se ve bien!';
        return this.foco === 'email' ? 'Escribe el correo con el que te registraste.' : 'Tranquilo, a todos nos pasa. Yo te ayudo.';
    },
    get mmss() { return `0:${String(Math.max(0, this.resta)).padStart(2, '0')}`; },
    get anillo() { return Math.max(0, (this.resta / 60) * 100); },

    editar(campo) { this.errores[campo] = ''; },
    blur(campo) {
        this.touched[campo] = true;
        if (campo !== 'email') this.caps = false;
        if (this.foco === campo) this.foco = null;
    },
    teclas(evento) {
        this.caps = !!(evento.getModifierState && evento.getModifierState('CapsLock'));
    },
    limpiarCodigo() {
        this.codigo = this.codigo.replace(/\D/g, '').slice(0, 6);
    },
    enfocarError() {
        this.$nextTick(() => this.$root.querySelector('.recuperacion-campo--error input')?.focus());
    },
    solicitar(reenvio = false) {
        if (this.loading) return;
        this.intento = true;
        if (!reenvio) {
            this.touched.email = true;
            if (this.errEmail) {
                this.enfocarError();
                return;
            }
            this.email = this.email.trim().toLowerCase();
        }
        this.loading = true;
        (reenvio ? this.$refs.formReenviar : this.$refs.formSolicitar).submit();
    },
    verificar() {
        if (this.loading) return;
        this.intento = true;
        this.touched.codigo = true;
        if (this.errCodigo) {
            this.enfocarError();
            return;
        }
        this.loading = true;
        this.$refs.formCodigo.submit();
    },
    guardar() {
        if (this.loading) return;
        this.intento = true;
        this.touched.password = this.touched.confirm = true;
        if (this.errPassword || this.errConfirm) {
            this.enfocarError();
            return;
        }
        this.loading = true;
        this.$refs.formNueva.submit();
    },
    otroCorreo() {
        this.aviso = null;
        this.codigo = '';
        this.email = '';
        this.paso = 'solicitar';
        this.$nextTick(() => document.getElementById('email')?.focus());
    },
    iniciarEspera(segundos) {
        clearInterval(this.timer);
        this.resta = Math.max(0, Number(segundos) || 0);
        if (this.resta === 0) return;
        this.timer = setInterval(() => {
            this.resta--;
            if (this.resta <= 0) clearInterval(this.timer);
        }, 1000);
    },
    toast(texto) {
        this.mensaje = texto;
        clearTimeout(this.mTimer);
        this.mTimer = setTimeout(() => { this.mensaje = ''; }, 2800);
    },
}));

Alpine.data('cuentaForm', (config = {}) => ({
    rol: config.rol ?? null,
    tipo: config.tipo ?? 'fisica',
    paso: Number(config.paso ?? 0),
    enviado: !!config.final,
    verificando: !!config.verificacion,
    loading: false,
    show: false,
    foco: null,
    intento: false,
    hoy: new Date().toISOString().slice(0, 10),
    datos: {
        nombre: '',
        apellido: '',
        nacimiento: '',
        telefono: '',
        tutor: '',
        tutorCel: '',
        zona: '',
        disponibilidad: '',
        curp: '',
        razon: '',
        rfc: '',
        representante: '',
        giro: '',
        grupo: '',
        email: '',
        password: '',
        confirmar: '',
        acepto: false,
        ...config.datos,
    },
    errores: Object.fromEntries(Object.entries(config.errores ?? {}).map(([campo, mensaje]) => [
        campo,
        Array.isArray(mensaje) ? mensaje[0] : mensaje,
    ])),
    tocados: {},
    codigo: '',
    codigoError: config.codigoError ?? '',
    intentos: Number(config.intentos ?? 0),
    enviosRestantes: Number(config.enviosRestantes ?? 3),
    resta: Number(config.resta ?? 0),
    timer: null,

    init() {
        if (this.resta > 0) this.iniciarEspera(this.resta);
        if (this.enviado && config.final) this.rol = config.final.rol;
        if (this.verificando && config.verificacion) this.rol = config.verificacion.rol;
        Object.keys(this.errores).forEach((campo) => { this.tocados[campo] = true; });
    },
    destroy() { clearInterval(this.timer); },

    get edad() {
        if (!this.datos.nacimiento) return null;
        const nacimiento = new Date(`${this.datos.nacimiento}T00:00:00`);
        if (Number.isNaN(nacimiento.getTime())) return null;
        const hoy = new Date();
        let edad = hoy.getFullYear() - nacimiento.getFullYear();
        if (hoy.getMonth() < nacimiento.getMonth()
            || (hoy.getMonth() === nacimiento.getMonth() && hoy.getDate() < nacimiento.getDate())) edad--;
        return edad;
    },
    get menor() { return this.edad !== null && this.edad >= 15 && this.edad < 18; },
    get pasos() {
        if (this.rol === 'voluntario') return [
            { titulo: 'Sobre ti', campos: ['nombre', 'apellido', 'nacimiento', 'telefono', 'tutor', 'tutorCel'] },
            { titulo: 'Participación', campos: ['zona', 'disponibilidad'] },
            { titulo: 'Tu cuenta', campos: ['email', 'password', 'confirmar', 'acepto'] },
        ];
        if (this.rol === 'donador') return [
            { titulo: 'Quién dona', campos: ['tipo', 'nombre', 'apellido', 'curp', 'razon', 'rfc', 'representante', 'giro', 'grupo', 'telefono'] },
            { titulo: 'Tu cuenta', campos: ['email', 'password', 'confirmar', 'acepto'] },
        ];
        return [];
    },
    get reglas() {
        return [
            { texto: '8 caracteres o más', ok: this.datos.password.length >= 8 },
            { texto: 'Una mayúscula', ok: /[A-Z]/.test(this.datos.password) },
            { texto: 'Un número', ok: /\d/.test(this.datos.password) },
        ];
    },
    get fuerza() { return this.reglas.filter((regla) => regla.ok).length; },
    get err() {
        const errores = {};
        const agregar = (campo, mensaje) => { if (mensaje) errores[campo] = mensaje; };
        const requerido = (campo, mensaje) => {
            if (!String(this.datos[campo] ?? '').trim()) agregar(campo, mensaje);
        };

        if (this.rol === 'voluntario') {
            requerido('nombre', 'Escribe tu nombre.');
            requerido('apellido', 'Escribe tus apellidos.');
            if (!this.datos.nacimiento) agregar('nacimiento', 'Elige tu fecha de nacimiento.');
            else if (this.edad === null || this.edad < 0) agregar('nacimiento', 'La fecha no es válida.');
            else if (this.edad < 15) agregar('nacimiento', 'Para participar necesitas tener 15 años o más.');
            if (this.menor) {
                requerido('tutor', 'Escribe el nombre de tu mamá, papá o tutor.');
                if (!/^\d{10}$/.test(this.datos.tutorCel)) agregar('tutorCel', 'Escribe un celular de 10 dígitos.');
            }
            if (!['san_martin', 'tlaxcala', 'ambas'].includes(this.datos.zona)) agregar('zona', 'Elige tu sede.');
            if (!['fines_semana', 'entre_semana', 'bajo_demanda'].includes(this.datos.disponibilidad)) agregar('disponibilidad', 'Elige cuándo puedes participar.');
        }
        if (this.rol === 'donador') {
            if (!['fisica', 'moral', 'grupo'].includes(this.tipo)) agregar('tipo', 'Elige quién va a donar.');
            if (this.tipo === 'fisica') {
                requerido('nombre', 'Escribe tu nombre.');
                requerido('apellido', 'Escribe tus apellidos.');
                if (this.datos.curp && !/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/.test(this.datos.curp.toUpperCase())) agregar('curp', 'La CURP debe tener 18 caracteres válidos.');
            } else if (this.tipo === 'moral') {
                requerido('razon', 'Escribe la razón social.');
                requerido('representante', 'Escribe el nombre del representante.');
                if (this.datos.rfc && !/^[A-ZÑ&]{3}\d{6}[A-Z0-9]{3}$/.test(this.datos.rfc.toUpperCase())) agregar('rfc', 'El RFC debe tener 12 caracteres.');
            } else if (this.tipo === 'grupo') {
                requerido('grupo', 'Escribe el nombre del grupo.');
                requerido('representante', 'Escribe el nombre del representante.');
            }
        }

        if (this.rol) {
            if (!/^\d{10}$/.test(this.datos.telefono)) agregar('telefono', 'Escribe un celular de 10 dígitos.');
            if (!this.datos.email.trim()) agregar('email', 'Escribe tu correo.');
            else if (!regexEmail.test(this.datos.email.trim())) agregar('email', 'Revisa el formato: nombre@correo.com');
            if (this.datos.password.length < 8 || !/[A-Z]/.test(this.datos.password) || !/\d/.test(this.datos.password)) {
                agregar('password', 'La contraseña debe tener 8 caracteres, una mayúscula y un número.');
            }
            if (!this.datos.confirmar) agregar('confirmar', 'Repite tu contraseña.');
            else if (this.datos.confirmar !== this.datos.password) agregar('confirmar', 'Las contraseñas no coinciden.');
            if (!this.datos.acepto) agregar('acepto', 'Acepta el aviso de privacidad para continuar.');
        }

        return { ...errores, ...this.errores };
    },
    get pasoActual() { return this.pasos[this.paso]; },
    get iskiEstado() {
        if (this.enviado) return 'celebra';
        if (this.loading) return 'pensando';
        if ((this.foco === 'password' || this.foco === 'confirmar') && !this.show) return 'tapa';
        if (this.intento || this.codigoError) return 'error';
        if (this.rol && this.pasoActual && this.pasoActual.campos.some((campo) => this.tocados[campo] && !this.err[campo])) return 'contento';
        return 'saludo';
    },
    get iskiTexto() {
        if (this.iskiEstado === 'celebra') return this.rol === 'donador' ? '¡Gracias por sumarte!' : '¡Tu correo quedó confirmado!';
        if (this.iskiEstado === 'pensando') return this.verificando ? 'Revisando tu código…' : 'Enviando tu registro…';
        if (this.iskiEstado === 'tapa') return 'No miro la contraseña, lo prometo.';
        if (this.iskiEstado === 'error') return 'Revisa los campos marcados.';
        if (this.foco && ayudaIskiCuenta[this.foco]) return ayudaIskiCuenta[this.foco];
        if (this.verificando) return '¡Ya casi! Confirma tu correo.';
        return this.rol ? '¡Vamos! Son pocos pasos.' : '¿Cómo quieres sumarte?';
    },
    get mmss() { return `0:${String(Math.max(0, this.resta)).padStart(2, '0')}`; },

    elegir(rol) {
        this.rol = rol;
        this.paso = 0;
        this.intento = false;
    },
    editar(campo) { delete this.errores[campo]; },
    normalizar(campo) {
        if (['curp', 'rfc'].includes(campo)) this.datos[campo] = this.datos[campo].toUpperCase();
        if (['telefono', 'tutorCel'].includes(campo)) this.datos[campo] = this.datos[campo].replace(/\D/g, '').slice(0, 10);
        this.editar(campo);
    },
    enfocarError() {
        this.$nextTick(() => this.$root.querySelector('[aria-invalid="true"],.opciones--error input')?.focus());
    },
    siguiente() {
        if (!this.rol || !this.pasoActual || this.loading) return;
        const campos = this.pasoActual.campos;
        campos.forEach((campo) => { this.tocados[campo] = true; });
        const errores = campos.filter((campo) => this.err[campo]);
        if (errores.length) {
            this.intento = true;
            this.enfocarError();
            return;
        }
        this.intento = false;
        if (this.paso < this.pasos.length - 1) {
            this.paso++;
            this.$nextTick(() => this.$root.querySelector('.panel-paso:not([style*="display: none"]) input:not([type=radio]):not([type=checkbox])')?.focus());
            return;
        }
        this.datos.email = this.datos.email.trim().toLowerCase();
        this.loading = true;
        this.$refs.form.submit();
    },
    atras() {
        this.intento = false;
        if (this.paso > 0) this.paso--;
        else this.rol = null;
    },
    iniciarEspera(segundos) {
        clearInterval(this.timer);
        this.resta = Math.max(0, Number(segundos) || 0);
        if (!this.resta) return;
        this.timer = setInterval(() => {
            this.resta--;
            if (this.resta <= 0) clearInterval(this.timer);
        }, 1000);
    },
    verificar() {
        this.codigo = this.codigo.replace(/\D/g, '').slice(0, 6);
        if (this.codigo.length !== 6 || this.loading) {
            this.codigoError = this.codigo.length === 6 ? '' : 'Escribe los 6 dígitos.';
            return;
        }
        this.loading = true;
        this.$refs.formCodigo.submit();
    },
    reenviar() {
        if (this.loading || this.resta > 0 || this.enviosRestantes <= 0) return;
        this.loading = true;
        this.$refs.formReenviar.submit();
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

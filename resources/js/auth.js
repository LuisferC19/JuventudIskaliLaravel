import Alpine from 'alpinejs';

const root = document.documentElement;
const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
const savedTheme = (() => {
  try { return localStorage.getItem('iskali.tema'); } catch (_) { return null; }
})();
const initialTheme = savedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

root.classList.toggle('dark', initialTheme === 'dark');
root.dataset.theme = initialTheme;

Alpine.store('tema', {
  valor: initialTheme,
  alternar() {
    this.valor = this.valor === 'dark' ? 'light' : 'dark';
    root.classList.toggle('dark', this.valor === 'dark');
    root.dataset.theme = this.valor;
    try { localStorage.setItem('iskali.tema', this.valor); } catch (_) {}
  },
});

window.Alpine = Alpine;

document.addEventListener('alpine:init', () => {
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
        tipo: 'error', icono: '!', titulo: 'No pudimos iniciar sesión',
        texto: 'El correo o la contraseña no coinciden. Revisa que estén bien escritos.',
      };
      if (this.estado === 'bloqueada') return {
        tipo: 'bloqueada', icono: '!', titulo: 'Cuenta bloqueada',
        texto: 'Por seguridad bloqueamos la cuenta después de cinco intentos fallidos. Coordinación puede desbloquearla.',
      };
      if (this.estado === 'pausada') return {
        tipo: 'pausada', icono: '!', titulo: 'Acceso pausado por seguridad',
        texto: 'Hubo demasiados intentos desde este dispositivo. Inténtalo de nuevo después del tiempo indicado.',
      };
      if (this.estado === 'ok') return {
        tipo: 'ok', icono: '✓', titulo: 'Listo, bienvenido',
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
            ? 'Pide ayuda a Coordinación, te destraban.'
            : 'Casi. Revisa tus datos e inténtalo otra vez.';
      }
      return this.foco === 'email'
        ? 'Escribe el correo con el que te registraste.'
        : '¡Hola! Soy Iski.';
    },
    blur(campo) {
      this.touched[campo] = true;
      if (campo === 'password') this.caps = false;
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

  Alpine.data('cuentaForm', (config = {}) => ({
    paso: config.paso ?? 0,
    rol: config.rol ?? null,
    enviado: !!config.enviado,
    loading: false,
    show: false,
    showConfirm: false,
    caps: false,
    foco: null,
    intento: false,
    touched: {},
    data: {
      tipo_persona: config.tipo_persona ?? '',
      nombre: config.nombre ?? '',
      apellido: config.apellido ?? '',
      fecha_nacimiento: config.fecha_nacimiento ?? '',
      telefono_contacto: config.telefono_contacto ?? '',
      zona_asignada: config.zona_asignada ?? '',
      email: config.email ?? '',
      password: '',
      password_confirm: '',
      curp: config.curp ?? '',
      rfc: config.rfc ?? '',
      razon_social: config.razon_social ?? '',
      representante_legal: config.representante_legal ?? '',
      giro_comercial: config.giro_comercial ?? '',
      nombre_grupo: config.nombre_grupo ?? '',
      representante: config.representante ?? '',
      telefono: config.telefono ?? '',
    },
    hoy: new Date().toISOString().slice(0, 10),
    get pasos() {
      return this.rol === 'donador'
        ? ['Tu tipo', 'Contacto', 'Tu cuenta']
        : ['Sobre ti', 'Participación', 'Tu cuenta'];
    },
    elegir(rol) {
      this.rol = rol;
      this.paso = 0;
      this.intento = false;
      this.configurarPasos();
    },
    configurarPasos() {
      this.paso = 0;
    },

    get edad() {
      if (!this.data.fecha_nacimiento) return null;
      const nacimiento = new Date(this.data.fecha_nacimiento + 'T00:00:00');
      if (Number.isNaN(nacimiento.getTime())) return null;
      const hoy = new Date();
      let edad = hoy.getFullYear() - nacimiento.getFullYear();
      const mes = hoy.getMonth() - nacimiento.getMonth();
      if (mes < 0 || (mes === 0 && hoy.getDate() < nacimiento.getDate())) edad--;
      return edad;
    },
    get reglas() {
      const password = this.data.password;
      return [
        { id: 'len', txt: '8 caracteres o más', ok: password.length >= 8 },
        { id: 'may', txt: 'Una mayúscula', ok: /[A-Z]/.test(password) },
        { id: 'num', txt: 'Un número', ok: /\d/.test(password) },
      ];
    },
    get err() {
      const d = this.data;
      const errors = {};
      if (!d.nombre.trim()) errors.nombre = 'Escribe tu nombre.';
      if (!d.apellido.trim()) errors.apellido = 'Escribe tus apellidos.';
      if (!d.fecha_nacimiento) errors.fecha_nacimiento = 'Elige tu fecha de nacimiento.';
      else if (this.edad === null || this.edad < 15) errors.fecha_nacimiento = 'Para participar necesitas tener 15 años o más.';
      if (!d.zona_asignada) errors.zona_asignada = 'Elige tu sede.';
      if (!d.email.trim()) errors.email = 'Escribe tu correo.';
      else if (!regexEmail.test(d.email.trim())) errors.email = 'Revisa el formato: nombre@correo.com';
      if (this.reglas.some((rule) => !rule.ok)) errors.password = 'Tu contraseña debe cumplir las 3 reglas.';
      if (!d.password_confirm) errors.password_confirm = 'Repite tu contraseña.';
      else if (d.password_confirm !== d.password) errors.password_confirm = 'Las contraseñas no coinciden.';
      return errors;
    },
    get iskiEstado() {
      if (this.loading) return 'pensando';
      if (this.enviado) return 'celebra';
      if (this.foco === 'password' || this.foco === 'password_confirm') return 'tapa';
      if (this.intento && this.pasoErrores()) return 'error';
      if (this.paso === 0 && this.touched.nombre && this.touched.apellido) return 'contento';
      return 'saludo';
    },
    get iskiTexto() {
      if (this.enviado) return '¡Solicitud enviada! Te avisaremos pronto.';
      if (this.iskiEstado === 'pensando') return 'Enviando tu solicitud…';
      if (this.iskiEstado === 'tapa') return 'No miro la contraseña, lo prometo.';
      if (this.iskiEstado === 'error') return 'Revisa los campos marcados.';
      if (this.iskiEstado === 'contento') return '¡Tus datos se ven bien!';
      return '¡Vamos! Son pocos pasos.';
    },
    pasoErrores() {
      if (this.rol === 'donador') {
        if (this.paso === 0) {
          if (!this.data.tipo_persona) return true;
          if (this.data.tipo_persona === 'fisica') return !this.data.nombre || !this.data.apellido;
          if (this.data.tipo_persona === 'moral') return !this.data.razon_social;
          if (this.data.tipo_persona === 'grupo') return !this.data.nombre_grupo;
        }
        if (this.paso === 1) return false;
      }
      const names = this.paso === 0
        ? ['nombre', 'apellido', 'fecha_nacimiento']
        : this.paso === 1
          ? ['zona_asignada']
          : ['email', 'password', 'password_confirm'];
      return names.some((name) => !!this.err[name]);
    },
    siguiente() {
      this.intento = true;
      let names = [];
      if (this.rol === 'donador') {
        names = this.paso === 0
          ? ['tipo_persona']
          : this.paso === 1
            ? ['telefono']
            : ['email', 'password', 'password_confirm'];
      } else {
        names = this.paso === 0
          ? ['nombre', 'apellido', 'fecha_nacimiento']
          : this.paso === 1
            ? ['zona_asignada']
            : ['email', 'password', 'password_confirm'];
      }
      names.forEach((name) => { this.touched[name] = true; });
      if (names.some((name) => !!this.err[name])) {
        this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus());
        return;
      }
      this.intento = false;
      if (this.paso < 2) {
        this.paso++;
        this.$nextTick(() => this.$root.querySelector('.panel-paso:not([style*="display: none"]) input')?.focus());
      } else {
        this.loading = true;
        this.$refs.form.submit();
      }
    },
    atras() {
      this.intento = false;
      if (this.paso === 0) {
        this.rol = null;
        return;
      }
      if (this.paso > 0) this.paso--;
    },
    tocar(campo) { this.touched[campo] = true; },
    teclas(evento) {
      this.caps = !!(evento.getModifierState && evento.getModifierState('CapsLock'));
    },
  }));

  const pausaReenvio = 45;
  Alpine.data('recuperarForm', (config = {}) => ({
    paso: config.paso || 'solicitar',
    aviso: config.aviso || null,
    email: config.email || '',
    errores: { email: '', password: '', confirm: '', ...config.errores },
    password: '',
    confirm: '',
    show: false,
    showC: false,
    caps: false,
    touched: { email: false, password: false, confirm: false },
    foco: null,
    loading: false,
    resta: 0,
    timer: null,
    intento: false,
    pasos: ['Tu correo', 'Revisa tu bandeja', 'Nueva contraseña'],
    init() { if (this.paso === 'enviado') this.iniciarEspera(); },
    destroy() { clearInterval(this.timer); },
    get indice() { return { solicitar: 0, enviado: 1, nueva: 2 }[this.paso]; },
    get errEmail() {
      const value = this.email.trim();
      if (this.errores.email) return this.errores.email;
      if (!value) return 'Escribe tu correo.';
      if (value.length > 150) return 'El correo es demasiado largo.';
      if (!regexEmail.test(value)) return 'Revisa el formato: nombre@correo.com';
      return '';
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
      if (this.confirm !== this.password) return 'La confirmación no coincide con la contraseña.';
      return '';
    },
    get coincide() { return !!this.confirm && this.confirm === this.password; },
    get iskiEstado() {
      if (this.loading) return 'pensando';
      if (this.paso === 'solicitar' && this.aviso) return 'error';
      if (this.paso === 'nueva' && (this.errores.password || this.errores.confirm)) return 'error';
      if (this.paso === 'nueva' && this.foco && !(this.foco === 'password' ? this.show : this.showC)) return 'tapa';
      if (this.paso === 'nueva' && this.reglasOk && this.coincide) return 'contento';
      if (this.paso === 'enviado') return 'contento';
      if (this.paso === 'solicitar' && this.touched.email && !this.errEmail) return 'contento';
      return 'saludo';
    },
    get iskiTexto() {
      if (this.iskiEstado === 'pensando') return this.paso === 'nueva' ? 'Guardando tu nueva contraseña…' : 'Preparando tu enlace…';
      if (this.iskiEstado === 'tapa') return 'No miro nada, lo prometo.';
      if (this.iskiEstado === 'error') return this.aviso === 'limite' ? 'Vas muy rápido. Respira y prueba en un minuto.' : 'Ese enlace ya no sirve. Pide uno nuevo y listo.';
      if (this.iskiEstado === 'contento') {
        if (this.paso === 'enviado') return '¡Enviado! Revisa tu bandeja y el spam.';
        if (this.paso === 'nueva') return '¡Perfecta! Se ve segura.';
        return '¡Ese correo se ve bien!';
      }
      if (this.paso === 'nueva') return 'Elige una contraseña que sí recuerdes.';
      return this.foco === 'email' ? 'Escribe el correo con el que te registraste.' : 'Tranquilo, a todos nos pasa. Yo te ayudo.';
    },
    blur(campo) {
      this.touched[campo] = true;
      if (campo !== 'email') this.caps = false;
      if (this.foco === campo) this.foco = null;
    },
    editar(campo) { this.errores[campo] = ''; },
    teclas(evento) { this.caps = !!(evento.getModifierState && evento.getModifierState('CapsLock')); },
    enfocarError() { this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus()); },
    solicitar(reenvio = false) {
      if (this.loading) return;
      this.touched.email = true;
      if (this.errEmail) { this.enfocarError(); return; }
      this.email = this.email.trim().toLowerCase();
      this.loading = true;
      (reenvio ? this.$refs.formReenviar : this.$refs.formSolicitar).submit();
    },
    guardar() {
      if (this.loading) return;
      this.touched.password = this.touched.confirm = true;
      if (this.errPassword || this.errConfirm) { this.enfocarError(); return; }
      this.loading = true;
      this.$refs.formNueva.submit();
    },
    otroCorreo() {
      clearInterval(this.timer);
      this.aviso = null;
      this.paso = 'solicitar';
      this.$nextTick(() => document.getElementById('email')?.focus());
    },
    iniciarEspera() {
      clearInterval(this.timer);
      this.resta = pausaReenvio;
      this.timer = setInterval(() => {
        this.resta--;
        if (this.resta <= 0) clearInterval(this.timer);
      }, 1000);
    },
    get mmss() {
      return `${Math.floor(this.resta / 60)}:${String(this.resta % 60).padStart(2, '0')}`;
    },
    get anillo() { return Math.max(0, (this.resta / pausaReenvio) * 100); },
  }));
});

(function () {
  if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
  let frame = 0;
  document.addEventListener('pointermove', (event) => {
    cancelAnimationFrame(frame);
    frame = requestAnimationFrame(() => {
      const svg = document.querySelector('.iski-svg');
      if (!svg) return;
      const rect = svg.getBoundingClientRect();
      const dx = event.clientX - (rect.left + rect.width * 0.5);
      const dy = event.clientY - (rect.top + rect.height * 0.3);
      const distance = Math.hypot(dx, dy) || 1;
      const limit = Math.min(distance / 260, 1) * 7;
      svg.style.setProperty('--px', ((dx / distance) * limit).toFixed(1) + 'px');
      svg.style.setProperty('--py', ((dy / distance) * limit * 0.7).toFixed(1) + 'px');
    });
  });
})();

Alpine.start();

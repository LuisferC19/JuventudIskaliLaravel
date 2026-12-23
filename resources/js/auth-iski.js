import Alpine from 'alpinejs';

const root = document.documentElement;
const themeButton = document.querySelector('.iski-theme');

const savedTheme = (() => {
  try { return localStorage.getItem('iskali-tema'); } catch (_) { return null; }
})();
const initialTheme = savedTheme || (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
root.dataset.theme = initialTheme;

window.Alpine = Alpine;

const tema = Alpine.store('tema', {
  valor: initialTheme,
  alternar() {
    this.valor = this.valor === 'dark' ? 'light' : 'dark';
    root.dataset.theme = this.valor;
    try { localStorage.setItem('iskali-tema', this.valor); } catch (_) {}
  },
});

if (themeButton && !themeButton.hasAttribute('@click')) {
  themeButton.addEventListener('click', () => {
    tema.alternar();
    themeButton.setAttribute('aria-label', tema.valor === 'dark' ? 'Cambiar a modo claro' : 'Cambiar a modo oscuro');
  });
}

const mascot = document.querySelector('.iski-mascot');
const setMascot = (state) => {
  mascot?.classList.remove('is-happy', 'is-worried');
  if (state) mascot?.classList.add(state);
};

const email = document.getElementById('email');
const password = document.getElementById('password');
const passwordConfirm = document.getElementById('password_confirm');
const passwordToggle = document.querySelector('.iski-password-toggle');
const caps = document.querySelector('.iski-caps');
const form = document.querySelector('.iski-form');
const submit = document.querySelector('.iski-submit');

email?.addEventListener('focus', () => setMascot('is-happy'));
email?.addEventListener('blur', () => setMascot());
password?.addEventListener('focus', () => setMascot('is-worried'));
password?.addEventListener('blur', () => setMascot());

passwordToggle?.addEventListener('click', () => {
  if (!password) return;
  const visible = password.type === 'text';
  password.type = visible ? 'password' : 'text';
  passwordToggle.textContent = visible ? 'Mostrar' : 'Ocultar';
  passwordToggle.setAttribute('aria-label', visible ? 'Mostrar contraseña' : 'Ocultar contraseña');
});

document.addEventListener('keydown', (event) => {
  if (event.key === 'CapsLock') {
    caps?.classList.toggle('is-visible', event.getModifierState('CapsLock'));
  }
});

form?.addEventListener('submit', (event) => {
  if (passwordConfirm && password && password.value !== passwordConfirm.value) {
    event.preventDefault();
    passwordConfirm.setAttribute('aria-invalid', 'true');
    passwordConfirm.focus();
    return;
  }
  if (submit) {
    submit.disabled = true;
    submit.textContent = 'Enviando...';
  }
});

window.addEventListener('pageshow', () => {
  if (submit) {
    submit.disabled = false;
    submit.textContent = submit.dataset.label || 'Iniciar sesión';
  }
});

const pausaReenvio = 45;
const regexEmail = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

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

  init() {
    if (this.paso === 'enviado') this.iniciarEspera();
  },

  destroy() {
    clearInterval(this.timer);
  },

  get indice() {
    return { solicitar: 0, enviado: 1, nueva: 2 }[this.paso];
  },

  get errEmail() {
    const valor = this.email.trim();
    if (this.errores.email) return this.errores.email;
    if (!valor) return 'Escribe tu correo.';
    if (valor.length > 150) return 'El correo es demasiado largo.';
    if (!regexEmail.test(valor)) return 'Revisa el formato: nombre@correo.com';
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

  get reglasOk() {
    return this.reglas.every((regla) => regla.ok);
  },

  get fuerza() {
    if (!this.password) return 0;
    let fuerza = this.reglas.filter((regla) => regla.ok).length;
    if (this.reglasOk && (this.password.length >= 12 || /[^A-Za-z0-9]/.test(this.password))) fuerza++;
    return fuerza;
  },

  get fuerzaTxt() {
    return ['', 'Muy débil', 'Casi', 'Buena', 'Excelente'][this.fuerza];
  },

  get errPassword() {
    if (this.errores.password) return this.errores.password;
    if (!this.password) return 'La nueva contraseña es obligatoria.';
    if (this.password.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
    if (!/[A-Z]/.test(this.password) || !/\d/.test(this.password)) {
      return 'La contraseña debe incluir una mayúscula y un número.';
    }
    return '';
  },

  get errConfirm() {
    if (this.errores.confirm) return this.errores.confirm;
    if (!this.confirm) return 'Confirma la nueva contraseña.';
    if (this.confirm !== this.password) return 'La confirmación no coincide con la contraseña.';
    return '';
  },

  get coincide() {
    return !!this.confirm && this.confirm === this.password;
  },

  get iskiEstado() {
    if (this.loading) return 'pensando';
    if (this.paso === 'solicitar' && this.aviso) return 'error';
    if (this.paso === 'nueva' && (this.errores.password || this.errores.confirm)) return 'error';
    if (this.paso === 'enviado') return 'contento';
    if (this.paso === 'nueva' && this.foco && !(this.foco === 'password' ? this.show : this.showC)) return 'tapa';
    if (this.paso === 'nueva' && this.reglasOk && this.coincide) return 'contento';
    if (this.paso === 'solicitar' && this.touched.email && !this.errEmail) return 'contento';
    return 'saludo';
  },

  get iskiTexto() {
    if (this.iskiEstado === 'pensando') {
      return this.paso === 'nueva' ? 'Guardando tu nueva contraseña…' : 'Preparando tu enlace…';
    }
    if (this.iskiEstado === 'tapa') return 'No miro nada, lo prometo.';
    if (this.iskiEstado === 'error') {
      return this.aviso === 'limite'
        ? 'Vas muy rápido. Respira y prueba en un minuto.'
        : 'Ese enlace ya no sirve. Pide uno nuevo y listo.';
    }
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

  editar(campo) {
    this.errores[campo] = '';
  },

  teclas(evento) {
    this.caps = !!(evento.getModifierState && evento.getModifierState('CapsLock'));
  },

  enfocarError() {
    this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus());
  },

  solicitar(reenvio = false) {
    if (this.loading) return;
    this.touched.email = true;
    if (this.errEmail) {
      this.enfocarError();
      return;
    }
    this.email = this.email.trim().toLowerCase();
    this.loading = true;
    const formulario = reenvio ? this.$refs.formReenviar : this.$refs.formSolicitar;
    formulario.submit();
  },

  guardar() {
    if (this.loading) return;
    this.touched.password = this.touched.confirm = true;
    if (this.errPassword || this.errConfirm) {
      this.enfocarError();
      return;
    }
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

  get anillo() {
    return (this.resta / pausaReenvio) * 100;
  },

  get mmss() {
    return `0:${String(Math.max(this.resta, 0)).padStart(2, '0')}`;
  },
}));

Alpine.start();

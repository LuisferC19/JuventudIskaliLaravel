/* =====================================================================
   JUVENTUD ISKALI · LOGIN · login-comun.js  (Alpine.js 3)
   Componentes: loginForm() y registroForm()

   En Laravel:
     npm i alpinejs
     resources/js/login.js -> import Alpine from 'alpinejs'; (copiar estos componentes) ; Alpine.start()
   Con backend real: loginForm({ demo:false, estado:'error'|'bloqueada'|'pausada'|null, usados: N })
   El servidor SIEMPRE vuelve a validar y manda el bloqueo; esto solo mejora la experiencia.
   ===================================================================== */
document.addEventListener('alpine:init', () => {
  const pausa = ms => new Promise(r => setTimeout(r, ms));
  const REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;

  /* ------------------------------ TEMA (claro / oscuro) ------------------------------ */
  Alpine.store('tema', {
    valor: document.documentElement.dataset.theme || 'light',
    alternar() {
      this.valor = this.valor === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = this.valor;
      try { localStorage.setItem('iskali-tema', this.valor); } catch (e) {}
    },
  });

  /* ------------------------------ LOGIN ------------------------------ */
  Alpine.data('loginForm', (cfg = {}) => ({
    max: cfg.max ?? 5,
    demo: cfg.demo ?? false,
    claveDemo: 'Iskali2026!',        // solo maqueta
    email: '', password: '',
    show: false, caps: false,
    touched: { email: false, password: false },
    foco: null, loading: false,
    estado: cfg.estado ?? null,      // null | error | bloqueada | pausada | ok
    usados: cfg.usados ?? 0,

    get restantes() { return Math.max(0, this.max - this.usados); },
    get bloqueado() { return this.estado === 'bloqueada' || this.estado === 'pausada'; },

    get errEmail() {
      const v = this.email.trim();
      if (!v) return 'Escribe tu correo.';
      if (v.length > 150) return 'El correo es demasiado largo.';
      if (!REGEX_EMAIL.test(v)) return 'Revisa el formato: nombre@correo.com';
      return '';
    },
    get errPassword() { return this.password ? '' : 'Escribe tu contraseña.'; },

    get aviso() {
      switch (this.estado) {
        case 'error': return { tipo: 'error', icono: '!', titulo: 'No pudimos iniciar sesión',
          texto: 'El correo o la contraseña no coinciden. Revisa que estén bien escritos.' };
        case 'bloqueada': return { tipo: 'bloqueada', icono: '!', titulo: 'Cuenta bloqueada',
          texto: 'Por seguridad bloqueamos la cuenta después de ' + this.max + ' intentos fallidos. La Directiva puede desbloquearla.' };
        case 'pausada': return { tipo: 'pausada', icono: '!', titulo: 'Acceso en pausa',
          texto: 'Hubo demasiados intentos desde este dispositivo. Inténtalo de nuevo en 15 minutos o escríbenos.' };
        case 'ok': return { tipo: 'ok', icono: '✓', titulo: 'Listo, bienvenido',
          texto: 'Entrando a tu panel…' };
      }
      return null;
    },

    /* Iski reacciona al formulario */
    forzado: null,                       // solo maqueta: forzar un estado para verlo
    get iskiEstado() {
      if (this.forzado) return this.forzado;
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
          return this.bloqueado ? 'Escríbenos y revisamos tu cuenta.' : 'Casi. Revisa tus datos e inténtalo otra vez.';
      }
      return this.foco === 'email' ? 'Escribe el correo con el que te registraste.' : '¡Hola! Soy Iski.';
    },

    blur(c) { this.touched[c] = true; if (c === 'password') this.caps = false; },
    teclas(e) { this.caps = !!(e.getModifierState && e.getModifierState('CapsLock')); },

    async enviar() {
      if (this.loading || this.bloqueado) return;
      this.touched.email = this.touched.password = true;
      if (this.errEmail || this.errPassword) {
        this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus());
        return;
      }
      this.email = this.email.trim().toLowerCase();
      this.loading = true;
      if (!this.demo) { this.$refs.form.submit(); return; }   // Laravel: POST real
      await pausa(900);
      this.loading = false;
      if (this.password === this.claveDemo) {
        this.estado = 'ok';
        const DESTINO = { 'sistemas@iskali.test':'superadmin', 'presidenta@iskali.test':'directiva', 'tesoreria@iskali.test':'tesoreria', 'coordinacion@iskali.test':'coordinador', 'donador@ejemplo.test':'donador', 'luis@ejemplo.test':'voluntario/inicio/menor' };
        await pausa(900); window.irA('panel.html#' + (DESTINO[this.email] || 'voluntario')); return; }
      this.usados++;
      this.estado = this.usados >= this.max ? 'bloqueada' : 'error';
    },

    /* solo maqueta */
    simular(modo) {
      this.loading = false;
      if (modo === 'error') { this.usados = Math.min(this.usados + 1, this.max - 1); this.estado = 'error'; }
      else if (modo === 'bloqueada') { this.usados = this.max; this.estado = 'bloqueada'; }
      else if (modo === 'pausada') { this.estado = 'pausada'; }
      else if (modo === 'ok') { this.estado = 'ok'; }
      else { this.estado = null; this.usados = 0; this.email = this.password = ''; this.touched = { email: false, password: false }; }
    },
  }));

  /* ----------------------------- REGISTRO ----------------------------- */
  Alpine.data('registroForm', () => ({
    paso: 1, enviado: false, loading: false, show: false,
    hoy: new Date().toISOString().slice(0, 10),
    d: { nombre: '', apellido: '', nacimiento: '', zona: '', tutor: '', tutorCel: '', email: '', password: '', confirmar: '', acepto: false },
    t: {},
    camposPaso: {
      1: ['nombre', 'apellido', 'nacimiento', 'zona', 'tutor', 'tutorCel'],
      2: ['email', 'password', 'confirmar', 'acepto'],
    },

    tocar(c) { this.t[c] = true; },

    get edad() {
      if (!this.d.nacimiento) return null;
      const n = new Date(this.d.nacimiento + 'T00:00:00');
      if (isNaN(n)) return null;
      const h = new Date();
      let e = h.getFullYear() - n.getFullYear();
      const m = h.getMonth() - n.getMonth();
      if (m < 0 || (m === 0 && h.getDate() < n.getDate())) e--;
      return e;
    },
    get menor() { return this.edad !== null && this.edad >= 15 && this.edad < 18; },

    get reglas() {
      const p = this.d.password;
      return [
        { t: '8 caracteres o más', ok: p.length >= 8 },
        { t: 'Una mayúscula', ok: /[A-Z]/.test(p) },
        { t: 'Un número', ok: /\d/.test(p) },
      ];
    },

    get err() {
      const d = this.d, e = {};
      if (!d.nombre.trim()) e.nombre = 'Escribe tu nombre.';
      if (!d.apellido.trim()) e.apellido = 'Escribe tus apellidos.';
      if (!d.nacimiento) e.nacimiento = 'Elige tu fecha de nacimiento.';
      else if (this.edad === null || this.edad < 0 || this.edad > 100) e.nacimiento = 'La fecha no es válida.';
      else if (this.edad < 15) e.nacimiento = 'Para participar necesitas tener 15 años o más.';
      if (!d.zona) e.zona = 'Elige tu sede.';
      if (this.menor) {
        if (!d.tutor.trim()) e.tutor = 'Escribe el nombre de tu mamá, papá o tutor.';
        if (!/^\d{10}$/.test(d.tutorCel.replace(/\D/g, ''))) e.tutorCel = 'Escribe un celular de 10 dígitos.';
      }
      const mail = d.email.trim();
      if (!mail) e.email = 'Escribe tu correo.';
      else if (!REGEX_EMAIL.test(mail)) e.email = 'Revisa el formato: nombre@correo.com';
      if (this.reglas.some(r => !r.ok)) e.password = 'Tu contraseña debe cumplir las 3 reglas.';
      if (!d.confirmar) e.confirmar = 'Repite tu contraseña.';
      else if (d.confirmar !== d.password) e.confirmar = 'Las contraseñas no coinciden.';
      if (!d.acepto) e.acepto = 'Acepta el aviso de privacidad para continuar.';
      return e;
    },

    pasoValido(p) { return !this.camposPaso[p].some(c => this.err[c]); },
    enfocarError() { this.$nextTick(() => this.$root.querySelector('.campo--error input, .zonas--error input')?.focus()); },

    siguiente() {
      this.camposPaso[1].forEach(c => (this.t[c] = true));
      if (this.pasoValido(1)) { this.paso = 2; this.$nextTick(() => this.$refs.email?.focus()); }
      else this.enfocarError();
    },
    atras() { this.paso = 1; },

    async enviar() {
      if (this.loading) return;
      this.camposPaso[2].forEach(c => (this.t[c] = true));
      if (!this.pasoValido(2)) { this.enfocarError(); return; }
      this.loading = true;
      await pausa(1000);                 // Laravel: this.$refs.form.submit()
      this.loading = false;
      this.enviado = true;
    },
  }));
});


/* Iski sigue el cursor con la mirada (se desactiva con "reducir movimiento") */
(function () {
  var s = document.querySelector('.iski-svg');
  if (!s || (window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches)) return;
  var raf = 0;
  document.addEventListener('pointermove', function (e) {
    cancelAnimationFrame(raf);
    raf = requestAnimationFrame(function () {
      var r = s.getBoundingClientRect();
      var dx = e.clientX - (r.left + r.width * 0.5);
      var dy = e.clientY - (r.top + r.height * 0.3);
      var d = Math.hypot(dx, dy) || 1;
      var k = Math.min(d / 260, 1) * 7;
      s.style.setProperty('--px', ((dx / d) * k).toFixed(1) + 'px');
      s.style.setProperty('--py', ((dy / d) * k * 0.7).toFixed(1) + 'px');
    });
  });
})();

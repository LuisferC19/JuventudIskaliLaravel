/* =====================================================================
   JUVENTUD ISKALI · RECUPERAR CONTRASEÑA · recuperar.js  (Alpine.js 3)
   Componente: recuperarForm()

   Páginas reales en Laravel (2):
     1) GET  /recuperar-password            -> paso 'solicitar' (+ 'enviado' cuando viene session('success'))
     2) GET  /recuperar-password/{token}    -> paso 'nueva'
   Con backend real:  recuperarForm({ demo:false, paso:'solicitar'|'enviado'|'nueva', aviso:null|'token'|'limite', email:'{{ old("email") }}' })
   - El servidor SIEMPRE valida; esto solo mejora la experiencia.
   - El mensaje de "enviado" es genérico a propósito: no revela si el correo existe.
   ===================================================================== */
document.addEventListener('alpine:init', () => {
  const pausa = ms => new Promise(r => setTimeout(r, ms));
  const REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const ESPERA = 60;                       // segundos antes de reenviar (máximo 3 envíos por hora)

  Alpine.data('recuperarForm', (cfg = {}) => ({
    demo: cfg.demo ?? false,
    paso: cfg.paso ?? 'solicitar',        // solicitar | enviado | nueva | listo
    aviso: cfg.aviso ?? null,             // null | token | limite   (errores que llegan del servidor)
    email: cfg.email ?? '',
    enviadoA: cfg.email ?? '',
    password: '', confirm: '',
    show: false, showC: false, caps: false,
    touched: { email: false, password: false, confirm: false },
    foco: null, loading: false,
    resta: 0, timer: null,
    intento: false,                        // true tras un envío fallido: sacude los campos con error
    forzado: null,                         // solo maqueta

    init() {
      if (this.paso === 'enviado') this.iniciarEspera();
      this.$watch('paso', () => { this.aviso = this.paso === 'solicitar' ? this.aviso : null; });
    },

    /* ---------- pasos del indicador ---------- */
    pasos: ['Tu correo', 'Tu código', 'Nueva contraseña'],
    codigo: '', errCodigo: '', intentos: 0, envios: 0, correos: false,
    async verificar() {
      if (this.loading) return;
      if (this.codigo.length !== 6) { this.errCodigo = 'Escribe los 6 dígitos.'; return; }
      this.loading = true; await pausa(700); this.loading = false;
      if (this.codigo === '482913') { this.paso = 'nueva'; return; }
      this.intentos++; this.codigo = '';
      if (this.intentos >= 5) { this.paso = 'solicitar'; this.aviso = 'token'; return; }
      this.errCodigo = 'El código no coincide. Te quedan ' + (5 - this.intentos) + ' intentos.';
    },
    get indice() { return { solicitar: 0, enviado: 1, nueva: 2, listo: 3 }[this.paso]; },

    /* ---------- correo ---------- */
    get errEmail() {
      const v = this.email.trim();
      if (!v) return 'Escribe tu correo.';
      if (v.length > 150) return 'El correo es demasiado largo.';
      if (!REGEX_EMAIL.test(v)) return 'Revisa el formato: nombre@correo.com';
      return '';
    },
    get correoOculto() {                    // t***@correo.com  (se muestra al confirmar el envío)
      const [u, d] = (this.enviadoA || '').split('@');
      return u && d ? u.slice(0, 1) + '•'.repeat(Math.max(2, Math.min(u.length - 1, 6))) + '@' + d : '';
    },

    /* ---------- contraseña (reglas = RestablecerContrasenaRequest) ---------- */
    get reglas() {
      const p = this.password;
      return [
        { id: 'len', txt: '8 o más caracteres', ok: p.length >= 8 },
        { id: 'may', txt: 'Una mayúscula', ok: /[A-Z]/.test(p) },
        { id: 'num', txt: 'Un número', ok: /\d/.test(p) },
      ];
    },
    get reglasOk() { return this.reglas.every(r => r.ok); },
    get fuerza() {                          // 0..4 (las 3 reglas + un extra por longitud/símbolo)
      if (!this.password) return 0;
      let n = this.reglas.filter(r => r.ok).length;
      if (this.reglasOk && (this.password.length >= 12 || /[^A-Za-z0-9]/.test(this.password))) n++;
      return n;
    },
    get fuerzaTxt() { return ['', 'Muy débil', 'Casi', 'Buena', 'Excelente'][this.fuerza]; },
    get errPassword() {
      if (!this.password) return 'La nueva contraseña es obligatoria.';
      if (this.password.length < 8) return 'La contraseña debe tener al menos 8 caracteres.';
      if (!/[A-Z]/.test(this.password) || !/\d/.test(this.password)) return 'La contraseña debe incluir una mayúscula y un número.';
      return '';
    },
    get errConfirm() {
      if (!this.confirm) return 'Confirma la nueva contraseña.';
      if (this.confirm !== this.password) return 'La confirmación no coincide con la contraseña.';
      return '';
    },
    get coincide() { return !!this.confirm && this.confirm === this.password; },

    /* ---------- Iski ---------- */
    get iskiEstado() {
      if (this.forzado) return this.forzado;
      if (this.paso === 'listo') return 'celebra';
      if (this.loading) return 'pensando';
      if (this.paso === 'nueva' && this.foco && !(this.foco === 'password' ? this.show : this.showC)) return 'tapa';
      if (this.paso === 'solicitar' && this.aviso) return 'error';
      if (this.paso === 'enviado') return 'contento';
      if (this.paso === 'nueva' && this.reglasOk && this.coincide) return 'contento';
      if (this.paso === 'solicitar' && this.touched.email && !this.errEmail) return 'contento';
      return 'saludo';
    },
    get iskiTexto() {
      switch (this.iskiEstado) {
        case 'celebra': return '¡Lo lograste! Ya puedes entrar.';
        case 'pensando': return this.paso === 'nueva' ? 'Guardando tu nueva contraseña…' : 'Preparando tu código…';
        case 'tapa': return 'No miro nada, lo prometo.';
        case 'error': return this.aviso === 'limite' ? 'Vas muy rápido. Respira y prueba en un minuto.' : 'Ese código ya no sirve. Pide uno nuevo y listo.';
        case 'contento':
          if (this.paso === 'enviado') return '¡Enviado! Revisa tu bandeja y el spam.';
          if (this.paso === 'nueva') return '¡Perfecta! Se ve segura.';
          return '¡Ese correo se ve bien!';
      }
      if (this.paso === 'nueva') return 'Elige una contraseña que sí recuerdes.';
      return this.foco === 'email' ? 'Escribe el correo con el que te registraste.' : 'Tranquilo, a todos nos pasa. Yo te ayudo.';
    },

    /* ---------- acciones ---------- */
    blur(c) { this.touched[c] = true; if (c !== 'email') this.caps = false; if (this.foco === c) this.foco = null; },
    teclas(e) { this.caps = !!(e.getModifierState && e.getModifierState('CapsLock')); },
    enfocarError() { this.$nextTick(() => this.$root.querySelector('.campo--error input')?.focus()); },

    async solicitar(reenvio = false) {
      if (this.loading) return;
      this.touched.email = true;
      if (this.errEmail) { this.enfocarError(); return; }
      this.email = this.email.trim().toLowerCase();
      if (this.envios >= 3) { this.paso = 'solicitar'; this.aviso = 'limite'; return; }
      this.loading = true;
      if (!this.demo) { this.$refs.formSolicitar.submit(); return; }     // Laravel: POST real
      await pausa(1100);
      this.loading = false;
      this.aviso = null;
      this.enviadoA = this.email;
      this.envios++; this.intentos = 0; this.codigo = this.errCodigo = '';
      this.paso = 'enviado';
      this.iniciarEspera();
      if (reenvio) this.toast('Te enviamos otro código.');
    },
    async guardar() {
      if (this.loading) return;
      this.touched.password = this.touched.confirm = true;
      if (this.errPassword || this.errConfirm) { this.enfocarError(); return; }
      this.loading = true;
      if (!this.demo) { this.$refs.formNueva.submit(); return; }          // Laravel: POST real
      await pausa(1200);
      this.loading = false;
      this.paso = 'listo';
    },
    otroCorreo() { clearInterval(this.timer); this.paso = 'solicitar'; this.$nextTick(() => document.getElementById('email')?.focus()); },

    /* ---------- reenvío con cuenta atrás ---------- */
    iniciarEspera() {
      clearInterval(this.timer);
      this.resta = ESPERA;
      this.timer = setInterval(() => { this.resta--; if (this.resta <= 0) clearInterval(this.timer); }, 1000);
    },
    get anillo() { return (this.resta / ESPERA) * 100; },
    get mmss() { return '0:' + String(Math.max(this.resta, 0)).padStart(2, '0'); },

    /* ---------- aviso flotante ---------- */
    mensaje: '', mTimer: null,
    toast(t) { this.mensaje = t; clearTimeout(this.mTimer); this.mTimer = setTimeout(() => this.mensaje = '', 2800); },

    /* ---------- solo maqueta ---------- */
    ir(p, aviso = null) {
      clearInterval(this.timer);
      this.loading = false; this.forzado = null; this.aviso = aviso;
      if (p === 'solicitar') { this.touched.email = false; }
      if (p === 'enviado') { this.enviadoA = this.enviadoA || 'tu.correo@ejemplo.org'; this.iniciarEspera(); }
      if (p === 'nueva') { this.password = this.confirm = ''; this.touched.password = this.touched.confirm = false; this.show = this.showC = false; }
      this.paso = p;
    },
  }));
});

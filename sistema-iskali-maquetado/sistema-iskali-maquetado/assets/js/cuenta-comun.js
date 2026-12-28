/* =====================================================================
   JUVENTUD ISKALI · CREAR CUENTA · cuenta-comun.js  (Alpine.js 3)
   Un solo componente para los dos caminos:
     - voluntario  (RF015: queda PENDIENTE hasta que la Directiva lo apruebe)
     - donador     (persona física, empresa o grupo; 100% en especie)
   Los campos salen de las tablas: usuarios, voluntarios, donadores,
   donadores_fisicos, donadores_morales y donadores_grupos.
   En Laravel: el servidor SIEMPRE vuelve a validar; esto solo mejora la experiencia.
   ===================================================================== */
document.addEventListener('alpine:init', () => {
  const pausa = ms => new Promise(r => setTimeout(r, ms));
  const REGEX_EMAIL = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/;
  const REGEX_CURP = /^[A-Z]{4}\d{6}[HM][A-Z]{2}[B-DF-HJ-NP-TV-Z]{3}[A-Z0-9]\d$/;
  const REGEX_RFC_MORAL = /^[A-ZÑ&]{3}\d{6}[A-Z0-9]{3}$/;

  Alpine.store('tema', {
    valor: document.documentElement.dataset.theme || 'light',
    alternar() {
      this.valor = this.valor === 'dark' ? 'light' : 'dark';
      document.documentElement.dataset.theme = this.valor;
      try { localStorage.setItem('iskali-tema', this.valor); } catch (e) {}
    },
  });

  /* opciones de los selectores: [valor_en_BD, texto] */
  const OPC = {
    rol: [['voluntario', 'Quiero ser voluntaria o voluntario'], ['donador', 'Quiero donar']],
    tipo: [['fisica', 'Persona'], ['moral', 'Empresa'], ['grupo', 'Grupo u organización']],
    zona: [['san_martin', 'San Martín Texmelucan'], ['tlaxcala', 'Tlaxcala'], ['ambas', 'En ambas sedes']],
    disponibilidad: [['fines_semana', 'Fines de semana'], ['entre_semana', 'Entre semana'], ['bajo_demanda', 'Cuando me necesiten']],
  };

  /* textos por campo: l = etiqueta, p = pregunta (modo conversación), ayuda = texto de apoyo */
  const META = {
    rol: { l: 'Tipo de cuenta', p: '¿Cómo quieres sumarte?' },
    tipo: { l: 'Tipo de donador', p: '¿Quién va a donar?' },
    nombre: { l: 'Nombre', p: '¿Cómo te llamas?', ph: 'Tu nombre', ac: 'given-name' },
    apellido: { l: 'Apellidos', p: '¿Y tus apellidos?', ph: 'Tus apellidos', ac: 'family-name' },
    nacimiento: { l: 'Fecha de nacimiento', p: '¿Cuál es tu fecha de nacimiento?', t: 'date', ac: 'bday', ayuda: 'Necesitas tener 15 años o más.' },
    telefono: { l: 'Celular', p: '¿A qué celular te escribimos?', t: 'tel', ph: '10 dígitos', ac: 'tel-national', mode: 'numeric', ayuda: 'Solo lo usamos para contactarte.' },
    tutor: { l: 'Nombre del tutor', p: 'Como tienes menos de 18 años, necesitamos los datos de tu mamá, papá o tutor. ¿Cómo se llama?', ph: 'Nombre completo' },
    tutorCel: { l: 'Celular del tutor', p: '¿Y cuál es su celular?', t: 'tel', ph: '10 dígitos', mode: 'numeric' },
    zona: { l: 'Sede donde quieres participar', p: '¿En qué sede quieres participar?' },
    disponibilidad: { l: 'Disponibilidad', p: '¿Cuándo puedes participar?' },
    curp: { l: 'CURP', p: '¿Quieres darnos tu CURP? Es opcional.', ph: '18 caracteres', ayuda: 'Puedes dejarla vacía.' },
    razon: { l: 'Razón social', p: '¿Cuál es la razón social de la empresa?', ph: 'Como aparece en su RFC' },
    rfc: { l: 'RFC', p: '¿Cuál es su RFC? Es opcional.', ph: '12 caracteres', ayuda: 'Puedes dejarlo vacío.' },
    representante: { l: 'Nombre del representante', p: '¿Quién es la persona representante?', ph: 'Nombre completo' },
    giro: { l: 'Giro comercial', p: '¿A qué se dedica? Es opcional.', ph: 'Ej. panadería, abarrotes…' },
    grupo: { l: 'Nombre del grupo', p: '¿Cómo se llama el grupo u organización?', ph: 'Nombre del grupo' },
    email: { l: 'Correo electrónico', p: '¿Cuál es tu correo?', t: 'email', ph: 'nombre@correo.com', ac: 'email', mode: 'email' },
    password: { l: 'Contraseña', p: 'Crea una contraseña.', ac: 'new-password' },
    confirmar: { l: 'Repite tu contraseña', p: 'Escríbela otra vez para estar seguros.', ac: 'new-password' },
    acepto: { l: 'Aviso de privacidad', p: 'Último paso: el aviso de privacidad.' },
  };

  /* lo que dice Iski cuando enfocas un campo */
  const AYUDA_IA = {
    nombre: '¿Cómo te llamas?', apellido: 'Tus apellidos, completos.',
    nacimiento: 'Necesitas tener 15 años o más.', telefono: 'Solo lo usamos para contactarte.',
    tutor: 'Pide ayuda a tu mamá, papá o tutor.', tutorCel: 'Su celular, por si hay que avisarles algo.',
    curp: 'La CURP es opcional.', razon: 'Como aparece en su RFC.', rfc: 'Es opcional. Son 12 caracteres.',
    representante: '¿Quién los representa?', grupo: '¿Cómo se llama tu grupo?',
    email: 'Aquí te avisaremos cuando tu cuenta esté lista.',
  };

  Alpine.data('cuentaForm', (cfg = {}) => ({
    conv: cfg.conv ?? false,            // true = modo conversación (opción C)
    rol: cfg.rol ?? null,               // voluntario | donador
    tipo: 'fisica',                     // tipo de donador: fisica | moral | grupo
    paso: 0, q: 0,
    enviado: false, loading: false, show: false, foco: null, intento: false,
    hoy: new Date().toISOString().slice(0, 10),
    opc: OPC, m: META,
    d: {
      nombre: '', apellido: '', nacimiento: '', telefono: '', tutor: '', tutorCel: '',
      zona: '', disponibilidad: '',
      curp: '', razon: '', rfc: '', representante: '', giro: '', grupo: '',
      email: '', password: '', confirmar: '', acepto: false,
    },
    t: {},

    raiz: null,
    init() { this.raiz = this.$el; const t = window.parametro('tipo'); if (t === 'voluntario' || t === 'donador') this.elegir(t); },
    verificando: false, codigo: '', errCodigo: '', intentos: 0, envios: 1, resta: 0, reloj: null,
    esperar() { clearInterval(this.reloj); this.resta = 60; this.reloj = setInterval(() => { if (--this.resta <= 0) clearInterval(this.reloj); }, 1000); },
    reenviar() { this.envios++; this.intentos = 0; this.codigo = this.errCodigo = ''; this.esperar(); },
    async verificar() {
      if (this.codigo.length !== 6) { this.errCodigo = 'Escribe los 6 dígitos.'; return; }
      this.loading = true; await pausa(700); this.loading = false;
      if (this.codigo === '482913') { this.verificando = false; this.enviado = true; return; }
      this.intentos++; this.codigo = '';
      this.errCodigo = this.intentos >= 5 ? 'Se agotaron los intentos. Pide otro código.' : 'El código no coincide. Te quedan ' + (5 - this.intentos) + ' intentos.';
    },
    tocar(c) { this.t[c] = true; },
    elegir(rol) {
      if (this.rol !== rol) { this.rol = rol; this.paso = 0; this.t = {}; }
      this.intento = false;
    },

    /* ---------- datos derivados ---------- */
    get edad() {
      if (!this.d.nacimiento) return null;
      const n = new Date(this.d.nacimiento + 'T00:00:00');
      if (isNaN(n)) return null;
      const h = new Date();
      let e = h.getFullYear() - n.getFullYear();
      const mm = h.getMonth() - n.getMonth();
      if (mm < 0 || (mm === 0 && h.getDate() < n.getDate())) e--;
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

    /* ---------- pasos según el camino elegido ---------- */
    get pasos() {
      const cuenta = { id: 'cuenta', titulo: 'Tu cuenta', campos: ['email', 'password', 'confirmar', 'acepto'] };
      if (this.rol === 'voluntario') return [
        { id: 'datos', titulo: 'Sobre ti', campos: ['nombre', 'apellido', 'nacimiento', 'telefono', 'tutor', 'tutorCel'] },
        { id: 'part', titulo: 'Participación', campos: ['zona', 'disponibilidad'] },
        cuenta,
      ];
      if (this.rol === 'donador') {
        const datos = { fisica: ['nombre', 'apellido', 'curp'], moral: ['razon', 'rfc', 'representante', 'giro'], grupo: ['grupo', 'representante'] }[this.tipo];
        return [{ id: 'datos', titulo: 'Quién dona', campos: datos.concat(['telefono']) }, cuenta];
      }
      return [];
    },
    get pasoActual() { return this.pasos[this.paso]; },
    get total() { return this.pasos.length; },
    visible(c) { return (c === 'tutor' || c === 'tutorCel') ? this.menor : true; },

    /* ---------- validación ---------- */
    get err() {
      const d = this.d, e = {};
      const vol = this.rol === 'voluntario', don = this.rol === 'donador';
      const req = (c, msg) => { if (!String(d[c]).trim()) e[c] = msg; };

      if (vol || (don && this.tipo === 'fisica')) {
        req('nombre', 'Escribe tu nombre.');
        req('apellido', 'Escribe tus apellidos.');
      }
      if (vol) {
        if (!d.nacimiento) e.nacimiento = 'Elige tu fecha de nacimiento.';
        else if (this.edad === null || this.edad < 0 || this.edad > 100) e.nacimiento = 'La fecha no es válida.';
        else if (this.edad < 15) e.nacimiento = 'Para participar necesitas tener 15 años o más.';
        if (this.menor) {
          req('tutor', 'Escribe el nombre de tu mamá, papá o tutor.');
          if (!/^\d{10}$/.test(d.tutorCel.replace(/\D/g, ''))) e.tutorCel = 'Escribe un celular de 10 dígitos.';
        }
        req('zona', 'Elige tu sede.');
        req('disponibilidad', 'Elige cuándo puedes participar.');
      }
      if (vol || don) {
        if (!/^\d{10}$/.test(d.telefono.replace(/\D/g, ''))) e.telefono = d.telefono.trim() ? 'Escribe 10 dígitos.' : 'Escribe un celular de contacto.';
      }
      if (don && this.tipo === 'fisica' && d.curp.trim() && !REGEX_CURP.test(d.curp.trim().toUpperCase()))
        e.curp = 'La CURP debe tener 18 caracteres válidos.';
      if (don && this.tipo === 'moral') {
        req('razon', 'Escribe la razón social.');
        req('representante', 'Escribe el nombre del representante.');
        if (d.rfc.trim() && !REGEX_RFC_MORAL.test(d.rfc.trim().toUpperCase())) e.rfc = 'El RFC de una empresa tiene 12 caracteres.';
      }
      if (don && this.tipo === 'grupo') {
        req('grupo', 'Escribe el nombre del grupo.');
        req('representante', 'Escribe el nombre del representante.');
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
    pasoValido(i) { const p = this.pasos[i]; return !p.campos.filter(c => this.visible(c)).some(c => this.err[c]); },
    normalizar(c) { if (c === 'curp' || c === 'rfc') this.d[c] = this.d[c].toUpperCase(); },
    enfocarError() {
      this.$nextTick(() => this.raiz.querySelector('.campo--error input,.opciones--error input,.q__in[aria-invalid="true"]')?.focus());
    },

    /* ---------- navegación por pasos (opciones A y B) ---------- */
    siguiente() {
      const p = this.pasoActual;
      if (!p) return;
      p.campos.forEach(c => (this.t[c] = true));
      if (!this.pasoValido(this.paso)) { this.intento = true; this.enfocarError(); return; }
      this.intento = false;
      if (this.paso < this.total - 1) {
        this.foco = null;
        this.paso++;
        this.$nextTick(() => this.raiz.querySelector('.panel-paso:not([style*="display: none"]) input:not([type=radio]):not([type=checkbox])')?.focus());
      } else this.enviar();
    },
    atras() { this.foco = null; if (this.paso > 0) this.paso--; else this.rol = null; this.intento = false; },

    async enviar() {
      if (this.loading) return;
      this.loading = true;
      await pausa(1100);                 // Laravel: this.$refs.form.submit()
      this.loading = false;
      this.verificando = true; this.esperar();
    },

    /* ---------- modo conversación (opción C) ---------- */
    get camposPlano() { return this.pasos.flatMap(p => p.campos).filter(c => this.visible(c)); },
    get secuencia() {
      const s = ['rol'];
      if (this.rol === 'donador') s.push('tipo');
      return s.concat(this.camposPlano, ['resumen']);
    },
    get qId() { return this.secuencia[this.q]; },
    get esChoice() { return ['rol', 'tipo', 'zona', 'disponibilidad'].includes(this.qId); },
    get progreso() { return this.enviado ? 100 : Math.round((this.q / (this.secuencia.length - 1)) * 100); },
    tipoInput(id) { return (id === 'password' || id === 'confirmar') ? (this.show ? 'text' : 'password') : (META[id].t || 'text'); },
    valorActual(id) { return id === 'rol' ? this.rol : id === 'tipo' ? this.tipo : this.d[id]; },
    sigQ() {
      const id = this.qId;
      if (id === 'rol') { if (!this.rol) { this.intento = true; return; } }
      else if (id !== 'tipo' && id !== 'resumen') {
        this.tocar(id);
        if (this.err[id]) { this.intento = true; this.enfocarError(); return; }
      }
      this.intento = false;
      if (this.q < this.secuencia.length - 1) {
        this.foco = null;
        this.q++;
        this.$nextTick(() => this.raiz.querySelector('.q__in')?.focus());
      }
    },
    atrasQ() { if (this.q > 0) { this.foco = null; this.q--; this.intento = false; } },
    elegirQ(id, v) {
      if (id === 'rol') this.elegir(v);
      else if (id === 'tipo') this.tipo = v;
      else { this.d[id] = v; this.tocar(id); }
      setTimeout(() => this.sigQ(), 260);
    },
    editarQ(c) { this.foco = null; this.q = this.secuencia.indexOf(c); this.intento = false; this.$nextTick(() => this.raiz.querySelector('.q__in')?.focus()); },
    textoDe(id) {
      if (OPC[id]) { const o = OPC[id].find(x => x[0] === this.valorActual(id)); return o ? o[1] : '—'; }
      if (id === 'nacimiento' && this.d.nacimiento) return this.d.nacimiento.split('-').reverse().join('/');
      return String(this.d[id] || '—');
    },
    get resumen() {
      const lista = ['rol'];
      if (this.rol === 'donador') lista.push('tipo');
      return lista.concat(this.camposPlano.filter(c => !['password', 'confirmar', 'acepto'].includes(c)))
        .map(id => ({ id, l: META[id].l, v: this.textoDe(id) }));
    },

    /* ---------- Iski ---------- */
    get contentoAhora() {
      if (this.conv) { const id = this.qId; return !['rol', 'tipo', 'resumen'].includes(id) && !!this.t[id] && !this.err[id]; }
      const p = this.pasoActual;
      return !!p && p.campos.some(c => this.t[c]) && this.pasoValido(this.paso);
    },
    get iskiEstado() {
      if (this.enviado) return 'celebra';
      if (this.loading) return 'pensando';
      if ((this.foco === 'password' || this.foco === 'confirmar') && !this.show) return 'tapa';
      if (this.intento) return 'error';
      if (this.rol && this.contentoAhora) return 'contento';
      return 'saludo';
    },
    get iskiTexto() {
      const e = this.iskiEstado;
      if (e === 'celebra') return this.rol === 'donador' ? '¡Gracias por sumarte!' : '¡Solicitud enviada! Ya casi eres de los nuestros.';
      if (e === 'pensando') return 'Enviando tu registro…';
      if (e === 'tapa') return 'No miro la contraseña, lo prometo.';
      if (e === 'error') return 'Revisa los campos marcados.';
      if (this.foco && AYUDA_IA[this.foco]) return AYUDA_IA[this.foco];
      if (e === 'contento') return '¡Muy bien! Sigue así.';
      return this.rol ? '¡Vamos! Son pocos pasos.' : '¿Cómo quieres sumarte?';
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

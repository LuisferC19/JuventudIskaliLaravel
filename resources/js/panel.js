import '../css/panel.css';
import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.data('panelShell', () => ({
  menuMovil: false,
  colapsado: false,
  abrirMenu() {
    this.menuMovil = true;
  },
  cerrarMenu() {
    this.menuMovil = false;
  },
  plegar() {
    this.colapsado = !this.colapsado;
  },
  alternarTema() {
    const raiz = document.documentElement;
    const oscuro = raiz.dataset.theme !== 'dark';
    raiz.dataset.theme = oscuro ? 'dark' : 'light';
    raiz.classList.toggle('dark', oscuro);
    try {
      localStorage.setItem('iskali.tema', raiz.dataset.theme);
    } catch (_error) {
      // El tema sigue funcionando aunque el navegador bloquee el almacenamiento.
    }
  },
}));

// Formularios a pantalla completa: avance, pasos y aviso de cambios sin guardar
Alpine.data('formularioPanel', () => ({
  total: 0,
  llenos: 0,
  pasos: [],
  sucio: false,
  enviando: false,
  destino: null,
  init() {
    this.$nextTick(() => this.revisar());
  },
  secciones() {
    return [...this.$refs.form.querySelectorAll('.panel-form-section')].filter((s) => s.offsetParent !== null);
  },
  revisar() {
    // Se espera a que Alpine muestre u oculte los campos antes de contar
    setTimeout(() => {
      const campos = [...this.$refs.form.querySelectorAll('[required]')]
        .filter((c) => !c.disabled && c.offsetParent !== null);
      this.total = campos.length;
      this.llenos = campos.filter((c) => (c.type === 'checkbox' ? c.checked : c.value.trim() !== '')).length;
      this.pasos = this.secciones().map((s) => s.textContent.trim());
    }, 60);
  },
  cambio() {
    this.sucio = true;
    this.revisar();
  },
  ir(i) {
    this.secciones()[i]?.scrollIntoView({ behavior: 'smooth', block: 'start' });
  },
  salir(evento) {
    if (!this.sucio) return;
    evento.preventDefault();
    this.destino = evento.currentTarget.href;
  },
  enviar(evento) {
    if (this.enviando) {
      evento.preventDefault();
      return;
    }
    this.enviando = true;
  },
}));

Alpine.start();

// Activa las animaciones de barras y gráficas
requestAnimationFrame(() => requestAnimationFrame(() => document.getElementById('main-content')?.classList.add('entra')));

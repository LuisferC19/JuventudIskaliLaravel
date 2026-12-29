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

Alpine.start();

// Activa las animaciones de barras y gráficas
requestAnimationFrame(() => requestAnimationFrame(() => document.getElementById('main-content')?.classList.add('entra')));

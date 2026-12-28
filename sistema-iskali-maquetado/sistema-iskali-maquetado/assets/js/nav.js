/* Navegación entre páginas de la maqueta. En Laravel son rutas normales. */
window.irA = url => { if (window.VISTA_PREVIA) parent.postMessage({ ir: url }, '*'); else location.href = url; };
window.parametro = n => new URLSearchParams(window.VISTA_PREVIA ? window.PARAMS : location.search).get(n);
// Solo maqueta: algunos visores bloquean el envío nativo de formularios. Se lanza el evento "submit" a mano
// (en Laravel esto se quita y el formulario se envía normal).
addEventListener('click', e => {
  const b = e.target.closest && e.target.closest('button, input[type=submit]');
  if (!b || b.disabled || b.type !== 'submit' || !b.form || e.defaultPrevented) return;
  e.preventDefault();
  if (!b.form.noValidate && !b.formNoValidate && !b.form.reportValidity()) return;
  b.form.dispatchEvent(new SubmitEvent('submit', { bubbles: true, cancelable: true, submitter: b }));
});
// Solo maqueta: lo que el administrador elige en "Sitio web → Decoración" (en Laravel vive en cms_ajustes).
window.AjustesEfectos = {
  leer() { if (window.EFECTOS_CFG) return window.EFECTOS_CFG; try { return JSON.parse(localStorage.getItem('iskali-efectos')) || {}; } catch (e) { return {}; } },
  guardar(c) { window.EFECTOS_CFG = c; try { localStorage.setItem('iskali-efectos', JSON.stringify(c)); } catch (e) {} if (window.VISTA_PREVIA) parent.postMessage({ efectos: c }, '*'); }
};

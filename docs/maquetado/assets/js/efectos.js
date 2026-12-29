/* =====================================================================
   efectos.js · Decoración de temporada para la landing de Juventud Iskali.
   JavaScript sin librerías. No cambia el diseño: dibuja en un <canvas>
   transparente que no recibe clics.
   ===================================================================== */
(function () {
  'use strict';

  // PRUEBAS: escribe 'invierno', 'primavera', 'verano' u 'otono' para forzar una estación.
  // Vacío = se decide con lo de abajo. También sirve ?estacion=otono en la dirección.
  var FORZAR = '';
  var VERANO = 'hojas';       // 'hojas' (verdes que caen) o 'destellos' (suben)

  // Lo que manda el administrador: <html data-efectos="1" data-estacion="auto">
  // (en la maqueta llega por window.AjustesEfectos, ver nav.js).
  var admin = (window.AjustesEfectos && window.AjustesEfectos.leer()) || {};
  var html = document.documentElement;
  var activo = admin.activo !== undefined ? admin.activo : html.getAttribute('data-efectos') !== '0';
  if (!activo) return;                       // apagado desde "Sitio web": no se crea nada

  // Estación según la fecha (hemisferio norte).
  function estacionDeHoy(f) {
    var md = (f.getMonth() + 1) * 100 + f.getDate();
    if (md >= 320 && md <= 620) return 'primavera';
    if (md >= 621 && md <= 921) return 'verano';
    if (md >= 922 && md <= 1220) return 'otono';
    return 'invierno';
  }
  var pedida = FORZAR || new URLSearchParams(location.search).get('estacion') ||
    admin.estacion || html.getAttribute('data-estacion');
  var estacion = /^(invierno|primavera|verano|otono)$/.test(pedida) ? pedida : estacionDeHoy(new Date());

  // Qué se dibuja en cada estación.
  var TIPOS = {
    invierno:  { forma: 'copo',    colores: ['#b9def5', '#e2f2fd'], borde: 'rgba(45,105,155,.7)', min: 2.2, max: 4.8, vel: 24 },
    primavera: { forma: 'petalo',  colores: ['#f7a8c8', '#f48fb8', '#fbc6da'], borde: 'rgba(160,40,90,.35)', min: 5, max: 8, vel: 26 },
    verano:    VERANO === 'hojas'
      ? { forma: 'hoja', colores: ['#3f9b4f', '#6cbf5a', '#2f7d46'], borde: 'rgba(20,70,35,.45)', min: 6, max: 9, vel: 30 }
      : { forma: 'destello', colores: ['#ffd45e', '#ffc23d', '#ffe9a6'], borde: 'rgba(170,110,0,.55)', min: 2.5, max: 5, vel: -16 },
    otono:     { forma: 'hoja',    colores: ['#e8761e', '#d24a1f', '#b8321f', '#f09a2a'], borde: 'rgba(100,35,10,.45)', min: 6, max: 10, vel: 32 }
  }[estacion];

  var reducir = window.matchMedia('(prefers-reduced-motion: reduce)');
  var lienzo, ctx, boton, ancho, alto, particulas = [], nieve = [], cuadro = 0, antes = 0;
  var PASO = 8, TOPE = 14;                   // nieve acumulada: ancho de columna y altura máxima (px)
  var encendido = true;                      // elección del visitante (se recuerda en su navegador)
  try { encendido = localStorage.getItem('iskali-efectos-visita') !== 'no'; } catch (e) {}

  function azar(a, b) { return a + Math.random() * (b - a); }

  function nueva(alInicio) {
    var sube = TIPOS.vel < 0;
    return {
      x: azar(0, ancho),
      y: alInicio ? azar(0, alto) : (sube ? alto + 12 : -12),
      r: azar(TIPOS.min, TIPOS.max),
      v: TIPOS.vel * azar(0.7, 1.3),         // píxeles por segundo
      fase: azar(0, 6.28), giro: azar(-0.6, 0.6),
      a: azar(0.5, 0.8),                     // semitransparentes
      c: TIPOS.colores[Math.floor(azar(0, TIPOS.colores.length))]
    };
  }

  // Ajusta el canvas a la ventana (nítido en pantallas retina).
  function medir() {
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    ancho = window.innerWidth; alto = window.innerHeight;
    lienzo.width = ancho * dpr; lienzo.height = alto * dpr;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    var cuantas = Math.round(Math.max(14, Math.min(42, ancho / 34)));   // pocas partículas
    particulas = []; for (var i = 0; i < cuantas; i++) particulas.push(nueva(true));
    nieve = []; for (var j = 0; j <= Math.ceil(ancho / PASO); j++) nieve.push(0);
  }

  function dibujar(p) {
    var r = p.r;
    ctx.save();
    ctx.translate(p.x, p.y);
    ctx.globalAlpha = p.a;
    ctx.fillStyle = p.c; ctx.strokeStyle = TIPOS.borde; ctx.lineWidth = 1;   // el borde los hace visibles en claro
    ctx.beginPath();
    if (TIPOS.forma === 'copo') {
      ctx.arc(0, 0, r, 0, 6.2832);
    } else if (TIPOS.forma === 'petalo') {
      ctx.rotate(p.fase * 0.6);
      ctx.moveTo(0, -r);
      ctx.bezierCurveTo(r, -r * 0.8, r * 0.8, r * 0.6, 0, r);
      ctx.bezierCurveTo(-r * 0.8, r * 0.6, -r, -r * 0.8, 0, -r);
    } else if (TIPOS.forma === 'hoja') {
      ctx.rotate(Math.sin(p.fase) * 1.1);
      ctx.scale(1, 0.55 + Math.abs(Math.cos(p.fase * 0.7)) * 0.45);
      ctx.moveTo(-r, 0);
      ctx.quadraticCurveTo(0, -r * 0.9, r, 0);
      ctx.quadraticCurveTo(0, r * 0.9, -r, 0);
    } else {                                 // destello de cuatro puntas que parpadea
      ctx.globalAlpha = p.a * (0.55 + 0.45 * Math.sin(p.fase * 3));
      ctx.moveTo(0, -r);
      ctx.quadraticCurveTo(0, 0, r, 0); ctx.quadraticCurveTo(0, 0, 0, r);
      ctx.quadraticCurveTo(0, 0, -r, 0); ctx.quadraticCurveTo(0, 0, 0, -r);
    }
    ctx.fill(); ctx.stroke();
    if (TIPOS.forma === 'hoja') { ctx.beginPath(); ctx.moveTo(-r, 0); ctx.lineTo(r * 0.7, 0); ctx.stroke(); }
    ctx.restore();
  }

  // Invierno: cada copo que llega abajo deja un montoncito muy bajo.
  function acumular(p) {
    var i = Math.round(p.x / PASO);
    for (var k = -2; k <= 2; k++) {
      var j = i + k;
      if (j >= 0 && j < nieve.length) nieve[j] = Math.min(TOPE, nieve[j] + p.r * (0.5 - Math.abs(k) * 0.14));
    }
  }
  function dibujarNieve() {
    ctx.save();
    ctx.globalAlpha = 0.85; ctx.fillStyle = '#e4f3fd'; ctx.strokeStyle = 'rgba(60,120,165,.4)';
    ctx.beginPath(); ctx.moveTo(0, alto + 2);
    for (var i = 0; i < nieve.length; i++) {
      var antes1 = nieve[i - 1] || 0, sig = nieve[i + 1] || 0;
      ctx.lineTo(i * PASO, alto - (antes1 + nieve[i] * 2 + sig) / 4);     // contorno suave
    }
    ctx.lineTo(ancho, alto + 2); ctx.closePath(); ctx.fill(); ctx.stroke();
    ctx.restore();
  }

  function animar(t) {
    var dt = Math.min((t - antes) / 1000, 0.05); antes = t;
    ctx.clearRect(0, 0, ancho, alto);
    for (var i = 0; i < particulas.length; i++) {
      var p = particulas[i];
      p.fase += dt * (1 + p.giro);
      p.y += p.v * dt;
      p.x += Math.sin(p.fase) * (TIPOS.forma === 'copo' ? 10 : 22) * dt;    // vaivén
      var suelo = TIPOS.forma === 'copo' ? alto - (nieve[Math.round(p.x / PASO)] || 0) : alto + 12;
      if ((p.v > 0 && p.y > suelo) || (p.v < 0 && p.y < -12)) {
        if (TIPOS.forma === 'copo') acumular(p);
        particulas[i] = p = nueva(false);
      }
      dibujar(p);
    }
    if (TIPOS.forma === 'copo') dibujarNieve();
    cuadro = requestAnimationFrame(animar);
  }

  // Arranca o detiene según el botón, el movimiento reducido y la pestaña.
  function actualizar() {
    var puede = !reducir.matches;
    boton.hidden = !puede;                   // sin animación no hay nada que apagar
    cancelAnimationFrame(cuadro); cuadro = 0;
    lienzo.style.display = puede && encendido ? 'block' : 'none';
    boton.setAttribute('aria-pressed', String(encendido));
    boton.title = encendido ? 'Apagar decoración' : 'Prender decoración';
    boton.setAttribute('aria-label', boton.title);
    boton.style.opacity = encendido ? '1' : '.55';
    if (puede && encendido && !document.hidden) { antes = performance.now(); cuadro = requestAnimationFrame(animar); }
  }

  function iniciar() {
    lienzo = document.createElement('canvas');
    lienzo.setAttribute('aria-hidden', 'true');
    lienzo.id = 'efectos-lienzo';
    lienzo.style.cssText = 'position:fixed;left:0;top:0;width:100%;height:100%;pointer-events:none;z-index:150;background:transparent';
    ctx = lienzo.getContext('2d');
    if (!ctx) return;

    boton = document.createElement('button');   // esquina inferior izquierda (la derecha es de WhatsApp)
    boton.type = 'button';
    boton.id = 'efectos-boton';
    boton.textContent = { invierno: '❄️', primavera: '🌸', verano: VERANO === 'hojas' ? '🌿' : '✨', otono: '🍂' }[estacion];
    boton.style.cssText = 'position:fixed;left:14px;bottom:18px;z-index:151;width:40px;height:40px;border-radius:50%;' +
      'border:1px solid rgba(0,0,0,.12);background:rgba(255,255,255,.9);box-shadow:0 4px 14px rgba(0,0,0,.14);font-size:18px;cursor:pointer';
    boton.addEventListener('click', function () {
      encendido = !encendido;
      try { localStorage.setItem('iskali-efectos-visita', encendido ? 'si' : 'no'); } catch (e) {}
      actualizar();
    });

    var estilo = document.createElement('style');
    estilo.textContent = '@media print{#efectos-lienzo,#efectos-boton{display:none!important}}';
    document.head.appendChild(estilo);
    document.body.appendChild(lienzo); document.body.appendChild(boton);

    medir(); actualizar();
    var espera;
    window.addEventListener('resize', function () { clearTimeout(espera); espera = setTimeout(medir, 150); });
    document.addEventListener('visibilitychange', actualizar);      // se pausa en segundo plano
    if (reducir.addEventListener) reducir.addEventListener('change', actualizar);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
  else iniciar();
})();

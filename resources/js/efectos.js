(function () {
  'use strict';

  var html = document.documentElement;
  if (html.dataset.efectos !== '1') return;

  function estacionDeHoy(fecha) {
    var diaMes = (fecha.getMonth() + 1) * 100 + fecha.getDate();
    if (diaMes >= 320 && diaMes <= 620) return 'primavera';
    if (diaMes >= 621 && diaMes <= 921) return 'verano';
    if (diaMes >= 922 && diaMes <= 1220) return 'otono';
    return 'invierno';
  }

  var estaciones = ['invierno', 'primavera', 'verano', 'otono'];
  var elegida = html.dataset.estacion;
  var estacion = estaciones.indexOf(elegida) >= 0 ? elegida : estacionDeHoy(new Date());
  var verano = estacion === 'verano';
  var tipos = {
    invierno: { forma: 'copo', colores: ['#b9def5', '#e2f2fd'], borde: 'rgba(45,105,155,.7)', min: 2.2, max: 4.8, velocidad: 24 },
    primavera: { forma: 'petalo', colores: ['#f7a8c8', '#f48fb8', '#fbc6da'], borde: 'rgba(160,40,90,.35)', min: 5, max: 8, velocidad: 26 },
    verano: { forma: 'hoja', colores: ['#3f9b4f', '#6cbf5a', '#2f7d46'], borde: 'rgba(20,70,35,.45)', min: 6, max: 9, velocidad: 30 },
    otono: { forma: 'hoja', colores: ['#e8761e', '#d24a1f', '#b8321f', '#f09a2a'], borde: 'rgba(100,35,10,.45)', min: 6, max: 10, velocidad: 32 }
  }[estacion];
  var reducir = window.matchMedia('(prefers-reduced-motion: reduce)');
  var lienzo, contexto, boton, ancho, alto, particulas = [], nieve = [], cuadro = 0, antes = 0;
  var encendido = true;
  var pasoNieve = 8;
  var altoNieve = 14;

  try {
    encendido = localStorage.getItem('iskali-efectos-visita') !== 'no';
  } catch (error) {
    console.warn('No se pudo leer la preferencia de efectos.', error);
  }

  function azar(minimo, maximo) {
    return minimo + Math.random() * (maximo - minimo);
  }

  function crearParticula(alInicio) {
    return {
      x: azar(0, ancho),
      y: alInicio ? azar(0, alto) : (tipos.velocidad < 0 ? alto + 12 : -12),
      radio: azar(tipos.min, tipos.max),
      velocidad: tipos.velocidad * azar(.7, 1.3),
      fase: azar(0, 6.28),
      giro: azar(-.6, .6),
      opacidad: azar(.5, .8),
      color: tipos.colores[Math.floor(azar(0, tipos.colores.length))]
    };
  }

  function medir() {
    var dpr = Math.min(window.devicePixelRatio || 1, 2);
    ancho = window.innerWidth;
    alto = window.innerHeight;
    lienzo.width = ancho * dpr;
    lienzo.height = alto * dpr;
    contexto.setTransform(dpr, 0, 0, dpr, 0, 0);
    var cantidad = Math.round(Math.max(14, Math.min(42, ancho / 34)));
    particulas = [];
    for (var i = 0; i < cantidad; i++) particulas.push(crearParticula(true));
    nieve = [];
    for (var j = 0; j <= Math.ceil(ancho / pasoNieve); j++) nieve.push(0);
  }

  function dibujar(particula) {
    var radio = particula.radio;
    contexto.save();
    contexto.translate(particula.x, particula.y);
    contexto.globalAlpha = particula.opacidad;
    contexto.fillStyle = particula.color;
    contexto.strokeStyle = tipos.borde;
    contexto.lineWidth = 1;
    contexto.beginPath();

    if (tipos.forma === 'copo') {
      contexto.arc(0, 0, radio, 0, 6.2832);
    } else if (tipos.forma === 'petalo') {
      contexto.rotate(particula.fase * .6);
      contexto.moveTo(0, -radio);
      contexto.bezierCurveTo(radio, -radio * .8, radio * .8, radio * .6, 0, radio);
      contexto.bezierCurveTo(-radio * .8, radio * .6, -radio, -radio * .8, 0, -radio);
    } else {
      contexto.rotate(Math.sin(particula.fase) * 1.1);
      contexto.scale(1, .55 + Math.abs(Math.cos(particula.fase * .7)) * .45);
      contexto.moveTo(-radio, 0);
      contexto.quadraticCurveTo(0, -radio * .9, radio, 0);
      contexto.quadraticCurveTo(0, radio * .9, -radio, 0);
    }

    contexto.fill();
    contexto.stroke();
    if (tipos.forma === 'hoja') {
      contexto.beginPath();
      contexto.moveTo(-radio, 0);
      contexto.lineTo(radio * .7, 0);
      contexto.stroke();
    }
    contexto.restore();
  }

  function acumularNieve(particula) {
    var indice = Math.round(particula.x / pasoNieve);
    for (var i = -2; i <= 2; i++) {
      var columna = indice + i;
      if (columna >= 0 && columna < nieve.length) {
        nieve[columna] = Math.min(altoNieve, nieve[columna] + particula.radio * (.5 - Math.abs(i) * .14));
      }
    }
  }

  function dibujarNieve() {
    contexto.save();
    contexto.globalAlpha = .85;
    contexto.fillStyle = '#e4f3fd';
    contexto.strokeStyle = 'rgba(60,120,165,.4)';
    contexto.beginPath();
    contexto.moveTo(0, alto + 2);
    for (var i = 0; i < nieve.length; i++) {
      var anterior = nieve[i - 1] || 0;
      var siguiente = nieve[i + 1] || 0;
      contexto.lineTo(i * pasoNieve, alto - (anterior + nieve[i] * 2 + siguiente) / 4);
    }
    contexto.lineTo(ancho, alto + 2);
    contexto.closePath();
    contexto.fill();
    contexto.stroke();
    contexto.restore();
  }

  function animar(tiempo) {
    var delta = Math.min((tiempo - antes) / 1000, .05);
    antes = tiempo;
    contexto.clearRect(0, 0, ancho, alto);

    for (var i = 0; i < particulas.length; i++) {
      var particula = particulas[i];
      particula.fase += delta * (1 + particula.giro);
      particula.y += particula.velocidad * delta;
      particula.x += Math.sin(particula.fase) * (tipos.forma === 'copo' ? 10 : 22) * delta;
      var suelo = tipos.forma === 'copo' ? alto - (nieve[Math.round(particula.x / pasoNieve)] || 0) : alto + 12;

      if ((particula.velocidad > 0 && particula.y > suelo) || (particula.velocidad < 0 && particula.y < -12)) {
        if (tipos.forma === 'copo') acumularNieve(particula);
        particulas[i] = particula = crearParticula(false);
      }
      dibujar(particula);
    }

    if (tipos.forma === 'copo') dibujarNieve();
    cuadro = requestAnimationFrame(animar);
  }

  function actualizar() {
    var puedeAnimar = !reducir.matches;
    boton.hidden = !puedeAnimar;
    cancelAnimationFrame(cuadro);
    cuadro = 0;
    lienzo.hidden = !puedeAnimar || !encendido;
    boton.setAttribute('aria-pressed', String(encendido));
    boton.title = encendido ? 'Apagar decoración' : 'Encender decoración';
    boton.setAttribute('aria-label', boton.title);

    if (puedeAnimar && encendido && !document.hidden) {
      antes = performance.now();
      cuadro = requestAnimationFrame(animar);
    }
  }

  function iniciar() {
    lienzo = document.createElement('canvas');
    lienzo.className = 'efectos-lienzo';
    lienzo.setAttribute('aria-hidden', 'true');
    lienzo.id = 'efectos-lienzo';
    contexto = lienzo.getContext('2d');
    if (!contexto) {
      console.error('No se pudo iniciar la decoración de temporada: Canvas 2D no está disponible.');
      return;
    }

    boton = document.createElement('button');
    boton.type = 'button';
    boton.className = 'efectos-boton';
    boton.id = 'efectos-boton';
    boton.textContent = { invierno: '❄️', primavera: '🌸', verano: '🌿', otono: '🍂' }[estacion];
    boton.addEventListener('click', function () {
      encendido = !encendido;
      try {
        localStorage.setItem('iskali-efectos-visita', encendido ? 'si' : 'no');
      } catch (error) {
        console.warn('No se pudo guardar la preferencia de efectos.', error);
      }
      actualizar();
    });

    document.body.appendChild(lienzo);
    document.body.appendChild(boton);
    medir();
    actualizar();

    var espera;
    window.addEventListener('resize', function () {
      clearTimeout(espera);
      espera = setTimeout(medir, 150);
    });
    document.addEventListener('visibilitychange', actualizar);
    if (reducir.addEventListener) reducir.addEventListener('change', actualizar);
    else if (reducir.addListener) reducir.addListener(actualizar);
  }

  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', iniciar);
  else iniciar();
})();

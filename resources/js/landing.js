import './efectos.js';

/* =====================================================================
   JUVENTUD ISKALI · MAQUETADO LANDING · base.js  (JavaScript puro, sin librerías)
   En el proyecto real estas animaciones se pasan a GSAP + ScrollTrigger y
   los carruseles a Swiper; la lógica y los data-atributos se conservan.
   ===================================================================== */
(function(){
  'use strict';
  var $=function(s,c){return (c||document).querySelector(s)};
  var $$=function(s,c){return Array.prototype.slice.call((c||document).querySelectorAll(s))};
  var reduce=window.matchMedia('(prefers-reduced-motion: reduce)').matches;

  /* ---- Navegación: sombra al bajar, menú móvil, enlace activo ---- */
  var nav=$('.nav');
  if(nav){
    var onScroll=function(){nav.classList.toggle('is-scrolled',window.scrollY>24)};
    onScroll();window.addEventListener('scroll',onScroll,{passive:true});
    var tg=$('.nav__toggle');
    if(tg){
      tg.addEventListener('click',function(){
        var open=nav.classList.toggle('is-open');tg.setAttribute('aria-expanded',open);
      });
      $$('.menu a').forEach(function(a){a.addEventListener('click',function(){nav.classList.remove('is-open');tg.setAttribute('aria-expanded','false')})});
    }
    var links=$$('.menu a[href^="#"]');
    var secs=links.map(function(a){return $(a.getAttribute('href'))}).filter(Boolean);
    if('IntersectionObserver' in window && secs.length){
      var so=new IntersectionObserver(function(es){
        es.forEach(function(e){
          if(e.isIntersecting){links.forEach(function(a){a.removeAttribute('aria-current')});
            var a=$('.menu a[href="#'+e.target.id+'"]');if(a)a.setAttribute('aria-current','true');}
        });
      },{rootMargin:'-45% 0px -50% 0px'});
      secs.forEach(function(s){so.observe(s)});
    }
  }

  /* ---- Barra de progreso + botón subir ---- */
  var bar=$('.progress i'),top=$('.totop');
  var prog=function(){
    var h=document.documentElement.scrollHeight-innerHeight;
    if(bar)bar.style.width=(h>0?scrollY/h*100:0)+'%';
    if(top)top.classList.toggle('is-on',scrollY>700);
  };
  prog();window.addEventListener('scroll',prog,{passive:true});
  if(top)top.addEventListener('click',function(){scrollTo({top:0,behavior:reduce?'auto':'smooth'})});

  /* ---- Entradas al hacer scroll (mejora progresiva) ---- */
  var rev=$$('[data-reveal]');
  if('IntersectionObserver' in window && !reduce){
    var ro=new IntersectionObserver(function(es){
      es.forEach(function(e){if(e.isIntersecting){e.target.classList.add('is-in');ro.unobserve(e.target)}});
    },{threshold:.15,rootMargin:'0px 0px -6% 0px'});
    rev.forEach(function(el,i){ if(!el.style.getPropertyValue('--d')) el.style.setProperty('--d',((i%4)*0.08)+'s'); ro.observe(el)});
    /* Red de seguridad: si el usuario salta por un ancla o baja muy rápido, lo que quedó arriba también se muestra */
    var tick=false;
    window.addEventListener('scroll',function(){
      if(tick)return;tick=true;
      requestAnimationFrame(function(){
        tick=false;
        rev.forEach(function(el){
          if(!el.classList.contains('is-in')&&el.getBoundingClientRect().top<innerHeight*0.94){el.classList.add('is-in');ro.unobserve(el)}
        });
      });
    },{passive:true});
  }else{rev.forEach(function(el){el.classList.add('is-in')})}

  /* ---- Contadores animados ---- */
  var fmt=new Intl.NumberFormat('es-MX');
  function count(el){
    var end=+el.dataset.count,suf=el.dataset.suffix||'',dur=1500,t0=null;
    if(reduce){el.textContent=fmt.format(end)+suf;return}
    function step(t){
      if(!t0)t0=t;var p=Math.min((t-t0)/dur,1),e=1-Math.pow(1-p,3);
      el.textContent=fmt.format(Math.round(end*e))+suf;
      if(p<1)requestAnimationFrame(step);
    }
    requestAnimationFrame(step);
  }
  var cs=$$('[data-count]');
  if('IntersectionObserver' in window){
    var co=new IntersectionObserver(function(es){es.forEach(function(e){if(e.isIntersecting){count(e.target);co.unobserve(e.target)}})},{threshold:.6});
    cs.forEach(function(c){c.textContent='0'+(c.dataset.suffix||'');co.observe(c)});
  }else{cs.forEach(function(c){c.textContent=fmt.format(+c.dataset.count)+(c.dataset.suffix||'')})}

  /* ---- Pestañas accesibles (flechas del teclado) ---- */
  $$('[role="tablist"]').forEach(function(list){
    var tabs=$$('[role="tab"]',list);
    function select(t,focus){
      tabs.forEach(function(x){
        var on=x===t;x.setAttribute('aria-selected',on);x.tabIndex=on?0:-1;
        var p=document.getElementById(x.getAttribute('aria-controls'));if(p)p.hidden=!on;
      });
      if(focus)t.focus();
    }
    tabs.forEach(function(t,i){
      t.addEventListener('click',function(){select(t)});
      t.addEventListener('keydown',function(e){
        var k=e.key;if(k!=='ArrowRight'&&k!=='ArrowLeft')return;
        e.preventDefault();select(tabs[(i+(k==='ArrowRight'?1:-1)+tabs.length)%tabs.length],true);
      });
    });
  });

  /* ---- Cinta de lemas: duplica la pista para el bucle continuo ---- */
  $$('.cinta__track').forEach(function(t){t.innerHTML+=t.innerHTML});

  /* ---- Parallax suave de formas decorativas al hacer scroll ---- */
  var speedEls=$$('[data-speed]');
  if(speedEls.length&&!reduce){
    var ptick=false;
    window.addEventListener('scroll',function(){
      if(ptick)return;ptick=true;
      requestAnimationFrame(function(){
        ptick=false;var y=scrollY;if(y>innerHeight*1.6)return;
        speedEls.forEach(function(el){el.style.translate='0 '+(-y*(+el.dataset.speed))+'px'});
      });
    },{passive:true});
  }

  /* ---- Marquee de aliados: duplica la pista y botón de pausa ---- */
  $$('.marquee').forEach(function(m){
    var tr=$('.marquee__track',m);
    if(tr){tr.innerHTML+=tr.innerHTML;$$('.logo-card',tr).forEach(function(c,i){if(i>=tr.children.length/2)c.setAttribute('aria-hidden','true')})}
    var b=m.parentNode.querySelector('.pause');
    if(b)b.addEventListener('click',function(){
      var p=m.classList.toggle('is-paused');b.setAttribute('aria-pressed',p);
      b.querySelector('span').textContent=p?'Reanudar':'Pausar';
    });
  });

  $$('img[data-image-fallback]').forEach(function(img){
    var placeholder=img.parentElement.querySelector('[data-image-placeholder]');
    img.addEventListener('error',function(){img.hidden=true;if(placeholder)placeholder.hidden=false});
    img.addEventListener('load',function(){img.hidden=false;if(placeholder)placeholder.hidden=true});
    if(img.complete&&!img.naturalWidth){img.hidden=true;if(placeholder)placeholder.hidden=false}
  });

  /* ---- Filtro por zona (SMT / TLX) ---- */
  $$('[data-filter-group]').forEach(function(g){
    var scope=g.closest('section')||document;
    $$('[data-filter]',g).forEach(function(b){
      b.addEventListener('click',function(){
        var f=b.dataset.filter;
        $$('[data-filter]',g).forEach(function(x){x.setAttribute('aria-pressed',x===b)});
        $$('[data-zona]',scope).forEach(function(el){
          var hide=f!=='all'&&el.dataset.zona!==f;
          el.classList.toggle('is-dim',hide);
          if(el.dataset.hide!==undefined)el.hidden=hide;
        });
      });
    });
  });

  /* ---- Modal de noticias (elemento <dialog>) ---- */
  var dlg=$('#noticia');
  if(dlg){
    $$('[data-modal]').forEach(function(b){
      b.addEventListener('click',function(){
        $('#dlg-title').textContent=b.dataset.title;
        $('#dlg-date').textContent=b.dataset.date;
        $('#dlg-text').textContent=b.dataset.text;
        var image=$('#dlg-image',dlg),imageWrap=$('[data-dialog-image-wrapper]',dlg);
        image.removeAttribute('src');
        imageWrap.hidden=true;
        if(b.dataset.image){
          image.alt=b.dataset.alt||'';
          image.onload=function(){if(image.naturalWidth)imageWrap.hidden=false};
          image.onerror=function(){imageWrap.hidden=true};
          image.src=b.dataset.image;
        }else{
          image.alt='';
        }
        dlg.showModal();
      });
    });
    $('.dlg__close',dlg).addEventListener('click',function(){dlg.close()});
    dlg.addEventListener('click',function(e){if(e.target===dlg)dlg.close()});
  }

  /* ---- Efecto 3D al pasar el cursor (opción C) ---- */
  if(!reduce){
    $$('[data-tilt]').forEach(function(el){
      el.addEventListener('mousemove',function(e){
        var r=el.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
        el.style.transform='perspective(800px) rotateY('+(x*10)+'deg) rotateX('+(-y*10)+'deg) translateY(-4px)';
      });
      el.addEventListener('mouseleave',function(){el.style.transform=''});
    });
    var hero=$('[data-parallax]');
    if(hero){
      hero.addEventListener('mousemove',function(e){
        var r=hero.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;
        $$('[data-depth]',hero).forEach(function(l){
          var d=+l.dataset.depth;l.style.translate=(x*d)+'px '+(y*d)+'px';
        });
      });
    }
  }

  /* ---- Carruseles con scroll-snap (botones anterior/siguiente) ---- */
  $$('[data-scroller]').forEach(function(box){
    var track=$('[data-track]',box);if(!track)return;
    $$('[data-dir]',box).forEach(function(b){
      b.addEventListener('click',function(){
        track.scrollBy({left:(+b.dataset.dir)*Math.round(track.clientWidth*.8),behavior:reduce?'auto':'smooth'});
      });
    });
  });

  /* ---- Historia fija por pasos (opción B) ---- */
  var story=$('.story');
  if(story && 'IntersectionObserver' in window){
    var trig=$$('.story__trigger',story);
    var steps=$$('.story__step',story);
    var so2=new IntersectionObserver(function(es){
      es.forEach(function(e){
        if(e.isIntersecting){
          var n=+e.target.dataset.step;story.dataset.step=n;
          steps.forEach(function(s){s.classList.toggle('is-on',+s.dataset.step===n)});
          $$('.story__dot',story).forEach(function(d,i){d.classList.toggle('is-on',i===n-1)});
        }
      });
    },{rootMargin:'-50% 0px -50% 0px'});
    trig.forEach(function(t){so2.observe(t)});
  }

  /* ---- Línea de tiempo (opción C) ---- */
  var tl=$('.timeline');
  if(tl){
    var yrs=$$('.tl__year',tl),pane=$('.tl__pane');
    function go(b){
      var idx=yrs.indexOf(b);
      yrs.forEach(function(y,i){y.classList.toggle('is-past',i<=idx);y.setAttribute('aria-pressed',y===b)});
      $('.tl__fill',tl).style.width=(yrs.length>1?idx/(yrs.length-1)*100:100)+'%';
      $('#tl-year',pane).textContent=b.dataset.year;
      $('#tl-title',pane).textContent=b.dataset.title;
      $('#tl-text',pane).textContent=b.dataset.text;
      var figura=$('.tl__fig',pane),img=$('img',figura);
      var placeholder=$('[data-image-placeholder]',figura);
      if(b.dataset.img){
        if(!img){img=document.createElement('img');img.className='ph';img.width=900;img.height=506;figura.appendChild(img)}
        img.removeAttribute('src');img.alt=b.dataset.alt||'';img.hidden=true;
        img.onload=function(){img.hidden=false;if(placeholder)placeholder.hidden=true};
        img.onerror=function(){img.hidden=true;if(placeholder)placeholder.hidden=false};
        if(placeholder)placeholder.hidden=false;
        img.src=b.dataset.img;
      }else{
        if(img){img.removeAttribute('src');img.alt='';img.hidden=true}
        if(placeholder)placeholder.hidden=false;
      }
      pane.classList.remove('is-swap');void pane.offsetWidth;pane.classList.add('is-swap');
    }
    yrs.forEach(function(y){y.addEventListener('click',function(){go(y)})});
    go(yrs[0]);
  }

  /* ---- Aviso recordado localmente ---- */
  var aviso=$('.aviso');
  if(aviso){
    var clave=aviso.dataset.avisoClave;
    try{if(localStorage.getItem(clave)==='1')aviso.hidden=true}catch(e){}
    var cerrar=$('.aviso__close',aviso);
    if(cerrar)cerrar.addEventListener('click',function(){try{localStorage.setItem(clave,'1')}catch(e){}aviso.hidden=true});
  }

  /* ---- Calendario de jornadas construido desde JSON ---- */
  var grid=$('#cal-grid'),eventNode=$('#landing-eventos');
  if(grid&&eventNode){
    var eventos=JSON.parse(eventNode.textContent||'[]');
    var hoy=new Date(),mes=new Date(hoy.getFullYear(),hoy.getMonth(),1),minMes=new Date(hoy.getFullYear(),hoy.getMonth(),1),maxMes=new Date(hoy.getFullYear(),hoy.getMonth()+6,1);
    var nombreMeses=['enero','febrero','marzo','abril','mayo','junio','julio','agosto','septiembre','octubre','noviembre','diciembre'];
    function pintar(){
      grid.innerHTML='';
      var titulo=$('#cal-t');if(titulo)titulo.textContent=(nombreMeses[mes.getMonth()][0].toUpper?nombreMeses[mes.getMonth()][0].toUpperCase()+nombreMeses[mes.getMonth()].slice(1):nombreMeses[mes.getMonth()]+'')+' '+mes.getFullYear();
      ['L','M','X','J','V','S','D'].forEach(function(d){var h=document.createElement('span');h.className='cal__h';h.textContent=d;grid.appendChild(h)});
      var nav=document.createElement('div');nav.className='cal__nav';nav.innerHTML='<button type="button" class="btn btn--line" data-cal-prev aria-label="Mes anterior">‹</button><button type="button" class="btn btn--line" data-cal-next aria-label="Mes siguiente">›</button>';grid.appendChild(nav);
      var corr=(mes.getDay()+6)%7;
      for(var i=0;i<corr;i++)grid.appendChild(document.createElement('span'));
      var dias=new Date(mes.getFullYear(),mes.getMonth()+1,0).getDate();
      for(var dia=1;dia<=dias;dia++){
        var fecha=new Date(mes.getFullYear(),mes.getMonth(),dia),iso=fecha.getFullYear()+'-'+String(fecha.getMonth()+1).padStart(2,'0')+'-'+String(dia).padStart(2,'0');
        var evento=eventos.find(function(e){return (e.fecha_iso||'').slice(0,10)==iso});
        var el=document.createElement(evento?'button':'span');el.className='cal__day'+(evento?' cal__day--ev':'')+(fecha.toDateString()==hoy.toDateString()?' is-today':'');
        el.textContent=dia;if(evento){el.type='button';el.dataset.evento=evento.id;el.setAttribute('aria-label',dia+' de '+nombreMeses[mes.getMonth()]+' '+mes.getFullYear()+': '+evento.titulo);(function(boton,id){boton.addEventListener('click',function(){var seleccionado=eventos.find(function(e){return e.id==id})||{};seleccionar(JSON.parse(JSON.stringify(seleccionado)),boton)})})(el,evento.id)}
        grid.appendChild(el);
      }
      var prev=$('[data-cal-prev]',grid),next=$('[data-cal-next]',grid);if(prev)prev.disabled=mes<=minMes;if(next)next.disabled=mes>=maxMes;
    }
    function seleccionar(e,boton){
      $$('.cal__day',grid).forEach(function(x){x.classList.remove('is-sel')});if(boton)boton.classList.add('is-sel');
      var box=$('#cal-detail');if(!box||!e)return;
      var f=new Date(e.fecha_iso),fecha=f.getDate()+' de '+nombreMeses[f.getMonth()]+' de '+f.getFullYear();
      box.querySelector('[data-t]').textContent=e.titulo||'';box.querySelector('[data-d]').textContent=fecha;box.querySelector('[data-z]').textContent=e.zona||'';
    }
    grid.addEventListener('click',function(e){var prev=e.target.closest('[data-cal-prev]'),next=e.target.closest('[data-cal-next]');if(prev&&mes>minMes){mes=new Date(mes.getFullYear(),mes.getMonth()-1,1);pintar()}if(next&&mes<maxMes){mes=new Date(mes.getFullYear(),mes.getMonth()+1,1);pintar()}});
    pintar();
    var proximo=eventos.find(function(e){return new Date(e.fecha_iso)>=hoy});
    if(proximo){var fecha=new Date(proximo.fecha_iso);mes=new Date(fecha.getFullYear(),fecha.getMonth(),1);pintar();seleccionar(proximo,$('.cal__day--ev',grid))}
  }

  /* ---- Mosaico del inicio: arranca la secuencia de entrada ---- */
  var mosaic=$('.mosaic');
  if(mosaic){requestAnimationFrame(function(){setTimeout(function(){mosaic.classList.add('is-ready')},120)})}
})();

/* =====================================================================
   Juventud Iskali · maqueta final de paneles.
   TODOS LOS DATOS SON DE EJEMPLO. El menú administrativo replica
   partials/sidebar.blade.php filtrado con PermisosUsuario + rol_permiso.
   ===================================================================== */
(() => {
const $ = s => document.querySelector(s);

/* ---------- iconos ---------- */
const P = {
 home:'M3 11 12 3l9 8v10h-6v-7H9v7H3z', users:'M16 20a6 6 0 0 0-12 0M10 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M21 20a5 5 0 0 0-4-5M16 3.5a4 4 0 0 1 0 7',
 heart:'M12 21s-9-5.4-9-12a4.8 4.8 0 0 1 9-2.4A4.8 4.8 0 0 1 21 9c0 6.6-9 12-9 12z', gift:'M3 8h18v4H3zM5 12v9h14v-9M12 8v13M8 8C5 6 7 2 12 8c5-6 7-2 4 0',
 smile:'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M8 14q4 4 8 0M9 9v.5M15 9v.5', truck:'M3 6h11v11H3zM14 10h4l3 3v4h-7M7 19a2 2 0 1 0 0-4M17 19a2 2 0 1 0 0-4',
 box:'M3 8l9-5 9 5v8l-9 5-9-5zM3 8l9 5 9-5M12 13v8', db:'M4 6c0-4 16-4 16 0s-16 4-16 0v12c0 4 16 4 16 0V6M4 12c0 4 16 4 16 0',
 globe:'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M3 12h18M12 3c-5 5-5 13 0 18M12 3c5 5 5 13 0 18', trophy:'M7 4h10v6a5 5 0 0 1-10 0zM7 6H3c0 4 2 5 4 5M17 6h4c0 4-2 5-4 5M12 15v5M8 21h8',
 calendar:'M4 5h16v16H4zM4 10h16M8 3v4M16 3v4', chart:'M4 20V11M10 20V4M16 20v-7M2 20h20', bell:'M6 9a6 6 0 0 1 12 0c0 7 3 8 3 8H3s3-1 3-8M10 21h4',
 megaphone:'M3 10v4h4l10 5V5L7 10zM20 9q2 3 0 6M7 14l2 6', qr:'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM18 14h2M14 19v1',
 tent:'M12 4 2 20h20zM12 4l4 16M12 12l-4 8', check:'M5 12l5 5 9-10', x:'M6 6l12 12M18 6 6 18', doc:'M6 3h9l4 4v14H6zM15 3v5h4M9 13h7M9 17h7',
 cake:'M4 21V12h16v9zM4 16q4 3 8 0t8 0M12 12V8M12 3v2', award:'M12 3a6 6 0 1 0 0 12 6 6 0 0 0 0-12M9 14l-2 7 5-3 5 3-2-7', user:'M12 12a4.5 4.5 0 1 0 0-9 4.5 4.5 0 0 0 0 9M4 21a8 8 0 0 1 16 0',
 mail:'M3 5h18v14H3zM3 6l9 7 9-7', pin:'M12 22s7-7 7-12a7 7 0 0 0-14 0c0 5 7 12 7 12M12 8a2 2 0 1 0 0 4 2 2 0 0 0 0-4', fire:'M12 3c1 5 7 6 7 12a7 7 0 0 1-14 0c0-3 2-5 3-6 0 3 2 4 3 4 2-3-1-6 1-10',
 shield:'M12 3 4 6v6c0 5 4 8 8 9 4-1 8-4 8-9V6zM9 12l2 2 4-4', alert:'M12 3 2 20h20zM12 10v4M12 17v.5', plus:'M12 5v14M5 12h14', down:'M12 4v11M7 11l5 5 5-5M5 20h14',
 camera:'M4 8h4l2-3h4l2 3h4v12H4zM12 10a4 4 0 1 0 0 8 4 4 0 0 0 0-8', scan:'M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M4 12h16', menu:'M4 6h16M4 12h16M4 18h16', panel:'M3 4h18v16H3zM9 4v16',
 moon:'M21 13A9 9 0 1 1 11 3a7 7 0 0 0 10 10z', star:'M12 3l3 6 6 1-4 4 1 7-6-3-6 3 1-7-4-4 6-1z'
};
const ic = (n, c='') => `<svg class="ico ${c}" viewBox="0 0 24 24" aria-hidden="true"><path d="${P[n]||P.doc}"/></svg>`;

/* ---------- piezas reutilizables ---------- */
const C = 2 * Math.PI * 42;
const card = (cls, title, body, extra='') => `<section class="card rise ${cls}">${title ? `<div class="card__cab"><h2>${title}</h2>${extra}</div>` : ''}${body}</section>`;
const btn = (t, cls='btn-s', attr='') => `<button type="button" class="${cls}" ${attr || (/PDF|Descargar/.test(t) ? `data-doc="${t}"` : `data-toast="${t}"`)}>${t}</button>`;
const go = (t, v, cls='btn-s') => `<button type="button" class="${cls}" data-go="${v}">${t}</button>`;
const TAB = {};
const tabs = (v, list) => `<div class="seg seg--t">${list.map(([id,t],i)=>`<button type="button" data-go="${v}:${id}" aria-pressed="${(TAB[v]||list[0][0])===id}">${t}</button>`).join('')}</div>`;
const et = (t, k='n') => `<span class="et et--${k}">${t}</span>`;
const nuevo = et('Nuevo', 'n').replace('class="', 'class="nuevo ');
const spark = s => { const a=Math.min(...s), r=Math.max(...s)-a||1; return s.map((v,i)=>`${(i/(s.length-1)*100).toFixed(1)},${(27-(v-a)/r*24).toFixed(1)}`).join(' '); };
const kpis = list => `<div class="kpis">${list.map(([t,v,d,i,col,s]) => `<article class="card kpi kpi--${col} rise"><div class="kpi__top"><span class="kpi__lbl">${t}</span><span class="kpi__ico">${ic(i)}</span></div><div class="kpi__num">${v}</div><div class="kpi__pie"><span class="chip">${d}</span>${s?`<div class="spark-w"><svg viewBox="0 0 100 30" preserveAspectRatio="none"><polyline class="spark" pathLength="1" points="${spark(s)}"/></svg></div>`:''}</div></article>`).join('')}</div>`;
const bars = (vals, labs, unit='') => { const m=Math.max(...vals)*1.12||1; return `<div class="barras">${vals.map((v,i)=>`<div class="col" title="${v} ${unit}"><div class="barra ${v===Math.max(...vals)?'barra--top':''}" style="height:${Math.round(v/m*100)}%;--i:${i}"></div></div>`).join('')}</div><div class="eje">${labs.map(l=>`<span>${l}</span>`).join('')}</div>`; };
const donut = (parts, label) => { const tot=parts.reduce((a,p)=>a+p[1],0); let acc=0; return `<div class="donut-w"><div class="donut"><svg viewBox="0 0 100 100"><circle class="base" cx="50" cy="50" r="42"/></svg>${parts.map(([,v,c])=>{const l=v/tot*C, d=Math.max(l-4,0), s=`<svg viewBox="0 0 100 100"><circle class="val" cx="50" cy="50" r="42" style="--dash:${d} ${C-d};stroke:${c}" stroke-dashoffset="${-acc}"/></svg>`; acc+=l; return s;}).join('')}<div class="donut__c"><b>${tot}</b><span>${label}</span></div></div><ul class="leyenda">${parts.map(([t,v,c])=>`<li><i style="background:${c}"></i>${t}<small>${v}</small></li>`).join('')}</ul></div>`; };
const ring = (p, txt, col='var(--acc-2)') => { const l=Math.min(p,100)/100*C; return `<div class="ring__g"><svg viewBox="0 0 100 100"><circle class="base" cx="50" cy="50" r="42"/><circle class="val" cx="50" cy="50" r="42" style="--dash:${l} ${C-l};stroke:${col}"/></svg><b>${txt}</b></div>`; };
const COL = ['var(--teal)','var(--magenta-s)','var(--lila)','var(--amarillo)'];
const rings = list => `<div class="rings">${list.map(([n,p,m],i)=>`<div class="ring">${ring(p,p+'%',COL[i%4])}<div><strong>${n}</strong><small>Meta ${m}</small></div></div>`).join('')}</div>`;
const prog = list => `<ul class="prog">${list.map(([t,p,r,k],i)=>`<li><div class="prog__t"><span>${t}</span><small>${r??p+'%'}</small></div><div class="prog__b"><i class="${k||''}" style="--p:${Math.min(p,100)}%;--i:${i}"></i></div></li>`).join('')}</ul>`;
const rows = list => `<ul class="lista">${list.map(([i,c,t,s,r])=>`<li class="fila"><span class="burbuja-i tono-${c}">${ic(i,'ico--s')}</span><div class="fila__txt"><strong>${t}</strong><small>${s}</small></div>${r||''}</li>`).join('')}</ul>`;
const fechas = list => `<ul class="lista">${list.map(([d,m,t,s,r])=>`<li class="fila"><div class="fecha"><b>${d}</b><span>${m}</span></div><div class="fila__txt"><strong>${t}</strong><small>${s}</small></div>${r||''}</li>`).join('')}</ul>`;
const table = (h, b) => `<div class="scroll"><table class="tabla"><thead><tr>${h.map(x=>`<th>${x}</th>`).join('')}</tr></thead><tbody>${b.map(r=>`<tr>${r.map(x=>`<td>${x}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
const attention = list => `<div class="atn-c">${list.map(([i,c,t,a,v])=>`<article class="atn-c__i"><span class="burbuja-i tono-${c}">${ic(i)}</span><p>${t}</p>${v?go(a,v):btn(a)}</article>`).join('')}</div>`;
const hero = (kick, h, sub, acc='', lead='') => `<header class="hero rise">${lead}<div style="flex:1;min-width:16rem"><small>${kick}</small><h1>${h}</h1><p>${sub}</p></div><div class="acc">${acc}</div></header>`;
const hb = (t, i, light, v) => `<button type="button" class="hb ${light?'hb--l':''}" ${v?`data-go="${v}"`:`data-toast="${t}"`}>${ic(i)} ${t}</button>`;
const page = (t, sub, body, tag='', right='') => `<div class="pagh"><div><h1>${t}${tag}</h1><p>${sub}</p></div>${right}</div>${body}`;
const note = t => `<div class="nota-b">${t}</div>`;
const field = (l, v='', type='text', full) => `<label class="${full?'full':''}">${l}<input type="${type}" value="${v}"></label>`;
const sel = (l, o) => `<label>${l}<select>${o.map(x=>`<option>${x}</option>`).join('')}</select></label>`;

/* ---------- roles y menús ---------- */
const MOD = { campanas:['Campañas','megaphone'], donadores:['Donadores','users'], donaciones:['Donaciones','gift'], beneficiarios:['Beneficiarios','smile'], entregas:['Entregas','truck'], usuarios:['Usuarios','user'], inventario:['Inventario','box'], voluntarios:['Voluntarios','heart'], respaldos:['Respaldos','db'], fotos:['Fotos','camera'], cms:['Sitio web','globe'], gamificacion:['Gamificación','trophy'], planning:['Planning','calendar'], reportes:['Reportes','chart'], notificaciones:['Notificaciones','bell'] };
const GRUPOS = [['Gestión',['campanas','donadores','donaciones','beneficiarios','entregas','usuarios']],['Control',['inventario','voluntarios','respaldos']],['Sitio web',['cms']],['Extras',['fotos','gamificacion','planning','reportes','notificaciones']]];
const VE = {
  superadmin:Object.keys(MOD),
  directiva:['campanas','donaciones','entregas','usuarios','inventario','voluntarios','cms','fotos','gamificacion','planning','reportes','notificaciones'],
  tesoreria:['donadores','donaciones','beneficiarios','entregas','inventario','gamificacion','reportes','notificaciones'],
  coordinador:['campanas','entregas','inventario','voluntarios','fotos','gamificacion','planning','notificaciones'],
};
const SOLO_LECTURA = { directiva:['donaciones','entregas','inventario'], coordinador:['entregas','inventario'] };
const adminMenu = r => [['Principal',[['inicio','Dashboard','home']]], ...GRUPOS.map(([g,ms]) => [g, ms.filter(m=>VE[r].includes(m)).map(m=>[m,...MOD[m]])]).filter(g=>g[1].length)];

const ROLES = {
  superadmin:{n:'SuperAdmin', p:'Sistemas Uno', i:'SU', menu:adminMenu('superadmin')},
  directiva:{n:'Directiva', p:'Presidenta Prueba', i:'PP', menu:adminMenu('directiva')},
  tesoreria:{n:'Tesorería / Almacén', p:'Tesorera Prueba', i:'TP', menu:adminMenu('tesoreria')},
  coordinador:{n:'Coordinación', p:'Coordinadora Tlaxcala', i:'CT', menu:adminMenu('coordinador')},
  voluntario:{n:'Voluntario', p:'Ana Ejemplo', i:'AE', menu:[
    ['Principal',[['inicio','Inicio','home'],['avisos','Avisos','bell'],['actividades','Actividades','calendar'],['credencial','Mi credencial','qr']]],
    ['Mis logros',[['puntos','Mis puntos','star'],['premios','Premios','gift']]],
    ['Cuenta',[['perfil','Mi perfil','user']]]]},
  donador:{n:'Donador', p:'Donador de Ejemplo', i:'DE', menu:[
    ['Principal',[['inicio','Inicio','home'],['donaciones','Mis donaciones','gift'],['agradecimientos','Mis agradecimientos','heart'],['como','Cómo donar','pin']]],
    ['Cuenta',[['reconocimientos','Mis reconocimientos','award'],['perfil','Mi perfil','user']]]]},
};

/* ---------- datos de ejemplo ---------- */
const MESES=['Jul','Ago','Sep','Oct','Nov','Dic'];
const CAMP=[['Un juguete, una sonrisa',88,'300 piezas'],['Acopio de alimentos 2026',62,'500 kg'],['Re-Vístete',41,'200 prendas'],['Café con conciencia',27,'80 kg']];
const INV=[['Alimentos no perecederos',72,'72% · 3 lotes por caducar','warn'],['Ropa y calzado',55],['Medicamentos e higiene',14,'14% · stock bajo','bad'],['Útiles y materiales',38]];

/* ---------- dashboards administrativos ---------- */
const DASH = {
superadmin: () => hero('Panel principal','¿Cómo va todo?','Revisa las cuentas, la seguridad y las copias de la información.', hb('Crear respaldo','db',0,'respaldos')+hb('Ver usuarios','users',1,'usuarios'))
 + kpis([['Cuentas activas',41,'+3 este mes','users','lila',[30,33,35,36,38,39,41]],['Intentos fallidos hoy',3,'Revisar','shield','magenta',[1,0,2,1,0,1,3]],['Cuentas bloqueadas',0,'Sin cambios','alert','gris'],['Respaldos guardados',24,'Retención 365 días','db','azul',[18,19,20,22,23,24]]])
 + `<div class="g">`
 + card('c8','Accesos por día',bars([22,31,28,35,40,12,9],['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'],'accesos'))
 + card('c4','Cuentas por rol',donut([['Voluntarios',28,COL[0]],['Donadores',5,COL[2]],['Coordinación',2,'#3B8EDB'],['Directiva',2,COL[1]],['Tesorería',2,COL[3]],['Sistemas',2,'#4A4A68']],'cuentas'))
 + card('c7','Actividad reciente',table(['Hora','Evento','Cuenta','Resultado'],[['10:42','Inicio de sesión','coordinador',et('Correcto','ok')],['10:15','Contraseña incorrecta','voluntario',et('Fallido','bad')],['09:58','Cambio de estatus de usuario','directiva',et('Correcto','ok')],['02:00','Respaldo programado','sistema',et('Correcto','ok')]]))
 + card('c5','Estado del sistema',rows([['db','teal','Último respaldo','Domingo 02:00 · 18 MB',et('OK','ok')],['calendar','lila','Copia grande del año','31 de diciembre',et('En 8 días','w')],['shield','magenta','Intentos fallidos','3 hoy',et('Revisar','bad')]]))
 + `</div>`,

directiva: () => { const pend=Admin.db.usuarios.filter(u=>u.estatus==='PENDIENTE'), n=pend.length;
 return hero('Visión del colectivo','Hola, Presidenta',`128 beneficiarios atendidos este año. ${n?n+(n===1?' cuenta espera':' cuentas esperan')+' tu aprobación.':'No hay cuentas por aprobar.'}`, hb('Generar reporte','down',0,'reportes')+hb('Revisar solicitudes','users',1,'usuarios'))
 + attention([['heart','magenta',n===1?'1 cuenta por aprobar':n+' cuentas por aprobar','Revisar','usuarios'],['tent','amarillo','Candidatos a campamento por revisar (Bolsa 2)','Revisar','gamificacion:campamentos'],['chart','teal','Reporte mensual listo para generar','Generar','reportes']])
 + kpis([['Beneficiarios atendidos',128,'+8%','smile','magenta',[80,92,104,112,120,128]],['Voluntarios activos',46,'+5','heart','lila',[32,37,41,42,44,46]],['Campañas activas',3,'1 en borrador','megaphone','teal'],['Jornadas del mes',11,'+2','calendar','amarillo',[6,7,9,8,9,11]]])
 + `<div class="g">`
 + card('c7','Beneficiarios atendidos por mes',bars([14,19,17,26,23,29],MESES,'personas'))
 + card('c5','Metas de campañas',rings(CAMP),go('Campañas','campanas'))
 + card('c5','Cuentas por aprobar',n?rows(pend.map(u=>['user','magenta',`${u.nombre} ${u.apellido}`,u.email,go('Revisar','usuarios','btn-s btn-s--ok')])):vacio('Todo al día','No hay solicitudes pendientes.'),et(n+(n===1?' pendiente':' pendientes'),n?'bad':'ok'))
 + card('c4','Comparativo por sede',`<h3>Voluntarios</h3>${prog([['San Martín',60,'28'],['Tlaxcala',39,'18']])}<h3 style="margin-top:1rem">Jornadas del mes</h3>${prog([['San Martín',64,'7'],['Tlaxcala',36,'4']])}`)
 + card('c3','Próximas jornadas',fechas([['27','dic','Reforestación','San Martín · 10 pts'],['28','dic','Despensas','Tlaxcala · 15 pts'],['10','ene','Juguetes','San Martín · 20 pts']]),go('Planning','planning'))
 + `</div>`; },

tesoreria: () => { const DB=Admin.db, cola=DB.donaciones.filter(d=>d.estado==='recibida'), n=cola.length, quien=d=>{const x=DB.donadores.find(y=>y.id===d.id_donador)||{}; return x.razon_social||x.nombre_grupo||(x.nombre?`${x.nombre} ${x.apellido}`:'Anónimo');};
 return hero('Almacén y donaciones','Mesa de recepción',`${n} ${n===1?'donación espera':'donaciones esperan'} verificación y hay 1 categoría con stock bajo.`, `<button type="button" class="hb" data-nuevo="donaciones">${ic('plus')} Registrar donación</button><button type="button" class="hb hb--l" data-nuevo="entregas">${ic('truck')} Registrar entrega</button>`)
 + kpis([['Por verificar',n,'En la cola','gift','magenta'],['Artículos en inventario','1,400','En almacén','box','amarillo'],['Entregas del mes',23,'+18%','truck','teal',[10,13,16,19,23]],['Donadores registrados',31,'+4','users','gris',[20,23,26,29,31]]])
 + `<div class="g">`
 + card('c8','Cola de verificación',n?table(['Folio','Donador','Contenido',''],cola.map(d=>['#'+d.id,quien(d),`${d.producto}, ${d.cantidad} ${d.unidad_medida}`,go('Revisar','donaciones')])):vacio('Cola vacía','No hay donaciones por verificar.'),go('Ver todas','donaciones'))
 + card('c4','Existencias por categoría',prog(INV),go('Inventario','inventario'))
 + card('c5','Artículos: entradas por mes',bars([210,260,240,330,300,410],MESES,'artículos'))
 + card('c4','Estado de donaciones',donut([['Verificadas',31,COL[0]],['Recibidas',12,COL[3]],['Rechazadas',3,COL[1]]],'donaciones'))
 + card('c3','Por caducar',rows([['alert','amarillo','Lote de leche','15 días'],['alert','amarillo','Lote de atún','15 días'],['alert','amarillo','Lote de cereal','21 días']]))
 + `</div>`; },

coordinador: () => hero('Mi sede · Tlaxcala','Próxima jornada: Donación de despensas','28 de diciembre · 10:00 · 18 inscritos · la credencial abre a las 09:30', hb('Pase de lista QR / PIN','scan',0,'voluntarios:asistencia')+`<button type="button" class="hb hb--l" data-nuevo="actividades">${ic('plus')} Nueva jornada</button>`)
 + kpis([['Voluntarios de mi sede',18,'+3','heart','azul',[12,14,15,16,18]],['Asistencia promedio','87%','+4%','check','teal',[74,80,83,85,87]],['Jornadas del mes',4,'+1','calendar','lila',[2,3,3,4]],['Fotos por revisar',1,'Pendiente','camera','amarillo']])
 + `<div class="g">`
 + card('c5','Lista de la jornada',rows([['user','teal','Voluntario A','Inscrito',et('Pendiente','w')],['user','teal','Voluntario B','Inscrito',et('Pendiente','w')],['user','magenta','Voluntario C','2 faltas injustificadas',et('Sin campamento','bad')]])+note('Sin conexión: los registros se guardan en la app y se sincronizan después.'),go('Pasar lista','voluntarios:asistencia'))
 + card('c7','Asistentes por jornada',bars([12,15,11,17,14,18],['J1','J2','J3','J4','J5','J6'],'asistentes'))
 + card('c6','Fotos por revisar',note('Las fotos se toman desde la app. Aquí se revisan antes de usarlas.')+`<p style="margin-top:.8rem">${go('Revisar fotos','fotos','btn-p')}</p>`)
 + card('c6','Mi calendario',fechas([['28','dic','Donación de despensas','10:00 · 15 pts',et('Siguiente','w')],['11','ene','Reforestación','09:00 · 10 pts'],['18','ene','Taller comunitario','11:00 · 5 pts']]),go('Planning','planning'))
 + `</div>`,
};

/* ---------- portales del voluntario y del donador (portales.js) ---------- */
const esc = v => String(v??'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const vacio = (t, s) => `<div class="estado-full" style="margin:1.5rem auto"><img src="assets/img/mascota-iski-1.png" alt=""><h2>${t}</h2><p class="muted">${s}</p></div>`;
const qr = () => { let s=''; for(let y=0;y<21;y++)for(let x=0;x<21;x++){const f=(a,b)=>x>=a&&x<a+7&&y>=b&&y<b+7, c=f(0,0)?[0,0]:f(14,0)?[14,0]:f(0,14)?[0,14]:null; const on=c?(()=>{const d=Math.max(Math.abs(x-c[0]-3),Math.abs(y-c[1]-3));return d!==2;})():((x*7+y*13+x*y*3)%5<2); if(on)s+=`<rect x="${x}" y="${y}" width="1" height="1"/>`;} return `<svg viewBox="0 0 21 21" fill="#111" role="img" aria-label="Código QR de ejemplo">${s}</svg>`; };
const P_ = Portales({ ic, card, page, et, tabs, ring, rings, donut, prog, rows, fechas, kpis, hero, hb, go, btn, vacio, COL, CAMP, TAB, piezas: () => piezas(), render: () => render(), ir: (v, t) => { if (t) TAB[v] = t; vista = v; menu(false); render(); scrollTo(0, 0); } });
const { VOL, DON, ST, PERFIL_FORM } = P_;

/* ---------- navegación ---------- */
let rol='superadmin', vista='inicio', colaps=false;
const AVISOS = { admin:[['Aviso de ejemplo del sistema','Hace 1 h']] };
const piezas = () => ({ic,card,page,table,et,qr,yo:ROLES[rol].p,alPintar:marcarMenu});
function marcarMenu(){ const [id,n]=insignia(), a=id&&document.querySelector(`#nav [data-go="${id}"]`); if(!a) return; a.querySelector('.side__b')?.remove(); if(n) a.insertAdjacentHTML('beforeend',`<b class="side__b">${n}</b>`); }
const insignia = () => { if(rol==='voluntario') return ['avisos', P_.pendientes().length]; if(rol==='directiva') return ['usuarios', Admin.db.usuarios.filter(u=>u.estatus==='PENDIENTE').length]; if(rol==='tesoreria') return ['donaciones', Admin.db.donaciones.filter(d=>d.estado==='recibida').length]; return []; };
const menorDemo = () => Admin.db.usuarios.find(u=>u.id===6);
function permisoHTML(){ const u=menorDemo(), t={ sin_subir:['Falta tu permiso','w'], enviado:['Permiso en revisión','w'], rechazado:['Permiso rechazado','bad'], aprobado:['Permiso aprobado','ok'] }[u.permiso||'sin_subir'];
  return `<div class="permiso card"><h2>Permiso de tu mamá, papá o tutor ${et(...t)}</h2>${u.permiso==='rechazado'?`<p><strong>Motivo:</strong> ${esc(u.motivo_permiso)}</p>`:''}<p>1. Descarga la plantilla. 2. Llénenla y fírmenla. 3. Súbela en PDF (máximo 4 MB).</p><p><button type="button" class="btn-s" data-doc="plantilla de permiso">Descargar plantilla</button></p><label>Subir permiso firmado (PDF)<input type="file" accept="application/pdf,.pdf" data-permiso></label><p class="muted" id="permiso-msg" role="alert">${u.permiso==='enviado'?'Ya recibimos tu archivo. Puedes reemplazarlo.':''}</p></div>`; }
const estadoCuenta = () => rol==='voluntario' && ['revision','bloqueada','menor'].includes(ST.estado);

let ultima='';
function campanaNum(){ const b=document.querySelector('[data-campana]'); b.querySelector('.pto')?.remove(); const n = rol==='voluntario'||rol==='donador' ? P_.sinLeer(rol) : 0; if(n) b.insertAdjacentHTML('beforeend',`<span class="pto">${n}</span>`); }
function render(){
  Admin.usar(piezas());
  ROLES.voluntario.p = ST.estado==='menor'?'Luis Muestra':'Ana Ejemplo'; ROLES.voluntario.i = ST.estado==='menor'?'LM':'AE';
  const R=ROLES[rol], bloqueo=estadoCuenta();
  document.body.dataset.rol=rol;
  $('#nav').innerHTML = bloqueo ? '' : R.menu.map(([g,items])=>`<p class="side__gt">${g}</p>${items.map(([id,t,i])=>`<button type="button" class="side__a ${id===vista?'on':''}" data-go="${id}" title="${t}" ${id===vista?'aria-current="page"':''}>${ic(i)}<span>${t}</span>${insignia()[0]===id&&insignia()[1]?`<b class="side__b">${insignia()[1]}</b>`:''}</button>`).join('')}`).join('');
  $('#quien').innerHTML=`<span class="avatar">${R.i}</span><div><b>${R.p}</b><small>${R.n}</small></div><button type="button" class="icon-btn" data-ir="login.html" title="Cerrar sesión" aria-label="Cerrar sesión">${ic('x')}</button>`;
  $('#chip').textContent=R.n; $('#av').textContent=R.i;
  let html;
  if(bloqueo) html = `<div class="estado-full card"><img src="assets/img/mascota-iski-1.png" alt="">${ST.estado==='bloqueada'
      ? `<h1>Tu cuenta está bloqueada</h1><p>Pide el desbloqueo al colectivo y cuéntanos tu motivo.</p><p><a class="btn-p" href="https://wa.me/520000000000?text=Pido%20desbloquear%20mi%20cuenta.%20Motivo%3A%20">WhatsApp</a> <a class="btn-s" href="mailto:contacto@ejemplo.org?subject=Desbloqueo%20de%20cuenta&body=Mi%20motivo%3A%20">Correo</a></p>${et('Estatus: BLOQUEADO','bad')}`
      : `<h1>Tu cuenta está en revisión</h1><p>La Directiva revisa tu solicitud. Te avisaremos por correo.</p>${et('Estatus: PENDIENTE','w')}${ST.estado==='menor'?permisoHTML():''}`}<p><button type="button" class="btn-s" data-ir="login.html">Cerrar sesión</button></p></div>`;
  else if(rol==='voluntario') html=VOL[vista]();
  else if(rol==='donador') html=DON[vista]();
  else if(vista==='inicio') html=DASH[rol]();
  else html=null;
  const m=$('#main');
  if(html===null) Admin.abrir(m,vista,piezas(),rol,VE[rol]);
  else { Admin.salir(); const clave=[rol,vista,TAB[vista]||'',ST.estado].join('/'), quieto=clave===ultima; ultima=clave; m.classList.toggle('quieto',quieto);
    if(quieto){ const y=scrollY; m.classList.add('entra'); m.innerHTML=html; scrollTo(0,y); }
    else { m.classList.remove('entra'); m.innerHTML=html; requestAnimationFrame(()=>requestAnimationFrame(()=>m.classList.add('entra'))); }
    P_.alPintar(); }
  if(html===null) ultima='';
  marcarMenu(); campanaNum();
  $('#estados').hidden = rol!=='voluntario';
  $('#rol').value=rol; $('#estado').value=ST.estado;
  try{ history.replaceState(null,'',`#${rol}/${vista}`); }catch(err){}
}
function toast(t){ const d=document.createElement('div'); d.className='toast'; d.textContent=/ejemplo/.test(t)?t:`Maqueta: ${t}`; $('#toasts').append(d); setTimeout(()=>d.remove(),2800); }
function confeti(){ if(matchMedia('(prefers-reduced-motion: reduce)').matches) return; for(let i=0;i<70;i++){const s=document.createElement('i'); s.className='confeti'; s.style.cssText=`left:${Math.random()*100}vw;background:${['#0AAFA0','#E91E8C','#7C3AED','#FBBF24'][i%4]};animation-delay:${Math.random()*.6}s`; document.body.append(s); setTimeout(()=>s.remove(),3200);} }
const menu = on => { $('.side').classList.toggle('abierto',on); $('.velo-m').classList.toggle('on',on); };

document.addEventListener('click', e => {
  const b=e.target.closest('button,.velo-m'); if(!b) return; const d=b.dataset;
  if(b.classList.contains('velo-m')) return menu(false);
  if('campana' in d){ const dd=$('#avisos'); dd.hidden=!dd.hidden; if(!dd.hidden) dd.innerHTML = rol==='voluntario'||rol==='donador' ? P_.campana(rol) : '<div class="dd__cab">Notificaciones</div>'+AVISOS.admin.map(([t,h])=>`<div class="dd__n"><p><strong>${t}</strong><br><small>${h}</small></p></div>`).join(''); return; }
  $('#avisos').hidden=true;
  if('go' in d){ const [gv,gt]=d.go.split(':'); if(gt){ TAB[gv]=gt; Admin.tab(gv,gt); } else if(b.classList.contains('side__a')) delete TAB[gv]; vista=gv; ST.det=null; menu(false); render(); scrollTo(0,0); }
  else if('formP' in d){ const f=PERFIL_FORM[d.formP]; Admin.formulario(piezas(),{clave:d.formP,row:f.row(),titulo:f.titulo,boton:f.boton,mensaje:f.ok,alGuardar:x=>{ delete x.password; f.guarda(x); },al:render}); }
  else if('nuevo' in d){ const t=d.nuevo; vista=t==='actividades'?'planning':t; render(); scrollTo(0,0); Admin.nuevo(t); }
  else if('doc' in d){ const tit=b.closest('.card,tr')?.querySelector('h3,td')?.textContent||d.doc; Admin.descargar(b,'documento_ejemplo.pdf',tit,[ROLES[rol].p]); }
  else if('ir' in d) window.irA(d.ir);
  else if('print' in d) print();
  else if('toast' in d) toast(d.toast);
  else if(b.id==='abrir') menu(true);
  else if(b.id==='plegar') $('.app').classList.toggle('colapsado',colaps=!colaps);
  else if(b.id==='tema'){ const h=document.documentElement; h.dataset.theme=h.dataset.theme==='dark'?'light':'dark'; }
});
$('#rol').addEventListener('change',e=>{ rol=e.target.value; Admin.reiniciar(); vista='inicio'; ST.det=null; render(); scrollTo(0,0); });
document.addEventListener('change', e => { if(!e.target.matches('[data-permiso]')) return; const f=e.target.files[0]; if(!f) return;
  const mal = !/\.pdf$/i.test(f.name) ? 'Solo se acepta PDF.' : f.size>4*1048576 ? 'El archivo pesa más de 4 MB.' : '';
  if(mal){ $('#permiso-msg').textContent=mal; e.target.value=''; return; }
  menorDemo().permiso='enviado'; render(); Admin.sello('Permiso enviado'); });
$('#estado').addEventListener('change',e=>{ ST.estado=e.target.value; vista='inicio'; ST.det=null; render(); });

function desdeHash(){ const [r,v,s]=location.hash.slice(1).split('/'); if(ROLES[r]){ rol=r; vista=ROLES[r].menu.some(g=>g[1].some(i=>i[0]===v))?v:'inicio'; if(s) ST.estado=s; } render(); }
addEventListener('hashchange',desdeHash);
desdeHash();
})();

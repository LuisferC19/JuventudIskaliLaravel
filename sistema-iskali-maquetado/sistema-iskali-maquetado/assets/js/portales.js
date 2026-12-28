/* =====================================================================
   Juventud Iskali · portales del voluntario y del donador (maqueta).
   TODOS LOS DATOS SON DE EJEMPLO.
   ===================================================================== */
window.Portales = K => {
const { ic, card, page, et, tabs, ring, donut, prog, rows, fechas, kpis, hero, hb, go, btn, vacio, COL, CAMP, TAB } = K;
const DB = Admin.db, HOY = Admin.hoy, YO = 1;                       // Ana es la voluntaria 1
const esc = v => String(v??'').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const MES = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
const dm = f => [f.slice(8,10), MES[+f.slice(5,7)-1]];
const dia = f => dm(f).join(' ');
const hora = f => f.slice(11,16);
const antes30 = f => { const t = +f.slice(11,13)*60 + +f.slice(14,16) - 30; return `${String(Math.floor(t/60)).padStart(2,'0')}:${String(t%60).padStart(2,'0')}`; };

const ST = { estado:'normal', b1:45, sede:'Todas', f:{}, q:{}, leidas:new Set(),
  canjes:[{id:2,premio:'Termo Iskali',puntos:35,estado:'Pendiente',fecha:'2026-12-20'},{id:1,premio:'Playera Iskali',puntos:20,estado:'Entregado',fecha:'2026-11-29'}],
  inscrito:{ 1:true, 2:true },
  cod:{ 1:{momento:'abierto'}, 2:{momento:'espera'} } };          // un código por actividad
const B2 = 85, META = 100;
const PREM = [['Playera Iskali',20,29],['Termo Iskali',35,19]];
const PERFIL = {
  voluntario:{nombre:'Ana',apellido:'Ejemplo',email:'ana@ejemplo.test',telefono:'2480000201',sede:'tlaxcala',disponibilidad:'fines_semana'},
  donador:{nombre:'Donador de Ejemplo',email:'donador@ejemplo.test',telefono:'2480000009',tipo_persona:'fisica'} };
const TXT = { san_martin:'San Martín Texmelucan', tlaxcala:'Tlaxcala', ambas:'Ambas sedes', tiempo_completo:'Tiempo completo', entre_semana:'Entre semana', fines_semana:'Fines de semana', bajo_demanda:'Bajo demanda', fisica:'Persona', moral:'Empresa', grupo:'Grupo' };

/* ---------- piezas ---------- */
const misDatos = l => `<dl class="datos">${l.map(([k,v],i)=>`<div style="--i:${i}"><dt>${k}</dt><dd>${esc(v)}</dd></div>`).join('')}</dl>`;
/* tabla que en el celular se vuelve tarjetas */
const tabla = (cab, filas) => `<div class="scroll"><table class="tabla t-card"><thead><tr>${cab.map(x=>`<th>${x}</th>`).join('')}</tr></thead><tbody>${filas.map(([busca,celdas])=>`<tr data-busca="${esc(busca.toLowerCase())}">${celdas.map((c,i)=>`<td data-l="${cab[i]}">${c}</td>`).join('')}</tr>`).join('')}</tbody></table></div>`;
const buscador = (k, ph) => `<div class="herr"><label class="buscar">${ic('scan','ico--s')}<input type="search" data-busq="${k}" value="${esc(ST.q[k]||'')}" placeholder="${ph}" aria-label="${ph}"></label></div>`;
const filtros = (k, l) => `<div class="seg seg--w" role="group" aria-label="Filtrar">${l.map(([v,t])=>`<button type="button" data-p="filtro" data-k="${k}" data-v="${v}" aria-pressed="${(ST.f[k]??l[0][0])===v}">${t}</button>`).join('')}</div>`;
const sinRes = '<p class="sin-res muted" hidden>No encontramos nada. Prueba con otra palabra.</p>';
const boton = (t, p, id, cls='btn-s') => `<button type="button" class="${cls}" data-p="${p}" data-id="${id}">${t}</button>`;

/* ---------- anuncios ---------- */
const misAnuncios = () => DB.anuncios.filter(a => Admin.paraQuien(a).some(v => v.id === YO));
const abierto = a => a.cierra >= HOY;
const preguntas = () => misAnuncios().filter(a => a.tipo === 'pregunta');
const pendientes = () => preguntas().filter(a => abierto(a) && !a.resp[YO]);
const avisos = () => misAnuncios().filter(a => a.tipo === 'aviso');
const nuevos = () => avisos().filter(a => abierto(a) && !a.leidos.includes(YO));
const respuestaTxt = a => { const r = a.resp[YO]; return r ? [...r.op, r.libre].filter(Boolean).join(', ') : ''; };
const formResp = a => { const r = a.resp[YO] || { op:[], libre:'' };
  return `<form class="preg" data-resp="${a.id}" novalidate><strong>${esc(a.mensaje)}</strong><small class="muted">Cierra el ${dia(a.cierra)}${a.como==='libre'?'':' · puedes elegir varias'}</small>
  ${a.como==='libre'?'':`<div class="chips">${a.opciones.map(o=>`<label class="chip-op"><input type="checkbox" name="op" value="${esc(o)}" ${r.op.includes(o)?'checked':''}><span>${esc(o)}</span></label>`).join('')}</div>`}
  ${a.como==='opciones'?'':`<label class="preg__l">${a.como==='libre'?'Escribe tu día u hora':'Otro día u hora (opcional)'}<input name="libre" maxlength="80" value="${esc(r.libre)}" placeholder="Ej. sábado después de las 4"></label>`}
  <p class="preg__e" role="alert"></p><button type="submit" class="btn-p">${a.resp[YO]?'Guardar cambio':'Enviar respuesta'}</button></form>`; };

/* ---------- actividades ---------- */
const actividades = () => DB.actividades.filter(a => !['completada','cancelada'].includes(a.estado) && a.fecha_inicio.slice(0,10) >= HOY).sort((a,b)=>a.fecha_inicio.localeCompare(b.fecha_inicio));
const inscritas = () => ST.estado==='sinactividades' ? [] : actividades().filter(a => ST.inscrito[a.id]);
const cod = id => ST.cod[id] || (ST.cod[id] = { momento:'espera' });
const filaAct = a => `<li class="fila" data-busca="${esc((a.titulo+' '+TXT[a.zona]).toLowerCase())}"><div class="fecha"><b>${dm(a.fecha_inicio)[0]}</b><span>${dm(a.fecha_inicio)[1]}</span></div><div class="fila__txt"><strong>${esc(a.titulo)}</strong><small>${TXT[a.zona]} · ${hora(a.fecha_inicio)} · +${a.puntos} pts</small></div>${ST.inscrito[a.id]?et('Inscrito','ok'):''} ${boton('Ver detalle','act',a.id)}</li>`;
function verActividad(id) {
  const a = DB.actividades.find(x=>x.id===+id), ins = ST.inscrito[a.id];
  Admin.detalle({ titulo:a.titulo, sub:`${dia(a.fecha_inicio)} · ${TXT[a.zona]}`, icono:'calendar',
    cuerpo: Admin.bloque('De qué trata', `<p>${esc(a.descripcion || 'Ayuda con el colectivo en esta actividad (descripción de ejemplo).')}</p>`, 1)
      + Admin.bloque('Cuándo y dónde', Admin.datos([['Día',dia(a.fecha_inicio)],['Empieza',hora(a.fecha_inicio)],['Termina',a.fecha_fin?hora(a.fecha_fin):'Por confirmar'],['Sede',TXT[a.zona]],['Punto de encuentro','Por confirmar']]))
      + Admin.bloque('Antes de ir', Admin.datos([['Puntos','+'+a.puntos],['Qué llevar','Agua y ropa cómoda (ejemplo)'],['Tu estado',ins?'Inscrito':'Sin inscribirte']])),
    botones:[{ t: ins?'Cancelar inscripción':'Inscribirme', k:'btn-p', fn: async () => {
      if (!await Admin.confirmar({ titulo: ins?'¿Cancelar tu inscripción?':'¿Te inscribes?', texto:`${a.titulo} · ${dia(a.fecha_inicio)}`, icono: ins?'alert':'check', tono: ins?'magenta':'teal', ok: ins?'Sí, cancelar':'Inscribirme' })) return;
      ST.inscrito[a.id] = !ins; if (ins) delete ST.cod[a.id]; K.render(); Admin.sello(ins?'Inscripción cancelada':'¡Ya estás inscrito!', ins); } }] });
}

/* ---------- credencial: QR y PIN únicos por actividad ---------- */
const qr = semilla => { let n = semilla, s=''; const azar = () => (n = (n*48271) % 2147483647) / 2147483647;
  for(let y=0;y<21;y++)for(let x=0;x<21;x++){ const f=(a,b)=>x>=a&&x<a+7&&y>=b&&y<b+7, c=f(0,0)?[0,0]:f(14,0)?[14,0]:f(0,14)?[0,14]:null; const v=azar(); const on=c?Math.max(Math.abs(x-c[0]-3),Math.abs(y-c[1]-3))!==2:v<.45; if(on)s+=`<rect x="${x}" y="${y}" width="1" height="1"/>`; }
  return `<svg viewBox="0 0 21 21" fill="#111" role="img" aria-label="Código QR de ejemplo">${s}</svg>`; };
const resta = vence => { const s=Math.max(0,Math.round((vence-Date.now())/1000)); return `${Math.floor(s/3600)} h ${String(Math.floor(s/60)%60).padStart(2,'0')} min ${String(s%60).padStart(2,'0')} s`; };
function credencial(a) {
  const c = cod(a.id), cab = `<strong>${esc(a.titulo)}</strong><small class="muted">${dia(a.fecha_inicio)} · ${hora(a.fecha_inicio)} · ${TXT[a.zona]}</small>`;
  const cuerpo = c.momento==='usado' ? `<span class="burbuja-i tono-teal">${ic('check','ico--l')}</span><p><strong>Asistencia registrada</strong></p><small class="muted">Este código ya se usó.</small>`
    : c.momento==='vencido' ? `<span class="burbuja-i tono-magenta">${ic('alert','ico--l')}</span><p><strong>Tu código venció</strong></p><small class="muted">Avisa a tu coordinador.</small>`
    : c.momento==='espera' ? `<span class="burbuja-i tono-amarillo">${ic('calendar','ico--l')}</span><p>Se activa el <strong>${dia(a.fecha_inicio)} a las ${antes30(a.fecha_inicio)}</strong></p>`
    : !c.pin ? `<p>Ya puedes crear tu código.</p>${boton('Generar mi código','generar',a.id,'btn-p')}`
    : `<div class="qr-nuevo">${qr(c.semilla)}</div><div class="pin">${c.pin.slice(0,3)} ${c.pin.slice(3)}</div><small class="muted">PIN único de 6 dígitos · solo sirve una vez</small><span class="et et--w">Vence en <span data-cuenta="${a.id}">${resta(c.vence)}</span></span><div class="cred__bot">${btn('Imprimir','btn-s','data-print')}${btn('Descargar PDF','btn-p')}</div>`;
  const demo = `<div class="maq">Maqueta, para probar: ${[['espera','Falta tiempo'],['abierto','Ya se activó'],['vencido','Venció']].map(([v,t])=>`<button type="button" data-p="momento" data-id="${a.id}" data-v="${v}" aria-pressed="${c.momento===v}">${t}</button>`).join('')}${c.pin&&c.momento==='abierto'?`<button type="button" data-p="momento" data-id="${a.id}" data-v="usado">Simular pase de lista</button>`:''}</div>`;
  return card('c6 cred', null, cab + cuerpo + demo);
}
setInterval(() => document.querySelectorAll('[data-cuenta]').forEach(e => { const c = ST.cod[e.dataset.cuenta]; if (!c) return; if (c.vence <= Date.now()) { c.momento='vencido'; K.render(); } else e.textContent = resta(c.vence); }), 1000);

/* ---------- campañas ---------- */
const listaCamp = () => `<div class="camp">${CAMP.map(([n,p,m],i)=>`<button type="button" class="camp__i" data-p="campana" data-id="${i}">${ring(p,p+'%',COL[i%4])}<span><strong>${n}</strong><small>Meta ${m} · ver detalle</small></span></button>`).join('')}</div>`;
function verCampana(i) {
  const [n,p,m] = CAMP[i];
  Admin.detalle({ titulo:n, sub:`Llevamos ${p}% de la meta`, icono:'megaphone',
    cuerpo: Admin.bloque('De qué trata', `<p>Campaña del colectivo para juntar apoyo y llevarlo a quien lo necesita (descripción de ejemplo).</p>${prog([['Avance',p,`${p}% de ${m}`]])}`, 1)
      + Admin.bloque('Datos', Admin.datos([['Meta',m],['Cierra','Por confirmar'],['Estado','Activa']]))
      + Admin.bloque('Dónde entregar', Admin.datos([['San Martín Texmelucan','Horario por definir'],['Tlaxcala','Horario por definir']])),
    botones: document.body.dataset.rol==='donador' ? [{ t:'Avisar que voy a donar', k:'btn-p', fn: () => avisarDonar() }] : [] });
}

/* ---------- formularios del perfil y aviso de donación ---------- */
const AVISADOS = [];
const PERFIL_FORM = {
  perfilVol:{titulo:'Editar mis datos', row:()=>PERFIL.voluntario, guarda:d=>Object.assign(PERFIL.voluntario,d), ok:'Datos guardados'},
  perfilDon:{titulo:'Editar mis datos', row:()=>PERFIL.donador, guarda:d=>{ if(d.nombre&&d.nombre!==PERFIL.donador.nombre) PERFIL.donador.cambiado=true; Object.assign(PERFIL.donador,d); }, ok:'Datos guardados'},
  avisar:{titulo:'Avisar que voy a donar', row:()=>undefined, ok:'Aviso enviado', boton:'Enviar aviso', guarda:d=>{ const id = Date.now(); AVISADOS.unshift({ id, ...d });
    DB.notificaciones.unshift({ id, nivel:'baja', tipo:'Donaciones', asunto:'Un donador avisó que va a donar', mensaje:`${d.categoria}, ${d.cantidad}. Llega el ${Admin.fecha(d.fecha)}.`, fecha:HOY, leida:false, ir:'donaciones' }); }} };
function avisarDonar() { const f = PERFIL_FORM.avisar; Admin.formulario(K.piezas(), { clave:'avisar', titulo:f.titulo, boton:f.boton, mensaje:f.ok, alGuardar:f.guarda, al:K.render }); }
const bAvisar = (cls='btn-p') => `<button type="button" class="${cls}" data-p="avisar">${ic('plus','ico--s')} Avisar que voy a donar</button>`;

/* ---------- portal del voluntario ---------- */
const bolsas = () => `<div class="gran"><div class="bolsa">${ring(ST.b1/60*100,ST.b1,'var(--teal)')}<strong>Bolsa 1 · Canjeables</strong><small class="muted">Se gastan al canjear premios.</small></div><div class="bolsa">${ring(B2/META*100,B2,'var(--magenta-s)')}<strong>Bolsa 2 · Campamento</strong><small class="muted">No baja al canjear. Meta: ${META}. Las penalizaciones restan en ambas.</small></div></div>`;
const sinActividad = () => `<div class="sin-act">${vacio('Aún no tienes actividad','Inscríbete en una para verla aquí.')}<p>${go('Ver actividades','actividades:disponibles','btn-p')}</p></div>`;
const proxima = () => { const a = inscritas().find(x => cod(x.id).momento!=='usado'); return a ? `<ul class="lista">${filaAct(a)}</ul><p class="muted">Tu código se activa 30 minutos antes y dura 2 horas.</p><p>${go('Abrir credencial','credencial','btn-p')}</p>` : sinActividad(); };

const VOL = {
inicio: () => { const p = pendientes(), n = p.length;
  return hero('Portal del voluntario','¡Hola, Ana!', `Tienes ${ST.b1} puntos para canjear y te faltan ${META-B2} para campamento.`, hb('Mi credencial','qr',0,'credencial')+hb('Ver actividades','calendar',1,'actividades'), `<img src="assets/img/mascota-iski-1.png" alt="" style="height:7.5rem;border-radius:18px;background:#fff;padding:.3rem">`)
  + `<div class="g">`
  + (n ? card('c12 porc',`Te ${n===1?'falta':'faltan'} ${n} por contestar`, `<div class="pregs">${p.map(formResp).join('')}</div>`, go('Ver avisos','avisos')) : card('c12',null,`<div class="al-dia">${ic('check','ico--l')}<strong>No tienes preguntas pendientes.</strong>${go('Ver avisos','avisos')}</div>`))
  + card('c7','Mis dos bolsas',bolsas(),go('Ver movimientos','puntos:movimientos'))
  + card('c5','Próxima actividad', proxima())
  + `<div class="c12 acciones">${[['actividades:disponibles','calendar','Inscribirme'],['premios:catalogo','gift','Canjear premio'],['puntos:campamentos','tent','Campamentos'],['puntos:diplomas','award','Mis diplomas']].map(([v,i,t])=>`<button class="tile" data-go="${v}">${ic(i,'ico--l')}${t}</button>`).join('')}</div></div>`; },

avisos: () => { const f = ST.f.avisos || 'pend';
  const l = f==='pend' ? pendientes() : f==='cont' ? preguntas().filter(a=>a.resp[YO]) : f==='avisos' ? avisos() : preguntas().filter(a=>!abierto(a) && !a.resp[YO]);
  const item = a => { if (f==='pend') return `<div class="card rise" data-busca="${esc(a.mensaje.toLowerCase())}">${formResp(a)}</div>`;
    const pill = a.tipo==='aviso' ? (abierto(a)&&!a.leidos.includes(YO) ? et('Nuevo','ok') : et('Leído','n')) : a.resp[YO] ? et(abierto(a)?'Contestada':'Cerrada', abierto(a)?'ok':'n') : et('No contestaste','bad');
    const sub = a.tipo==='aviso' ? `${esc(a.por)} · ${dia(a.creado)}` : a.resp[YO] ? `Tu respuesta: ${esc(respuestaTxt(a))}` : `Cerró el ${dia(a.cierra)}`;
    const accion = a.tipo==='aviso' ? boton('Abrir','aviso',a.id) : a.resp[YO] && abierto(a) ? boton('Cambiar respuesta','cambiar',a.id) : '';
    return `<div class="card rise fila-av" data-busca="${esc(a.mensaje.toLowerCase())}"><div class="fila__txt"><strong>${esc(a.mensaje)}</strong><small>${sub}</small></div>${pill}${accion}</div>`; };
  const vac = { pend:['Todo contestado','No te falta ninguna pregunta.'], cont:['Aún no contestas ninguna','Aquí verás tus respuestas.'], avisos:['Sin avisos','Aquí llegan los recordatorios.'], cerr:['Nada por aquí','No se te pasó ninguna.'] }[f];
  return page('Avisos','Preguntas y recordatorios del colectivo.', filtros('avisos',[['pend',`Por contestar · ${pendientes().length}`],['cont','Contestadas'],['avisos',`Avisos${nuevos().length?` · ${nuevos().length} nuevo${nuevos().length>1?'s':''}`:''}`],['cerr','Sin contestar']]) + buscador('avisos','Buscar en avisos…') + (l.length?`<div class="lista-av">${l.map(item).join('')}</div>${sinRes}`:vacio(...vac))); },

credencial: () => { const l = inscritas();
  return page('Mi credencial','Un código para cada actividad. Muéstralo al coordinador.', l.length ? `<div class="g">${l.map(credencial).join('')}</div><div class="nota-b">Tu código se activa 30 minutos antes y dura 2 horas. Solo sirve una vez.</div>` : sinActividad()); },

actividades: () => { const t=TAB.actividades||'disponibles', bar=tabs('actividades',[['disponibles','Disponibles'],['inscritas','Inscritas'],['historial','Historial']]);
  const head='Inscríbete, revisa lo que viene y tu asistencia.';
  if(t==='historial') return page('Actividades',head, bar+buscador('hist','Buscar actividad…')+card('',null,tabla(['Fecha','Actividad','Asistencia','Puntos'],[['13 dic','Acopio de ropa','Asistió','ok','+10'],['06 dic','Reforestación','Faltó','bad','−5'],['29 nov','Taller','Retardo','w','+5 / −2']].map(([f,a,e,k,p])=>[a+' '+e,[f,a,et(e,k),p]]))+sinRes));
  const todas = ST.estado==='sinactividades' ? [] : t==='inscritas' ? inscritas() : actividades().filter(a=>ST.sede==='Todas'||TXT[a.zona]===ST.sede);
  const sedes = t==='inscritas' ? '' : `<div class="seg seg--w">${['Todas','San Martín Texmelucan','Tlaxcala'].map(s=>`<button data-p="sede" data-v="${s}" aria-pressed="${ST.sede===s}">${s==='San Martín Texmelucan'?'San Martín':s}</button>`).join('')}</div>`;
  const vac = t==='inscritas' ? vacio('No tienes actividades inscritas','Elige una en Disponibles.') : vacio('Sin actividades próximas','No hay convocatorias abiertas por ahora.');
  return page('Actividades',head, bar+sedes+buscador('act','Buscar actividad…')+(todas.length?card('',null,`<ul class="lista">${todas.map(filaAct).join('')}</ul>${sinRes}`):vac)); },

puntos: () => { const t=TAB.puntos||'movimientos', f=ST.f.mov||'todos';
  const mov = [['13 dic','Asistencia','ok','Acopio de ropa','+10','+10'],['06 dic','Penalización','bad','Inasistencia','−5','−5'],['29 nov','Canje','n','Playera Iskali','−20','0'],['20 nov','Ajuste','w','Corrección de coordinación','+5','+5']].filter(m=>f==='todos'||m[1]===f);
  const body = t==='campamentos' ? `<div class="g">`+card('c5','Tu avance',`<div class="gran">${ring(85,'85%','var(--magenta-s)')}<div><strong>${B2} puntos en Bolsa 2</strong><br><small class="muted">Sin bloqueo por faltas (1 de 2)</small></div></div>`)+card('c7','Campamentos abiertos',rows([['tent','teal','Campamento de invierno (ejemplo)','Umbral 80 · cupo 30',et('Calificas','ok')],['tent','amarillo','Campamento de primavera (ejemplo)','Umbral 100 · ambas sedes',et('Te faltan 15','w')]]))+`</div>`
  : t==='ranking' ? card('','Tabla de posiciones',tabla(['Lugar','Voluntario','Puntos'],[['1','Luis M.','120'],['2','Sofía R.','105'],['3','Ana E. (tú)','85'],['4','Carlos P.','70']].map(r=>[r[1],r]))+'<p class="muted" style="margin-top:.6rem">Cuenta la Bolsa 2. Solo se ve el nombre y la inicial del apellido.</p>')
  : t==='diplomas' ? `<div class="items">`
    +card('insig',null,`<img src="assets/img/mascota-iski-1.png" alt="" style="width:5rem"><h3>Tarjeta de cumpleaños</h3><small class="muted">Felicitación del colectivo</small>${btn('Descargar tarjeta','btn-p')}`)
    +card('insig',null,`<span class="burbuja-i tono-amarillo">${ic('award','ico--l')}</span><h3>Reconocimiento</h3><small class="muted">Jornada destacada · Acopio de alimentos</small>${btn('Descargar PDF','btn-p')}`)
    +card('insig',null,`<span class="burbuja-i tono-teal">${ic('tent','ico--l')}</span><h3>Reconocimiento de campamento</h3><small class="muted">Disponible al asistir</small>${et('Pendiente','w')}`)+`</div>`
  : card('',null,bolsas())+card('','Historial de movimientos',filtros('mov',[['todos','Todos'],['Asistencia','Asistencias'],['Penalización','Penalizaciones'],['Canje','Canjes'],['Ajuste','Ajustes']])+buscador('mov','Buscar movimiento…')+tabla(['Fecha','Tipo','Motivo','Bolsa 1','Bolsa 2'],mov.map(([d,tp,k,m,a,b])=>[tp+' '+m,[d,et(tp,k),m,a,b]]))+sinRes);
  return page('Mis puntos','Tus bolsas, campamentos y diplomas.', tabs('puntos',[['movimientos','Movimientos'],['campamentos','Campamentos'],['ranking','Ranking'],['diplomas','Diplomas']])+body); },

premios: () => { const t=TAB.premios||'catalogo', f=ST.f.canje||'todos';
  const l = ST.canjes.filter(c=>f==='todos'||c.estado===f);
  const body = t==='canjes' ? filtros('canje',[['todos','Todos'],['Pendiente','Pendientes'],['Validado','Validados'],['Entregado','Entregados']])+card('',null,l.length?tabla(['Premio','Puntos','Estado','Detalle'],l.map(c=>[c.premio,[c.premio,c.puntos,et(c.estado,c.estado==='Entregado'?'ok':'w'),boton('Ver','canjeVer',c.id)]])):'<p class="muted">No hay canjes en este estado.</p>')+'<div class="nota-b">Tu canje pasa por: Pendiente, Validado y Entregado.</div>'
  : `<div class="items">${PREM.map(([n,c,s],i)=>card('insig',null,`<span class="burbuja-i tono-lila">${ic('gift','ico--l')}</span><h3>${n}</h3><p>${et(c+' pts','w')} <small class="muted">${s} disponibles</small></p><button type="button" class="btn-p" data-p="canje" data-id="${i}" ${ST.b1<c?'disabled style="opacity:.5"':''}>Canjear</button>`)).join('')}</div>`;
  return page('Premios',`Saldo disponible: ${ST.b1} puntos de Bolsa 1.`, tabs('premios',[['catalogo','Catálogo'],['canjes','Mis canjes']])+body); },

perfil: () => page('Mi perfil','Tus datos y privacidad.', `<div class="g">`
  +card('c12','Mis datos',misDatos([['Nombre',`${PERFIL.voluntario.nombre} ${PERFIL.voluntario.apellido}`],['Correo',PERFIL.voluntario.email],['Sede',TXT[PERFIL.voluntario.sede]],['Teléfono',PERFIL.voluntario.telefono],['Disponibilidad',TXT[PERFIL.voluntario.disponibilidad]]])+'<p class="muted" style="margin-top:.6rem">Puedes cambiar tu teléfono, disponibilidad, foto y contraseña.</p>','<button type="button" class="btn-p" data-form-p="perfilVol">Editar</button>')
  +card('c12','Privacidad',rows([['shield','teal','Aviso de privacidad','Aceptado el 02/08/2026','<button type="button" class="btn-s" data-ir="privacidad.html">Ver</button>']]))
  +`</div>`),
};

/* ---------- portal del donador ---------- */
const DONS = [
  {id:4,f:'18 dic',c:'Alimentos',d:'Arroz, 50 kg',e:'Verificada',k:'ok',punto:'San Martín Texmelucan'},
  {id:3,f:'02 dic',c:'Ropa',d:'18 prendas',e:'Recibida',k:'w',punto:'Tlaxcala'},
  {id:2,f:'15 nov',c:'Útiles',d:'40 piezas',e:'Verificada',k:'ok',punto:'San Martín Texmelucan'},
  {id:1,f:'03 nov',c:'Medicamentos',d:'6 cajas caducadas',e:'Rechazada',k:'bad',punto:'Tlaxcala'}];
function verDonacion(id) {
  const x = DONS.find(d=>d.id===+id), rech = x.e==='Rechazada';
  Admin.detalle({ titulo:x.d, sub:`${x.c} · ${x.f}`, icono:'gift',
    cuerpo: Admin.bloque('¿En qué va?', Admin.camino([['Recibida','Llegó al punto de acopio'],['Verificada','La revisamos'],['Entregada','Llegó a quien la necesita']], x.e==='Recibida'?1:2, rech), 1)
      + Admin.bloque('Datos', Admin.datos([['Categoría',x.c],['Detalle',x.d],['Fecha',x.f],['Punto de acopio',x.punto],['Estado',x.e]]))
      + Admin.bloque('Comprobante', `<p>${x.e==='Verificada'?'Ya puedes descargarlo.':rech?'Las donaciones rechazadas no tienen comprobante.':'El comprobante aparece cuando tu donación se verifica.'} No es un comprobante fiscal.</p>`),
    botones: x.e==='Verificada' ? [{ t:'Descargar PDF', k:'btn-p', cerrar:false, fn: el => Admin.descargar(el,'comprobante.pdf','Comprobante de donación',[PERFIL.donador.nombre, x.d, x.f, 'No es un comprobante fiscal.']) }] : [] });
}
const nivel = () => `<div class="gran"><span class="medalla" style="background:#8A96A3">P</span><div style="min-width:14rem;flex:1"><strong>Nivel Plata · 320 puntos</strong><small class="muted" style="display:block">Faltan 180 para Oro (500)</small>${prog([['Hacia Oro',55,'320 / 500']])}</div></div>`;
const DUDAS = `<button type="button" class="btn-s" data-toast="abre WhatsApp o correo del colectivo (dato del CMS)">¿Dudas? Escríbenos</button>`;
const CAT = [['Alimentos',12,COL[0]],['Ropa',6,COL[2]],['Útiles',4,COL[3]],['Medicamentos',2,COL[1]]];
const DON = {
inicio: () => hero('Portal del donador','Gracias por sumar','Nivel Plata · última donación: 18 de diciembre (arroz, 50 kg)', `<button type="button" class="hb" data-p="avisar">${ic('plus')} Avisar que voy a donar</button>`+hb('Cómo donar','pin',1,'como'), `<span class="medalla" style="background:#8A96A3">P</span>`)
 + kpis([['Donaciones hechas',24,'Este año','gift','gris',[2,5,9,14,19,24]],['Puntos de nivel',320,'Plata','award','lila'],['Última donación','18 dic','Arroz, 50 kg','box','teal'],['Campañas activas',4,'En acopio','megaphone','magenta']])
 + `<div class="g">`+card('c7','Tu nivel',nivel(),go('Ver reconocimientos','reconocimientos'))+card('c5','Lo que has donado',donut(CAT,'donaciones'))+card('c12','Campañas activas',listaCamp(),go('Cómo apoyar','como'))+`</div><div>${DUDAS}</div>`,
donaciones: () => { const f=ST.f.don||'todas', l=DONS.filter(d=>f==='todas'||d.e===f);
  const av = AVISADOS.length ? card('','Avisos que enviaste',`<ul class="lista">${AVISADOS.map(a=>`<li class="fila"><div class="fila__txt"><strong>${esc(a.categoria)} · ${esc(a.cantidad)}</strong><small>Llevas el ${Admin.fecha(a.fecha)} a ${TXT[a.punto]}</small></div>${et('Enviado','w')}${boton('Cancelar','cancelarAviso',a.id)}</li>`).join('')}</ul>`) : '';
  return page('Mis donaciones','Historial de lo que has donado.', av + filtros('don',[['todas','Todas'],['Verificada','Verificadas'],['Recibida','Recibidas'],['Rechazada','Rechazadas']]) + buscador('don','Buscar donación…')
    + card('',null,l.length?tabla(['Fecha','Categoría','Detalle','Estado','Ver'],l.map(x=>[`${x.c} ${x.d}`,[x.f,x.c,x.d,et(x.e,x.k),boton('Ver detalle','donacion',x.id)]]))+sinRes:'<p class="muted">No hay donaciones en este estado.</p>')
    + `<div class="nota-b">El comprobante aparece cuando tu donación se verifica. No es un comprobante fiscal.</div><div class="acc-p">${bAvisar()}${DUDAS}</div>`); },
como: () => page('Cómo donar','Campañas, puntos de acopio y lo que más hace falta.', `<div class="acc-p">${bAvisar()}</div><div class="g">`+card('c12','Campañas activas',listaCamp()+'<p class="muted" style="margin-top:.8rem">Participaste en: Acopio de alimentos 2026.</p>')+card('c4','Categorías que recibimos',rows([['box','teal','Alimentos no perecederos','Sin caducar'],['box','lila','Ropa y calzado','Limpio y en buen estado'],['box','magenta','Medicamentos e higiene','Vigentes y cerrados'],['box','amarillo','Útiles y materiales','Nuevos o seminuevos']]))+card('c4','Puntos de acopio',rows([['pin','teal','San Martín Texmelucan','Dirección y horario por definir'],['pin','lila','Tlaxcala','Dirección y horario por definir']]))+card('c4','Prioritarios hoy',prog([['Medicamentos e higiene',14,'Urgente','bad'],['Útiles',38,'Se necesita','warn']]))+`</div><div>${DUDAS}</div>`),
agradecimientos: () => { const todos=DB.agradecimientos.filter(g=>g.id_donador===1), n=todos.filter(g=>!g.leido).length, f=ST.f.gr||'todos', l=todos.filter(g=>f==='todos'||(f==='nuevos'?!g.leido:g.leido));
  return page('Mis agradecimientos', n?`Tienes ${n} sin leer.`:'Lo que se logró con tu ayuda.', filtros('gr',[['todos','Todos'],['nuevos','Sin leer'],['leidos','Leídos']]) + (l.length?`<div class="g">${l.map(g=>card('c6 gracias',null,`<img src="${g.imagen||'assets/img/imagen-prueba.jpg'}" alt="Foto de la entrega"><h3>¡Gracias, ${esc(PERFIL.donador.nombre)}!</h3><p>${esc(g.motivo)} · ${Admin.fecha(g.fecha)}</p><p>${g.leido?et('Leído','n'):et('Nuevo','ok')}</p>${boton('Ver completo','gracias',g.id,'btn-p')}`)).join('')}</div>`:vacio('Nada por aquí','Aparecen cuando tu donación se entrega.'))); },
reconocimientos: () => page('Mis reconocimientos','Tu nivel, insignias y diplomas.', card('',null,nivel()+tabla(['Nivel','Puntos'],[['Bronce','0 – 99'],['Plata (actual)','100 – 499'],['Oro','500 – 999'],['Diamante','1000 o más']].map(r=>[r[0],r])))
  +`<div class="g">`+card('c5','Insignias',`<div class="items items--s">${['Primera donación','Aliado constante'].map(n=>`<div class="insig"><span class="burbuja-i tono-amarillo">${ic('award','ico--l')}</span><strong>${n}</strong><small>Obtenida</small></div>`).join('')}</div>`)
  +card('c7','Diplomas de agradecimiento',tabla(['Folio','Motivo','Archivo'],[['JI-DON-EJEMPLO-001','Arroz, 50 kg'],['JI-DON-EJEMPLO-002','Útiles']].map(r=>[r.join(' '),[...r,btn('PDF')]]))+'<p class="muted" style="margin-top:.6rem">PDF con folio y marca de agua.</p>')+`</div>`),
perfil: () => page('Mi perfil','Datos y privacidad.', `<div class="g">`+card('c12','Mis datos',misDatos([['Nombre o razón social',PERFIL.donador.nombre],['Correo (no se cambia)',PERFIL.donador.email],['Tipo de donador (no se cambia)',TXT[PERFIL.donador.tipo_persona]],['Teléfono',PERFIL.donador.telefono]]),'<button type="button" class="btn-p" data-form-p="perfilDon">Editar</button>')+card('c12','Privacidad',rows([['shield','teal','Aviso de privacidad','Aceptado el 05/09/2026','<button type="button" class="btn-s" data-ir="privacidad.html">Ver</button>']]))+`</div>`),
};

/* ---------- campana ---------- */
function notas(rol) {
  if (rol==='donador') return [
    ...DB.agradecimientos.filter(g=>g.id_donador===1).map(g=>({k:'g'+g.id, t:'Tienes un agradecimiento', s:g.motivo, ir:'agradecimientos', nuevo:!g.leido && !ST.leidas.has('g'+g.id)})),
    {k:'d1', t:'Tu donación fue verificada', s:'Arroz, 50 kg', ir:'donaciones', nuevo:!ST.leidas.has('d1')},
    {k:'d2', t:'Tienes un diploma disponible', s:'Útiles', ir:'reconocimientos', nuevo:!ST.leidas.has('d2')}];
  return [
    ...pendientes().map(a=>({k:'q'+a.id, t:'Falta tu respuesta', s:a.mensaje, ir:'avisos', f:'pend', nuevo:true})),
    ...nuevos().map(a=>({k:'a'+a.id, t:'Aviso nuevo', s:a.mensaje, ir:'avisos', f:'avisos', nuevo:true})),
    {k:'c1', t:'Tu canje está pendiente', s:'Termo Iskali', ir:'premios', tab:'canjes', nuevo:!ST.leidas.has('c1')}];
}
const sinLeer = rol => notas(rol).filter(n=>n.nuevo).length;
const campana = rol => { const l = notas(rol); return `<div class="dd__cab">Notificaciones ${l.some(n=>n.nuevo)?'<button type="button" class="btn-s" data-p="leerTodo">Marcar leídas</button>':''}</div>`+l.map(n=>`<button type="button" class="dd__n dd__b" data-p="nota" data-id="${n.k}"><span class="p ${n.nuevo?'':'l'}"></span><span><strong>${n.t}</strong><br><small>${esc(n.s)}</small></span></button>`).join(''); };

/* ---------- acciones ---------- */
function abrirAviso(id) { const a = DB.anuncios.find(x=>x.id===+id); if (!a.leidos.includes(YO)) a.leidos.push(YO); K.render();
  Admin.detalle({ titulo:a.mensaje, sub:`Aviso de ${a.por} · ${dia(a.creado)}`, icono:'bell', cuerpo: Admin.bloque('Aviso', `<p>${esc(a.mensaje)}</p>`, 1) }); }
document.addEventListener('click', async e => {
  const b = e.target.closest('[data-p]'); if (!b) return; const { p, id, v, k } = b.dataset, rol = document.body.dataset.rol;
  if (p==='filtro') { ST.f[k]=v; K.render(); }
  else if (p==='sede') { ST.sede=v; K.render(); }
  else if (p==='act') verActividad(id);
  else if (p==='campana') verCampana(+id);
  else if (p==='donacion') verDonacion(id);
  else if (p==='avisar') avisarDonar();
  else if (p==='aviso') abrirAviso(id);
  else if (p==='cambiar') { const a = DB.anuncios.find(x=>x.id===+id), c = Admin.detalle({ titulo:'Cambiar respuesta', sub:`Puedes cambiarla hasta el ${dia(a.cierra)}`, icono:'bell', cuerpo:`<section class="card ancho">${formResp(a)}</section>` }); c.querySelector('[data-resp]').dataset.capa='1'; }
  else if (p==='momento') { const c = cod(+id); c.momento=v; if (v==='espera') delete c.pin; if (v==='abierto' && c.vence<=Date.now()) c.vence=Date.now()+7200e3; K.render(); if (v==='usado') Admin.sello('Asistencia registrada'); }
  else if (p==='generar') { const c = cod(+id); if (c.pin) return; c.pin=String(100000+crypto.getRandomValues(new Uint32Array(1))[0]%900000); c.semilla=+c.pin*7+ +id; c.vence=Date.now()+7200e3; K.render(); Admin.sello('¡Código listo!'); }
  else if (p==='canje') { const [n,costo]=PREM[id]; if (ST.b1<costo) return; if (!await Admin.confirmar({titulo:`¿Canjear ${n}?`,texto:`Se descontarán ${costo} puntos de la Bolsa 1. La Bolsa 2 no cambia.`,icono:'gift',tono:'teal',ok:'Confirmar canje'})) return; ST.b1-=costo; ST.canjes.unshift({id:Date.now(),premio:n,puntos:costo,estado:'Pendiente',fecha:HOY}); K.render(); Admin.sello('¡Canje solicitado!'); }
  else if (p==='canjeVer') { const c = ST.canjes.find(x=>x.id===+id), i = ['Pendiente','Validado','Entregado'].indexOf(c.estado);
    Admin.detalle({ titulo:c.premio, sub:`Canje del ${Admin.fecha(c.fecha)}`, icono:'gift', cuerpo: Admin.bloque('¿En qué va?', Admin.camino([['Pendiente','Lo pediste'],['Validado','Ya se aprobó'],['Entregado','Ya es tuyo']], i===2?3:i), 1) + Admin.bloque('Datos', Admin.datos([['Premio',c.premio],['Puntos',c.puntos],['Estado',c.estado]])),
      botones:[{t:'Descargar comprobante', k:'btn-p', cerrar:false, fn: el => Admin.descargar(el,'canje.pdf','Comprobante de canje',[c.premio, c.puntos+' puntos', c.estado])}] }); }
  else if (p==='gracias') { const g = DB.agradecimientos.find(x=>x.id===+id); g.leido=true; K.render();
    Admin.detalle({ titulo:'¡Gracias!', sub:g.motivo, icono:'heart', cuerpo:`<section class="card ancho gracias"><img src="${g.imagen||'assets/img/imagen-prueba.jpg'}" alt="Foto de la entrega"><p>Tu donación ya llegó a quien la necesitaba. Gracias por caminar con nosotros.</p></section>`,
      botones:[{t:'Descargar', k:'btn-p', cerrar:false, fn: el => Admin.descargar(el,'agradecimiento.pdf','Agradecimiento',[PERFIL.donador.nombre, g.motivo])},{t:'Marcar como no leído', fn:()=>{ g.leido=false; K.render(); }}] }); }
  else if (p==='cancelarAviso') { if (!await Admin.confirmar({titulo:'¿Cancelar este aviso?',texto:'Ya no te esperaremos ese día.',ok:'Sí, cancelar'})) return; const i = AVISADOS.findIndex(a=>a.id===+id); AVISADOS.splice(i,1); const j = DB.notificaciones.findIndex(n=>n.id===+id); if (j>=0) DB.notificaciones.splice(j,1); K.render(); Admin.sello('Aviso cancelado', true); }
  else if (p==='leerTodo') { notas(rol).forEach(n=>ST.leidas.add(n.k)); if (rol==='donador') DB.agradecimientos.forEach(g=>{ if(g.id_donador===1) g.leido=true; }); else avisos().forEach(a=>a.leidos.includes(YO)||a.leidos.push(YO)); K.render(); }
  else if (p==='nota') { const n = notas(rol).find(x=>x.k===id); if (!n) return; ST.leidas.add(n.k); if (n.f) ST.f.avisos=n.f; K.ir(n.ir, n.tab); }
});
/* contestar una pregunta */
document.addEventListener('submit', e => {
  const f = e.target.closest('[data-resp]'); if (!f) return; e.preventDefault();
  const a = DB.anuncios.find(x=>x.id===+f.dataset.resp), op = [...f.querySelectorAll('[name=op]:checked')].map(x=>x.value), libre = (f.querySelector('[name=libre]')?.value||'').trim();
  if (!abierto(a)) return;
  if (!op.length && !libre) { f.querySelector('.preg__e').textContent = a.como==='libre' ? '⚠ Escribe tu día u hora.' : '⚠ Elige al menos una opción.'; f.classList.remove('sacude'); void f.offsetWidth; f.classList.add('sacude'); return; }
  const cambio = !!a.resp[YO];
  const listo = () => { a.resp[YO] = { op, libre }; if (f.dataset.capa) f.closest('.capa').cerrar(); K.render(); Admin.sello(cambio?'Respuesta cambiada':'¡Respuesta enviada!'); };
  if (f.dataset.capa) return listo();
  const caja = f.closest('.pregs') ? f : f.closest('.card'); caja.classList.add('se-va'); setTimeout(listo, 350);
});
/* buscar sin volver a pintar */
function filtrarTexto(input) { const q = input.value.trim().toLowerCase(), cont = document.querySelector('#main'); let n = 0, total = 0;
  cont.querySelectorAll('[data-busca]').forEach(x => { total++; x.hidden = !!q && !x.dataset.busca.includes(q); if (!x.hidden) n++; });
  const s = cont.querySelector('.sin-res'); if (s) s.hidden = !total || n > 0; }
document.addEventListener('input', e => { const k = e.target.dataset?.busq; if (!k) return; ST.q[k] = e.target.value; filtrarTexto(e.target); });

return { VOL, DON, ST, PERFIL_FORM, pendientes, sinLeer, campana, alPintar: () => document.querySelectorAll('#main [data-busq]').forEach(filtrarTexto) };
};

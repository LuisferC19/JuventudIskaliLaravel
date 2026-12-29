/* =====================================================================
   Juventud Iskali · módulos del administrador (maqueta).
   Campos y validaciones tomados de app/Http/Requests del proyecto Laravel.
   TODOS LOS DATOS SON DE EJEMPLO y viven en memoria (se reinician al recargar).
   ===================================================================== */
window.Admin = (() => {
const $ = (s, r = document) => r.querySelector(s);
const $$ = (s, r = document) => [...r.querySelectorAll(s)];
let K, MAIN, VISTA = null;              // K = piezas de panel-final.js
const S = { tab: {}, filtro: {}, q: {}, mes: 0 };
const HOY = '2026-12-23';
const esc = v => String(v ?? '').replace(/[&<>"']/g, c => ({ '&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;' }[c]));
const MES = ['ene','feb','mar','abr','may','jun','jul','ago','sep','oct','nov','dic'];
const fecha = f => { if (!f) return '—'; const [a, m, d] = f.slice(0, 10).split('-'); return `${d} ${MES[m - 1]} ${a}`; };
const et = (t, k) => K.et(esc(t), k);
const ESTADO = { activa:'ok', activo:'ok', ACTIVO:'ok', verificada:'ok', completada:'ok', entregado:'ok', abierto:'ok', Correcto:'ok', aceptada:'ok', asistio:'ok', publicado:'ok',
  validado:'n', borrador:'n', planeada:'n', programada:'n', asignada:'n',
  recibida:'w', en_espera:'w', PENDIENTE:'w', en_proceso:'w', pendiente:'w', en_curso:'w', cerrado:'w', cerrada:'w', INACTIVO:'w', inactivo:'w', oculto:'w',
  rechazada:'bad', cancelada:'bad', cancelado:'bad', BLOQUEADO:'bad' };
const ETIQ = { fisica:'Persona', moral:'Empresa', propio:'Del colectivo', colaborador:'De un colaborador', validado:'Premio validado', alta:'Urgente', media:'Del sistema', baja:'Para enterarte', grupo:'Grupo', anonimo:'Anónimo', san_martin:'San Martín', tlaxcala:'Tlaxcala', ambas:'Ambas', otra:'Otra', en_espera:'En espera', en_proceso:'En proceso', en_curso:'En curso', tiempo_completo:'Tiempo completo', medio_tiempo:'Medio tiempo', fines_semana:'Fines de semana', bajo_demanda:'Cuando me necesiten', entre_semana:'Entre semana', especie:'Especie', servicio:'Servicio', aliado:'Aliado', academico:'Académico', benefactor:'Benefactor', social:'Social', ambiental:'Ambiental', retardo:'Retardo', inasistencia_injustificada:'Inasistencia injustificada' };
const tx = v => ETIQ[v] || (v ? v[0].toUpperCase() + v.slice(1).toLowerCase() : '—');
const st = v => et(tx(v), ESTADO[v] || 'n');
const opc = a => a.map(v => [v, tx(v)]);
const cu = (n, u = '') => `${n} ${n == 1 || !u || /^(kg|g|lt|l|litros?)$/i.test(u) ? u : u.endsWith('s') ? u : u + (/[aeiou]$/i.test(u) ? 's' : 'es')}`;
const nid = list => Math.max(0, ...list.map(r => r.id)) + 1;

/* ---------- datos de ejemplo ---------- */
const COMUNIDADES = ['San Cristóbal Tepatlaxco','San Martín Centro','Santa María Moyotzingo','Tlaxcala Centro','Ocotlán'];
const DB = {
 campanas:[
  {id:1,nombre:'Un juguete, una sonrisa',tipo_meta:'especie',meta_cantidad:300,acopio:264,fecha_inicio:'2026-11-15',fecha_cierre:'2027-01-05',estado:'activa',descripcion:'Acopio de juguetes para Día de Reyes.'},
  {id:2,nombre:'Acopio de alimentos 2026',tipo_meta:'especie',meta_cantidad:500,acopio:310,fecha_inicio:'2026-10-01',fecha_cierre:'2026-12-31',estado:'activa'},
  {id:3,nombre:'Re-Vístete',tipo_meta:'especie',meta_cantidad:200,acopio:82,fecha_inicio:'2026-11-01',fecha_cierre:'2027-02-15',estado:'activa'},
  {id:4,nombre:'Jornada de salud comunitaria',tipo_meta:'servicio',meta_cantidad:80,acopio:0,fecha_inicio:'2027-02-01',fecha_cierre:'2027-02-28',estado:'borrador'}],
 donadores:[
  {id:1,tipo_persona:'fisica',nombre:'María',apellido:'Ejemplo',email:'maria@ejemplo.test',telefono:'248 000 0001',puntos_acumulados:320,activo:true},
  {id:2,tipo_persona:'moral',razon_social:'Distribuidora de Ejemplo SA',rfc:'DEJ200101AB1',email:'contacto@distribuidora.test',telefono:'248 000 0002',puntos_acumulados:640,activo:true},
  {id:3,tipo_persona:'grupo',nombre_grupo:'Vecinos del Centro',representante:'Persona Ejemplo',email:'vecinos@ejemplo.test',telefono:'222 000 0003',puntos_acumulados:80,activo:true},
  ],
 donaciones:[
  {id:124,id_donador:2,id_campana:2,producto:'Arroz',cantidad:50,unidad_medida:'kg',fecha_recepcion:'2026-12-23',estado:'recibida',por:'Tesorera Prueba',id_punto:2},
  {id:123,id_donador:1,id_campana:3,producto:'Ropa de invierno',cantidad:18,unidad_medida:'pieza',fecha_recepcion:'2026-12-23',estado:'recibida',por:'Tesorera Prueba'},
  {id:122,id_donador:3,id_campana:1,producto:'Juguetes',cantidad:40,unidad_medida:'pieza',fecha_recepcion:'2026-12-22',estado:'verificada',por:'Sistemas Uno'},
  {id:121,id_donador:1,id_campana:2,producto:'Frijol',cantidad:80,unidad_medida:'kg',fecha_recepcion:'2026-12-18',estado:'verificada',por:'Sistemas Uno'},
  {id:120,id_donador:null,id_campana:2,producto:'Leche caducada',cantidad:6,unidad_medida:'caja',fecha_recepcion:'2026-12-10',estado:'rechazada',por:'Tesorera Prueba'}],
 beneficiarios:[
  {id:1,tipo_persona:'fisica',nombre:'Rosa',apellido:'Muestra',edad:42,fecha_nacimiento:'1984-05-10',curp:'MURR840510MPLSSS01',id_comunidad:COMUNIDADES[0],telefono:'248 000 0101',estado:'activo'},
  {id:2,tipo_persona:'fisica',nombre:'José',apellido:'Prueba',edad:67,id_comunidad:COMUNIDADES[3],estado:'en_espera'},
  {id:3,tipo_persona:'moral',razon_social:'Casa Hogar de Ejemplo',id_comunidad:COMUNIDADES[1],telefono:'248 000 0103',estado:'activo'},
  {id:4,tipo_persona:'grupo',nombre_grupo:'Familias de Moyotzingo',representante:'Persona Ejemplo',id_comunidad:COMUNIDADES[2],telefono:'248 000 0104',estado:'activo'}],
 entregas:[
  {id:58,id_donacion:122,id_beneficiario:3,cantidad_entregada:15,fecha_entrega:'2026-12-27T11:00',estado:'programada',resp:'Coordinadora Tlaxcala'},
  {id:57,id_donacion:121,id_beneficiario:1,cantidad_entregada:10,fecha_entrega:'2026-12-20T10:00',estado:'completada',resp:'Sistemas Uno'}],
 usuarios:[
  {id:1,nombre:'Sistemas',apellido:'Uno',email:'sistemas@iskali.test',id_rol:'superadmin',estatus:'ACTIVO',creado:'2026-08-02'},
  {id:2,nombre:'Presidenta',apellido:'Prueba',email:'presidenta@iskali.test',id_rol:'directiva',estatus:'ACTIVO',creado:'2026-08-02'},
  {id:3,nombre:'Tesorera',apellido:'Prueba',email:'tesoreria@iskali.test',id_rol:'tesoreria',estatus:'ACTIVO',creado:'2026-08-05'},
  {id:4,nombre:'Coordinadora',apellido:'Tlaxcala',email:'coordinacion@iskali.test',id_rol:'coordinador',sede:'tlaxcala',estatus:'ACTIVO',creado:'2026-09-11'},
  {id:5,nombre:'Ana',apellido:'Ejemplo',email:'ana@ejemplo.test',id_rol:'voluntario',estatus:'ACTIVO',creado:'2026-09-20'},
  {id:6,nombre:'Luis',apellido:'Muestra',email:'luis@ejemplo.test',id_rol:'voluntario',estatus:'PENDIENTE',menor:true,tutor:'Persona Tutora (ejemplo)',tutor_cel:'248 000 0900',permiso:'enviado',acepto:'2026-12-21',creado:'2026-12-21'},
  {id:7,nombre:'Sofía',apellido:'Demo',email:'sofia@ejemplo.test',id_rol:'voluntario',estatus:'BLOQUEADO',creado:'2026-10-03'},
  {id:8,nombre:'Diego',apellido:'Ejemplo',email:'diego@ejemplo.test',id_rol:'voluntario',estatus:'ACTIVO',creado:'2026-09-25'},
  {id:9,nombre:'Karla',apellido:'Muestra',email:'karla@ejemplo.test',id_rol:'voluntario',estatus:'ACTIVO',creado:'2026-10-10'},
  {id:10,nombre:'Iván',apellido:'Prueba',email:'ivan@ejemplo.test',id_rol:'voluntario',estatus:'ACTIVO',creado:'2026-10-18'},
  {id:11,nombre:'Mariela',apellido:'Demo',email:'mariela@ejemplo.test',id_rol:'voluntario',estatus:'ACTIVO',creado:'2026-11-02'}],
 voluntarios:[
  {id:1,id_usuario:5,telefono_contacto:'248 000 0201',fecha_nacimiento:'2004-12-28',zona_asignada:'tlaxcala',disponibilidad:'fines_semana',fecha_ingreso:'2026-09-20',activo:true,b1:45,b2:85,faltas:1},
  {id:2,id_usuario:7,telefono_contacto:'248 000 0202',fecha_nacimiento:'2002-03-14',zona_asignada:'san_martin',disponibilidad:'entre_semana',fecha_ingreso:'2026-10-03',activo:true,b1:60,b2:105,faltas:2},
  {id:3,id_usuario:8,fecha_nacimiento:'2003-07-02',zona_asignada:'san_martin',disponibilidad:'fines_semana',fecha_ingreso:'2026-09-25',activo:true,b1:90,b2:140,faltas:0},
  {id:4,id_usuario:9,fecha_nacimiento:'2005-01-20',zona_asignada:'tlaxcala',disponibilidad:'entre_semana',fecha_ingreso:'2026-10-10',activo:true,b1:30,b2:120,faltas:0},
  {id:5,id_usuario:10,fecha_nacimiento:'2001-11-08',zona_asignada:'ambas',disponibilidad:'bajo_demanda',fecha_ingreso:'2026-10-18',activo:true,b1:55,b2:70,faltas:0},
  {id:6,id_usuario:11,fecha_nacimiento:'2004-04-17',zona_asignada:'san_martin',disponibilidad:'fines_semana',fecha_ingreso:'2026-11-02',activo:true,b1:25,b2:40,faltas:1}],
 asignaciones:[{id:1,id_voluntario:1,id_entrega:58,fecha_compromiso:'2026-12-27',estado:'asignada'}],
 actividades:[
  {id:1,titulo:'Reforestación comunitaria',fecha_inicio:'2026-12-27T09:00',fecha_fin:'2026-12-27T13:00',zona:'san_martin',estado:'planeada',puntos:10,publicar_en_web:true},
  {id:2,titulo:'Donación de despensas',fecha_inicio:'2026-12-28T10:00',fecha_fin:'2026-12-28T12:00',zona:'tlaxcala',estado:'planeada',puntos:15,publicar_en_web:true},
  {id:3,titulo:'Acopio de ropa',fecha_inicio:'2026-12-13T10:00',fecha_fin:'2026-12-13T14:00',zona:'ambas',estado:'completada',puntos:10},
  {id:4,titulo:'Un juguete, una sonrisa',fecha_inicio:'2027-01-10T10:00',fecha_fin:'2027-01-10T15:00',zona:'san_martin',estado:'planeada',puntos:20,publicar_en_web:true},
  {id:5,titulo:'Taller comunitario',fecha_inicio:'2027-01-18T11:00',fecha_fin:'2027-01-18T13:00',zona:'tlaxcala',estado:'planeada',puntos:5}],
 anuncios:[
  {id:1,tipo:'pregunta',mensaje:'¿Qué día puedes ayudar a limpiar la bodega?',sede:'tlaxcala',cierra:'2026-12-24',como:'ambas',opciones:['Sábado 26','Domingo 27'],creado:'2026-12-21',por:'Coordinadora Tlaxcala',resp:{4:{op:['Sábado 26'],libre:''}},leidos:[]},
  {id:2,tipo:'pregunta',mensaje:'¿A qué hora te acomoda la junta para planear enero?',sede:'ambas',cierra:'2026-12-30',como:'opciones',opciones:['5:00 pm','6:00 pm','7:00 pm'],creado:'2026-12-22',por:'Presidenta Prueba',resp:{2:{op:['6:00 pm'],libre:''},3:{op:['6:00 pm','7:00 pm'],libre:''}},leidos:[]},
  {id:3,tipo:'aviso',mensaje:'Nuestra reunión semanal es los viernes a las 6:00 pm.',sede:'ambas',cierra:'2027-01-31',creado:'2026-12-22',por:'Presidenta Prueba',resp:{},leidos:[2,3]}],
 asistencias:[{v:1,a:'Acopio de ropa',zona:'ambas',metodo:'QR',estado:'asistio'}],
 inventario:[
  {id:1,nombre:'Alimentos no perecederos',unidad:'kg',recibido:620,entregado:240,fecha:'2026-12-23',por:'Tesorera Prueba'},
  {id:2,nombre:'Ropa y calzado',unidad:'pieza',recibido:410,entregado:190,fecha:'2026-12-20',por:'Tesorera Prueba'},
  {id:3,nombre:'Medicamentos e higiene',unidad:'caja',recibido:70,entregado:60,fecha:'2026-12-18',por:'Sistemas Uno'},
  {id:4,nombre:'Útiles y materiales',unidad:'pieza',recibido:300,entregado:185,fecha:'2026-12-11',por:'Tesorera Prueba'}],
 movimientos:[{id:4,clase:'Entrada',bien:'Alimentos no perecederos',det:'Donación #121 (+80 kg)',fecha:'2026-12-18',por:'Sistemas Uno'},
  {id:3,clase:'Salida',bien:'Alimentos no perecederos',det:'Entrega #57 (−10 kg)',fecha:'2026-12-20',por:'Sistemas Uno'},
  {id:2,clase:'Entrada',bien:'Útiles y materiales',det:'Donación #119 (+25 piezas)',fecha:'2026-12-11',por:'Tesorera Prueba'},
  {id:1,clase:'Salida',bien:'Ropa y calzado',det:'Entrega #56 (−30 piezas)',fecha:'2026-12-08',por:'Coordinadora Tlaxcala'}],
 tipos:[['Arroz','kg'],['Frijol','kg'],['Juguetes','pieza'],['Ropa de invierno','pieza'],['Leche','caja'],['Cobijas','pieza'],['Útiles escolares','pieza']],
 fotos:[{id:2,titulo:'Entrega de frijol a una familia',origen:'Entrega #57',id_entrega:57,zona:'tlaxcala',por:'Coordinadora Tlaxcala',fecha:'2026-12-20',estado:'por_revisar',web:false},
  {id:1,titulo:'Acopio de ropa',origen:'Actividad',zona:'ambas',por:'Coordinadora Tlaxcala',fecha:'2026-12-13',estado:'aprobada',web:false}],
 agradecimientos:[{id:1,id_donador:1,motivo:'Arroz para la Casa Hogar',fecha:'2026-12-18',leido:true}],
 respaldos:[
  {id:2,tipo:'Automático',op:'Generación',archivo:'backup_iskali_20261220.sql.gz',tam:'18 MB',quien:'sistema',fecha:'2026-12-20',estado:'Correcto'},
  {id:1,tipo:'Manual',op:'Generación',archivo:'backup_iskali_20261201.sql.gz',tam:'17 MB',quien:'Sistemas Uno',fecha:'2026-12-01',estado:'Correcto'}],
 banners:[{id:1,titulo:'Juntos sembramos esperanza',texto:'Súmate como voluntario o donador.',boton_texto:'Quiero ayudar',boton_url:'#ayudar',activo:true}],
 publicaciones:[{id:1,titulo:'Reforestamos en San Martín',descripcion:'Jornada ambiental con voluntariado.',categoria:'ambiental',fecha_jornada:'2026-11-29',alt:'Voluntariado plantando árboles',activo:true},
  {id:2,titulo:'Entrega de despensas',descripcion:'Apoyo a familias de la comunidad.',categoria:'social',fecha_jornada:'2026-12-13',alt:'Mesa con despensas',activo:true}],
 ejes:[{id:1,nombre:'Social',descripcion:'Apoyo a familias y comunidades.',proyectos:'Despensas\nUn juguete, una sonrisa',activo:true},{id:2,nombre:'Ambiental',descripcion:'Cuidado del entorno.',proyectos:'Reforestación',activo:true}],
 hitos:[{id:1,anio:2024,titulo:'Primera jornada',texto:'Hito de ejemplo.',activo:true}],
 aliados:[{id:1,nombre:'Aliado de Ejemplo',tipo:'academico',nivel:'Oro',url:'https://ejemplo.test',orden:1,activo:true}],
 puntos:[{id:1,tipo:'propio',sede:'san_martin',nombre:'Centro de acopio San Martín',direccion:'Dirección por definir',horario:'Sábados 10:00 a 14:00',orden:1,activo:true},
  {id:2,tipo:'colaborador',colaborador:'Papelería de Ejemplo',sede:'san_martin',nombre:'Papelería (colaborador)',direccion:'Calle de ejemplo 12',horario:'Lunes a sábado 9:00 a 19:00',orden:2,activo:true},
  {id:3,tipo:'colaborador',colaborador:'Cafetería de Ejemplo',sede:'tlaxcala',nombre:'Cafetería (colaborador)',direccion:'Av. de ejemplo 45',horario:'Todos los días 8:00 a 20:00',orden:3,activo:true}],
 niveles:[{id:1,nombre:'Bronce',puntos_minimos:0,puntos_maximos:99,descripcion:'Ya empezaste a sumar.'},{id:2,nombre:'Plata',puntos_minimos:100,puntos_maximos:499,descripcion:'Se nota tu apoyo.'},{id:3,nombre:'Oro',puntos_minimos:500,puntos_maximos:999,descripcion:'Eres parte clave del equipo.'},{id:4,nombre:'Diamante',puntos_minimos:1000,descripcion:'Lo máximo.'}],
 insignias:[{id:1,nombre:'Primera donación',descripcion:'Tu primer apoyo.',puntos_otorgados:10,activa:true},{id:2,nombre:'Racha de 5 jornadas',descripcion:'Cinco jornadas seguidas.',puntos_otorgados:25,activa:true},{id:3,nombre:'Alma verde',descripcion:'Tres reforestaciones.',puntos_otorgados:15,activa:false}],
 premios:[{id:1,nombre:'Playera Iskali',descripcion:'Playera con el logo del colectivo. Tallas chica, mediana y grande.',costo_puntos:20,stock:29,activo:true},{id:2,nombre:'Termo Iskali',descripcion:'Termo de acero de 600 ml con Iski grabado.',costo_puntos:35,stock:19,activo:true},{id:3,nombre:'Gorra Iskali',descripcion:'Gorra ajustable color teal.',costo_puntos:50,stock:3,activo:true}],
 canjes:[{id:4,id_voluntario:3,id_premio:3,puntos:50,estado:'pendiente',fecha:'2026-12-23'},{id:3,id_voluntario:4,id_premio:1,puntos:20,estado:'cancelado',fecha:'2026-12-21'},{id:2,id_voluntario:1,id_premio:2,puntos:35,estado:'validado',fecha:'2026-12-20'},{id:1,id_voluntario:1,id_premio:1,puntos:20,estado:'entregado',fecha:'2026-11-29'}],
 penalizaciones:[{id:1,id_voluntario:2,actividad:'Acopio de ropa',tipo:'inasistencia_injustificada',puntos:5,motivo:'No avisó',por:'Coordinadora Tlaxcala'}],
 campamentos:[{id:1,nombre:'Campamento de invierno (ejemplo)',fecha_inicio:'2027-01-22',fecha_fin:'2027-01-24',zona:'ambas',cupo:30,umbral_puntos:80,estado:'abierto'}],
 diplomas:[{id:1,folio:'JI-DON-EJEMPLO-001',nivel:'Plata',tipo:'Donador',receptor:'María Ejemplo',fecha:'2026-12-18'}],
 notificaciones:[
  {id:1,nivel:'alta',tipo:'Seguridad',asunto:'Cuenta bloqueada',mensaje:'Sofía Demo falló su contraseña varias veces.',fecha:'2026-12-22',leida:false,ir:'usuarios'},
  {id:2,nivel:'alta',tipo:'Almacén',asunto:'Stock agotado',mensaje:'Ya no quedan cobijas en almacén.',fecha:'2026-12-23',leida:false,ir:'inventario'},
  {id:3,nivel:'media',tipo:'Cumpleaños',asunto:'Ana cumple años el 28 de diciembre',mensaje:'Su tarjeta ya está lista.',fecha:'2026-12-23',leida:false,ir:'voluntarios'},
  {id:4,nivel:'media',tipo:'Almacén',asunto:'Queda poco en higiene',mensaje:'Medicamentos e higiene está en 14%.',fecha:'2026-12-21',leida:false,ir:'inventario'},
  {id:5,nivel:'media',tipo:'Respaldo',asunto:'Copia automática lista',mensaje:'Se guardó sin problemas.',fecha:'2026-12-20',leida:true,ir:'respaldos'},
  {id:6,nivel:'baja',tipo:'Usuarios',asunto:'Nuevo usuario registrado',mensaje:'Luis Muestra espera que lo apruebes.',fecha:'2026-12-21',leida:false,ir:'usuarios'},
  {id:8,nivel:'media',tipo:'Fotos',asunto:'Hay una foto por revisar',mensaje:'Entrega #57.',fecha:'2026-12-20',leida:false,ir:'fotos'},
  {id:9,nivel:'alta',tipo:'Usuarios',asunto:'Permiso de tutor por revisar',mensaje:'Luis Muestra subió su permiso.',fecha:'2026-12-24',leida:false,ir:'usuarios'},
  {id:7,nivel:'baja',tipo:'Donaciones',asunto:'Llegó una donación',mensaje:'50 kg de arroz por revisar.',fecha:'2026-12-23',leida:false,ir:'donaciones'}],
};
const by = (t, id) => DB[t].find(r => r.id === +id) || {};
const nomD = d => d.razon_social || d.nombre_grupo || (d.nombre ? `${d.nombre} ${d.apellido}` : 'Anónimo');
const nomU = u => u.nombre ? `${u.nombre} ${u.apellido}` : '—';
const nomV = id => nomU(by('usuarios', by('voluntarios', id).id_usuario));
const nivelD = p => [...DB.niveles].sort((a, b) => b.puntos_minimos - a.puntos_minimos).find(n => p >= n.puntos_minimos)?.nombre || '—';
const nomP = id => by('puntos', id).nombre || '—';
const disponible = (d, propia) => d.cantidad - DB.entregas.filter(e => e.id_donacion === d.id && e.estado !== 'cancelada' && e !== propia).reduce((a, e) => a + +e.cantidad_entregada, 0);
const optDonadores = row => DB.donadores.filter(d => d.activo || d.id === row?.id_donador).map(d => [d.id, nomD(d)]);
const optVol = () => DB.voluntarios.map(v => [v.id, nomV(v.id)]);

/* ---------- campos ---------- */
const F = (n, l, t = 'text', o = {}) => ({ n, l, t, ...o });
const SEC = l => ({ t: 'sec', l });
const reCURP = /^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/, reRFC = /^[A-Z&Ñ]{3}\d{6}[A-Z0-9]{3}$/;
const unico = (tabla, campo, msg) => (v, _, row) => DB[tabla].some(r => r !== row && String(r[campo] || '').toLowerCase() === String(v).toLowerCase()) ? msg : '';
const curp = tabla => F('curp', 'CURP', 'text', { up: 1, max: 18, ph: '18 caracteres', show: v => v.tipo_persona === 'fisica', check: (v, a, r) => !reCURP.test(v) ? 'La CURP no tiene un formato válido.' : unico(tabla, 'curp', 'Esta CURP ya está registrada.')(v, a, r) });
const rfc = tabla => F('rfc', 'RFC', 'text', { up: 1, max: 12, ph: '12 caracteres', show: v => v.tipo_persona === 'moral', check: (v, a, r) => !reRFC.test(v) ? 'El RFC de persona moral no es válido.' : unico(tabla, 'rfc', 'Este RFC ya está registrado.')(v, a, r) });
const tel = (n = 'telefono', l = 'Teléfono') => F(n, l, 'tel', { ph: '10 dígitos', check: v => v.replace(/\D/g, '').length !== 10 ? 'El teléfono debe tener 10 dígitos.' : '' });
const si = t => v => v.tipo_persona === t;
const finDespues = ini => (v, a) => a[ini] && v < a[ini] ? 'Debe ser igual o posterior a la fecha de inicio.' : '';

/* ---------- formularios por módulo ---------- */
const fuerte = { re: /^(?=.*[A-Z])(?=.*\d).+$/, reMsg: 'Agrega una mayúscula y un número.', ph: 'Mínimo 8, con mayúscula y número' };
const CAMPOS = {
 campanas: [SEC('Datos de la campaña'), F('nombre','Nombre','text',{req:1,min:2,max:150,full:1}), F('descripcion','Descripción','textarea',{full:1}),
   SEC('Meta y fechas'), F('tipo_meta','Tipo de meta','select',{req:1,o:opc(['especie','servicio'])}), F('meta_cantidad','Meta de acopio','number',{req:1,min:0}),
   F('fecha_inicio','Fecha de inicio','date',{req:1}), F('fecha_cierre','Fecha de cierre','date',{req:1,check:finDespues('fecha_inicio')})],
 donadores: [SEC('Tipo de donador'), F('tipo_persona','¿Quién dona?','select',{req:1,full:1,o:opc(['fisica','moral','grupo'])}),
   F('nombre','Nombre','text',{req:1,min:2,show:si('fisica')}), F('apellido','Apellido','text',{req:1,min:2,show:si('fisica')}), curp('donadores'), F('fecha_nacimiento','Fecha de nacimiento','date',{maxd:HOY,show:si('fisica')}),
   F('razon_social','Nombre de la empresa','text',{req:1,min:3,show:si('moral')}), rfc('donadores'), F('representante_legal','Persona encargada','text',{show:si('moral')}), F('giro_comercial','¿A qué se dedica?','text',{show:si('moral')}),
   F('nombre_grupo','Nombre del grupo','text',{req:1,show:si('grupo')}), F('representante','Representante','text',{show:si('grupo')}),
   SEC('Contacto'), F('email','Correo electrónico','email',{req:1,check:unico('donadores','email','Este correo ya está registrado.')}), tel(), F('activo','Donador activo','switch',{def:true})],
 donaciones: [SEC('Quién dona'), F('anonimo','Donante anónimo','switch',{full:1}),
   F('id_donador','Donador','select',{req:1,full:1,show:v => !v.anonimo,o:row => [...optDonadores(row), ['nuevo','+ Persona sin cuenta (con su correo)']]}),
   F('correo_nuevo','Correo para invitarle','email',{req:1,full:1,show:v => !v.anonimo && v.id_donador === 'nuevo',help:'Le llega una invitación para crear su cuenta. Si no quiere darlo, marca «Donante anónimo».',check:unico('donadores','email','Ese correo ya es de un donador: elígelo en la lista.')}),
   F('id_campana','Campaña (opcional)','select',{num:1,vacio:'Donación general',o:row => DB.campanas.filter(c => c.estado === 'activa' || c.id === row?.id_campana).map(c => [c.id, c.nombre])}),
   SEC('Lo que se recibe'), F('productos','Productos','items',{req:1,full:1,mas:'Agregar otro producto',check:v => v.some(x => !x.producto || (x.producto === '+' && !x.nuevo.trim())) ? 'Elige o escribe el nombre de cada producto.' : v.some(x => !(+x.cantidad > 0)) ? 'Cada cantidad debe ser mayor que 0.' : v.some(x => !x.unidad) ? 'Falta la unidad de un producto.' : v.some(x => x.producto === '+' && DB.tipos.some(t => t[0].toLowerCase() === x.nuevo.trim().toLowerCase())) ? 'Ese producto ya está en la lista.' : ''}),
   SEC('Dónde y cuándo'), F('fecha_recepcion','Fecha de recepción','date',{req:1,def:HOY}), F('id_punto','Punto de acopio','select',{req:1,num:1,help:'¿Dónde se recibió? Puede ser nuestro centro o el local de un colaborador.',o:row => DB.puntos.filter(p => p.activo || p.id === row?.id_punto).map(p => [p.id, `${p.nombre} · ${tx(p.sede)}`])}), F('descripcion','Detalles de lo que se donó','textarea',{full:1})],
 beneficiarios: [SEC('Identificación'), F('tipo_persona','¿A quién apoyamos?','select',{req:1,full:1,o:opc(['fisica','moral','grupo'])}),
   F('nombre','Nombre','text',{req:1,min:2,show:si('fisica')}), F('apellido','Apellido','text',{req:1,min:2,show:si('fisica')}), curp('beneficiarios'), F('fecha_nacimiento','Fecha de nacimiento','date',{maxd:HOY,show:si('fisica')}), 
   F('razon_social','Nombre de la empresa','text',{req:1,min:3,show:si('moral')}), rfc('beneficiarios'),
   F('nombre_grupo','Nombre del grupo','text',{req:1,max:150,show:si('grupo')}), F('representante','¿Quién lo representa?','text',{show:si('grupo')}),
   SEC('Ubicación y estado'), F('id_comunidad','Comunidad','select',{req:1,o:COMUNIDADES.map(c => [c, c])}), tel(), F('direccion','Dirección','text',{full:1,max:255}), F('estado','Estado','select',{req:1,o:opc(['activo','en_espera','inactivo']),def:'activo'})],
 entregas: [SEC('Qué se entrega y a quién'), F('id_donacion','Donación verificada','select',{req:1,num:1,full:1,lock:1,o:() => DB.donaciones.filter(d => d.estado === 'verificada').map(d => [d.id, `#${d.id} · ${d.producto} (quedan ${disponible(d)} ${d.unidad_medida})`])}),
   F('id_beneficiario','Beneficiario','select',{req:1,num:1,o:() => DB.beneficiarios.map(b => [b.id, nomD(b)])}),
   F('cantidad_entregada','Cantidad a entregar','number',{req:1,gt:0,check:(v, a, r) => { const d = by('donaciones', a.id_donacion); if (!d.id) return ''; const q = disponible(d, r); return +v > q ? `Inventario insuficiente: solo quedan ${q} ${d.unidad_medida}.` : ''; }}),
   SEC('Registro'), F('fecha_entrega','Fecha y hora de entrega','datetime-local',{req:1}), F('foto','Foto general de la entrega','file',{full:1,mb:4,help:'Sin menores reconocibles, adultos con permiso, sin documentos, direcciones ni nombres.'}), F('observaciones','Notas','textarea',{full:1})],
 usuarios: [SEC('Datos personales'), F('nombre','Nombre','text',{req:1,min:2,re:/^[\p{L}\p{M} ]+$/u,reMsg:'Solo letras y espacios.',ph:'Ej: Juan'}), F('apellido','Apellido','text',{req:1,min:2,re:/^[\p{L}\p{M} ]+$/u,reMsg:'Solo letras y espacios.',ph:'Ej: García López'}),
   F('email','Correo electrónico','email',{req:1,full:1,ph:'correo@iskali.mx',check:unico('usuarios','email','Este correo ya está registrado.')}),
   SEC('Acceso'), F('password','Contraseña','password',{reqNew:1,min:8,...fuerte,meter:1}), F('confirmar_password','Confirmar contraseña','password',{reqNew:1,ph:'Repite la contraseña',always:1,check:(v, a) => v !== (a.password || '') ? 'Las contraseñas no coinciden.' : ''}),
   F('id_rol','Rol','select',{req:1,o:[['superadmin','SuperAdmin'],['directiva','Directiva'],['tesoreria','Tesorería'],['coordinador','Coordinación'],['voluntario','Voluntario'],['donador','Donador']]}), F('estatus','Estado','select',{req:1,def:'ACTIVO',o:opc(['PENDIENTE','ACTIVO','INACTIVO','BLOQUEADO'])}),
   F('sede','Sede','select',{req:1,o:opc(['san_martin','tlaxcala','ambas']),show:v => v.id_rol === 'coordinador'})],
 voluntarios: [SEC('Persona'), F('id_usuario','Usuario','select',{req:1,num:1,full:1,o:() => DB.usuarios.map(u => [u.id, `${nomU(u)} · ${u.email}`]),check:(v, _, r) => DB.voluntarios.some(x => x !== r && x.id_usuario === +v) ? 'Este usuario ya es voluntario.' : ''}),
   F('fecha_nacimiento','Fecha de nacimiento','date',{req:1,maxd:'2011-12-25',help:'Desde los 15 años. Se usa para la tarjeta de cumpleaños.'}), tel('telefono_contacto','Teléfono de contacto'),
   SEC('Colaboración'), F('zona_asignada','Zona asignada','select',{req:1,o:opc(['san_martin','tlaxcala','ambas'])}), F('disponibilidad','Disponibilidad','select',{req:1,o:opc(['fines_semana','entre_semana','bajo_demanda'])}),
   F('fecha_ingreso','Fecha de ingreso','date',{req:1,def:HOY}), F('activo','Voluntario activo','switch',{def:true}), F('notas','Notas','textarea',{full:1})],
 asignaciones: [F('id_voluntario','Voluntario','select',{req:1,num:1,o:optVol}), F('id_entrega','Entrega programada','select',{req:1,num:1,o:() => DB.entregas.filter(e => ['programada','en_proceso'].includes(e.estado)).map(e => [e.id, `#${e.id} · ${nomD(by('beneficiarios', e.id_beneficiario))}`])}), F('fecha_compromiso','¿Para qué día?','date',{req:1}), F('observaciones_voluntario','Notas','textarea',{full:1})],
 actividades: [F('titulo','Título','text',{req:1,max:150,full:1}), F('descripcion','Descripción','textarea',{full:1}), F('fecha_inicio','Inicio','datetime-local',{req:1}), F('fecha_fin','Fin','datetime-local',{req:1,check:finDespues('fecha_inicio')}),
   F('zona','Zona','select',{req:1,o:opc(['san_martin','tlaxcala','ambas'])}), F('estado','Estado','select',{req:1,def:'planeada',o:opc(['planeada','en_curso','completada','cancelada'])}), F('puntos','Puntos por asistencia (5 a 20)','range',{min:5,maxv:20,def:10,full:1}), F('publicar_en_web','Publicar en el sitio web','switch',{full:1})],
 ajuste: [F('id_tipo_bien','¿Qué vas a corregir?','select',{req:1,num:1,full:1,o:() => DB.inventario.map(i => [i.id, i.nombre])}), F('cantidad_total_recibida','Total recibido','number',{req:1,min:0}), F('cantidad_total_entregada','Total entregado','number',{req:1,min:0,check:(v, a) => +v > +a.cantidad_total_recibida ? 'No puede superar lo recibido.' : ''}), F('motivo','¿Por qué el cambio?','textarea',{req:1,full:1,max:2000})],
 banners: [F('titulo','Título','text',{req:1,max:150,full:1}), F('texto','Texto','textarea',{full:1,max:300}), F('imagen','Imagen (JPG, PNG o WEBP, máx. 4 MB)','file',{full:1,mb:4}), F('alt','Describe la imagen','text',{full:1,max:150,reqIf:'imagen'}), F('boton_texto','Texto del botón','text',{max:40}), F('boton_url','¿A dónde lleva el botón?','text',{ph:'#, / o https://',check:v => /^(#|\/|https:\/\/)/.test(v) ? '' : 'Solo puede empezar con #, / o https://.'}), F('visible_desde','Visible desde','date'), F('visible_hasta','Visible hasta','date',{check:finDespues('visible_desde')}), F('activo','Publicado','switch',{def:true,full:1})],
 publicaciones: [F('titulo','Título','text',{req:1,max:150,full:1}), F('descripcion','Descripción','textarea',{full:1,max:5000}), F('imagen','Foto','file',{reqNew:1,full:1,mb:4}), F('alt','Describe la foto','text',{req:1,max:150,full:1}), F('categoria','Categoría','select',{req:1,o:opc(['social','ambiental'])}), F('fecha_jornada','Fecha de la jornada','date',{maxd:HOY}), F('sin_menores_confirmado','En la foto no se reconoce a menores de edad','switch',{req:1,full:1}), F('activo','Publicado','switch',{def:true,full:1})],
 ejes: [F('nombre','Nombre','text',{req:1,max:60,full:1}), F('descripcion','Descripción','textarea',{req:1,max:200,full:1}), F('proyectos','Proyectos de esta área (uno por renglón, máx. 12)','textarea',{full:1,check:v => v.split('\n').filter(l => l.trim()).length > 12 ? 'Máximo 12 líneas.' : ''}), F('imagen','Imagen','file',{full:1,mb:4}), F('alt','Describe la imagen','text',{full:1,max:150,reqIf:'imagen'}), F('activo','Publicado','switch',{def:true,full:1})],
 hitos: [F('anio','Año','number',{req:1,min:2000,maxv:2026,check:unico('hitos','anio','Ya existe un hito de ese año.')}), F('titulo','Título','text',{req:1,max:80}), F('texto','Texto','textarea',{full:1,max:400}), F('imagen','Imagen','file',{full:1,mb:4}), F('alt','Describe la imagen','text',{full:1,max:150,reqIf:'imagen'}), F('activo','Publicado','switch',{def:true,full:1})],
 aliados: [F('nombre','Nombre','text',{req:1,max:120,full:1}), F('imagen','Logo (máx. 2 MB)','file',{reqNew:1,full:1,mb:2}), F('url','Sitio web','url',{ph:'https://',full:1,check:v => v.startsWith('https://') ? '' : 'Debe empezar con https://.'}), F('tipo','Tipo','select',{req:1,o:opc(['aliado','academico','benefactor'])}), F('nivel','Nivel','select',{o:opc(['Bronce','Plata','Oro','Diamante'])}), F('orden','Orden','number',{min:0,def:0}), F('activo','Publicado','switch',{def:true})],
 puntos: [F('tipo','¿De quién es el local?','select',{req:1,def:'propio',o:opc(['propio','colaborador'])}), F('colaborador','Nombre del colaborador','text',{req:1,max:120,show:v => v.tipo === 'colaborador'}), F('sede','Sede','select',{req:1,o:opc(['san_martin','tlaxcala'])}), F('nombre','Nombre del punto','text',{req:1,max:120}), F('direccion','Dirección','text',{req:1,max:255,full:1}), F('referencia','Referencia','text',{full:1}), tel(), F('horario','Horario','text'), F('insumos_prioritarios','Lo que más necesitamos','textarea',{full:1}), F('maps_url','Enlace de Google Maps','url',{full:1}), F('orden','Orden','number',{min:0,def:0}), F('activo','Publicado','switch',{def:true})],
 premios: [F('nombre','Nombre','text',{req:1,max:100,full:1}), F('descripcion','Descripción','textarea',{full:1,max:255}), F('costo_puntos','Costo en puntos','number',{req:1,min:1,maxv:100000}), F('stock','Existencias','number',{req:1,min:0,maxv:100000}), F('activo','Disponible para canje','switch',{def:true,full:1})],
 campamentos: [F('nombre','Nombre','text',{req:1,max:150,full:1}), F('descripcion','Descripción','textarea',{full:1}), F('fecha_inicio','Fecha de inicio','date',{req:1}), F('fecha_fin','Fecha de fin','date',{check:finDespues('fecha_inicio')}), F('zona','Zona','select',{req:1,o:opc(['san_martin','tlaxcala','ambas'])}), F('cupo','Cupo','number',{min:1}), F('umbral_puntos','Puntos para poder ir (50 a 200)','range',{min:50,maxv:200,def:100,full:1}), F('estado','Estado','select',{def:'abierto',o:opc(['abierto','cerrado','cancelado'])})],
};

/* ---------- pintar campos ---------- */
function campo(f, val, i, esNuevo, row) {
  if (f.t === 'sec') return `<div class="f--sec" style="--i:${i}">${f.l}</div>`;
  const id = 'c_' + f.n, req = f.req || (f.reqNew && esNuevo), v = val ?? f.def ?? '';
  const a = `id="${id}" name="${f.n}" ${f.ph ? `placeholder="${esc(f.ph)}"` : ''} ${req ? 'aria-required="true"' : ''} aria-describedby="${id}_e"`;
  const pie = `${f.help ? `<span class="f__h">${f.help}</span>` : ''}<span class="f__e" id="${id}_e" role="alert"></span>`;
  if (f.t === 'items') {
    const filas = row ? [{ producto: row.producto, cantidad: row.cantidad, unidad: row.unidad_medida, caduca: row.caduca }] : [{}];
    return `<div class="f full" data-f="${f.n}" style="--i:${i}"><div class="its">${filas.map(filaProducto).join('')}</div>${row ? '' : `<button type="button" class="btn-s" data-mas>+ ${f.mas}</button>`}${pie}</div>`;
  }
  const fijado = f.fijo?.(row);
  const lbl = `<label class="f__l" for="${id}">${f.l}${req ? ' <em>*</em>' : ''}</label>`;
  let c;
  if (f.t === 'switch') return `<div class="f ${f.full ? 'full' : ''}" data-f="${f.n}" style="--i:${i}"><label class="sw"><input type="checkbox" ${a} ${v ? 'checked' : ''}><span>${f.l}${req ? ' <em>*</em>' : ''}</span></label>${pie}</div>`;
  if (f.t === 'select') { const o = typeof f.o === 'function' ? f.o(row) : f.o; c = `<select ${a} ${f.lock && !esNuevo ? 'disabled' : ''}><option value="">${f.vacio || '— Selecciona —'}</option>${o.map(([k, t]) => `<option value="${esc(k)}" ${String(k) === String(v) ? 'selected' : ''}>${esc(t)}</option>`).join('')}</select>`; }
  else if (f.t === 'textarea') c = `<textarea ${a} rows="3" ${typeof f.max === 'number' ? `maxlength="${f.max}"` : ''}>${esc(v)}</textarea>`;
  else if (f.t === 'range') c = `<div class="rango"><input type="range" ${a} min="${f.min}" max="${f.maxv}" value="${v}"><output>${v}</output></div>`;
  else if (f.t === 'file') c = `<label class="drop">${v ? `<img src="${v}" alt="Vista previa">` : K.ic('camera', 'ico--l')}<span>${v ? 'Cambiar imagen' : 'Arrastra una imagen o haz clic para elegirla'}</span><input type="file" ${a} accept=".jpg,.jpeg,.png,.webp,image/*"></label>`;
  else c = `<input type="${f.t}" ${a} value="${esc(v)}" ${f.up ? 'style="text-transform:uppercase"' : ''} ${typeof f.max === 'number' ? `maxlength="${f.max}"` : ''} ${f.maxd ? `max="${f.maxd}"` : ''} ${f.t === 'number' ? 'step="any" inputmode="decimal"' : ''} ${f.t === 'password' ? 'autocomplete="new-password"' : ''}>`;
  if (fijado) c = c.replace('<input ', '<input readonly ');
  return `<div class="f ${f.full ? 'full' : ''}" data-f="${f.n}" style="--i:${i}">${lbl}${c}${f.meter ? '<div class="fuerza"><i></i><i></i><i></i><i></i></div>' : ''}${pie}</div>`;
}
const camposHTML = (fs, row) => `<div class="form">${fs.map((f, i) => campo(f, row?.[f.n] === undefined || f.t === 'password' ? undefined : row[f.n], i, !row, row)).join('')}</div>`;

function filaProducto(x = {}) {
  const op = (l, v) => l.map(([k, t]) => `<option value="${esc(k)}" ${k === v ? 'selected' : ''}>${esc(t)}</option>`).join('');
  const conocido = DB.tipos.some(t => t[0] === x.producto), lista = DB.tipos.map(t => [t[0], t[0]]);
  if (x.producto && !conocido) lista.push([x.producto, x.producto]);
  return `<div class="it">
    <label>Producto<select data-c="producto">${op([['', '— Elige —'], ...lista, ['+', '+ Agregar nuevo']], x.producto || '')}</select></label>
    <label class="it__n" hidden>Nombre del producto nuevo<input data-c="nuevo" maxlength="100"></label>
    <label>Cantidad<input data-c="cantidad" type="number" step="any" min="0" inputmode="decimal" value="${esc(x.cantidad ?? '')}"></label>
    <label>Unidad<select data-c="unidad" ${conocido ? 'disabled' : ''}>${op([['', '—'], ...opc(['pieza','par','kg','litro','caja','paquete','kit'])], x.unidad || '')}</select></label>
    <label>Caduca (opcional)<input data-c="caduca" type="date" value="${esc(x.caduca || '')}"></label>
    <button type="button" class="btn-s it__x" data-quitar aria-label="Quitar producto">Quitar</button></div>`;
}
/* lee, valida y conecta un formulario; devuelve {validar, valores} */
function conectar(form, fs, row) {
  const campos = fs.filter(f => f.n && form.querySelector(`[data-f="${f.n}"]`)), tocado = new Set(), imgs = {};
  const el = f => form.querySelector(`[name="${f.n}"]`);
  const valor = f => { if (f.t === 'items') return $$(`[data-f="${f.n}"] .it`, form).map(it => Object.fromEntries($$('[data-c]', it).map(c => [c.dataset.c, c.value]))); const e = el(f); if (f.t === 'switch') return e.checked; if (f.t === 'file') return imgs[f.n] ?? row?.[f.n] ?? ''; const v = e.value.trim(); return f.up ? v.toUpperCase() : v; };
  const valores = () => Object.fromEntries(campos.map(f => [f.n, valor(f)]));
  const error = (f, a) => {
    const v = a[f.n], req = f.req || (f.reqNew && !row) || (f.reqIf && !!a[f.reqIf]);
    if (f.err) return f.err;
    if (f.t === 'items') return f.check(v, a, row);
    if (v === '' || v === false) return req ? (f.t === 'switch' ? 'Debes confirmar para continuar.' : 'Este campo es obligatorio.') : (f.always && a.password ? 'Confirma la contraseña.' : '');
    const e = el(f);
    if (f.t === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v)) return 'Escribe un correo válido.';
    if (f.t === 'url' && !/^https?:\/\/\S+\.\S+/.test(v)) return 'Escribe un enlace completo (https://…).';
    if (f.t === 'number') { if (f.gt !== undefined && !(+v > f.gt)) return `Debe ser mayor que ${f.gt}.`; if (f.min !== undefined && +v < f.min) return `El mínimo es ${f.min}.`; if (f.maxv !== undefined && +v > f.maxv) return `El máximo es ${f.maxv}.`; }
    else if (f.min && f.t !== 'range' && String(v).length < f.min) return `Mínimo ${f.min} caracteres.`;
    if (f.maxd && v > f.maxd) return 'La fecha no puede ser posterior a ' + fecha(f.maxd) + '.';
    if (f.re && !f.re.test(v)) return f.reMsg;
    return e && f.check ? f.check(v, a, row) : '';
  };
  const visibles = a => campos.forEach(f => { if (f.show) form.querySelector(`[data-f="${f.n}"]`).hidden = !f.show(a); });
  const marcar = (f, a) => { const box = form.querySelector(`[data-f="${f.n}"]`), m = box.hidden ? '' : error(f, a); box.classList.toggle('mal', !!m); box.classList.toggle('bien', !m && a[f.n] !== '' && f.t !== 'switch'); box.querySelector('.f__e').textContent = m ? '⚠ ' + m : ''; el(f)?.setAttribute('aria-invalid', !!m); return !m; };
  const revisar = () => { const a = valores(); visibles(a); campos.forEach(f => tocado.has(f.n) && marcar(f, a)); };
  const leerImagen = (f, file) => {
    f.err = !file.type.startsWith('image/') ? 'El archivo no es una imagen.' : f.mb && file.size > f.mb * 1048576 ? `La imagen debe pesar menos de ${f.mb} MB.` : '';
    tocado.add(f.n);
    if (f.err) return revisar();
    const r = new FileReader(); r.onload = () => { imgs[f.n] = r.result; const d = form.querySelector(`[data-f="${f.n}"] .drop`); d.querySelector('img,svg')?.remove(); d.insertAdjacentHTML('afterbegin', `<img src="${r.result}" alt="Vista previa">`); d.querySelector('span').textContent = file.name; revisar(); }; r.readAsDataURL(file);
  };
  campos.filter(f => f.t === 'file').forEach(f => { f.err = ''; const d = form.querySelector(`[data-f="${f.n}"] .drop`);
    el(f).addEventListener('change', e => e.target.files[0] && leerImagen(f, e.target.files[0]));
    d.addEventListener('dragover', e => { e.preventDefault(); d.classList.add('sobre'); });
    d.addEventListener('dragleave', () => d.classList.remove('sobre'));
    d.addEventListener('drop', e => { e.preventDefault(); d.classList.remove('sobre'); e.dataTransfer.files[0] && leerImagen(f, e.dataTransfer.files[0]); }); });
  form.addEventListener('click', e => {
    const z = e.target.closest('.f'), mas = e.target.closest('[data-mas]'), menos = e.target.closest('[data-quitar]');
    if (mas) { $('.its', z).insertAdjacentHTML('beforeend', filaProducto()); form.dispatchEvent(new Event('change')); }
    if (menos && $$('.it', z).length > 1) { menos.closest('.it').remove(); form.dispatchEvent(new Event('change')); }
  });
  form.addEventListener('change', e => {
    if (e.target.dataset?.c !== 'producto') return;
    const it = e.target.closest('.it'), t = DB.tipos.find(t => t[0] === e.target.value), u = $('[data-c=unidad]', it);
    $('.it__n', it).hidden = e.target.value !== '+'; u.disabled = !!t; u.value = t ? t[1] : ''; revisar();
  });
  form.addEventListener('input', e => {
    const out = e.target.type === 'range' && e.target.nextElementSibling; if (out) out.textContent = e.target.value;
    if (e.target.name === 'password') { const p = e.target.value, n = [p.length >= 8, /[A-Z]/.test(p), /\d/.test(p), /[^\w]/.test(p) || p.length >= 10].filter(Boolean).length; $$('.fuerza i', form).forEach((x, i) => x.style.background = i < n ? ['#C2185B','#D99A00','#0AAFA0','#057A6F'][n - 1] : ''); }
    revisar();
  });
  form.addEventListener('focusout', e => { const f = campos.find(x => x.n === e.target.name); if (f && (e.target.value !== '' || tocado.has(f.n))) { tocado.add(f.n); revisar(); } });
  form.addEventListener('change', revisar);
  visibles(valores());
  return { valores, validar() {
    const a = valores(); visibles(a); let ok = true;
    campos.forEach(f => { tocado.add(f.n); if (!marcar(f, a)) ok = false; });
    if (!ok) { const m = form.querySelector('.f.mal'); m.classList.remove('sacude'); void m.offsetWidth; m.classList.add('sacude'); m.querySelector('input,select,textarea')?.focus(); }
    return ok;
  }, limpios() { const a = valores(); campos.forEach(f => { if (f.num && a[f.n] !== '') a[f.n] = +a[f.n]; if (f.t === 'number' && a[f.n] !== '') a[f.n] = +a[f.n]; if (f.show && !f.show(a)) delete a[f.n]; }); return a; } };
}

/* ---------- animaciones de acciones ---------- */
const espera = ms => new Promise(r => setTimeout(r, ms));
function aviso(t, { tipo = 'ok', deshacer } = {}) {
  const d = document.createElement('div'), ms = deshacer ? 6000 : 3000;
  d.className = 'toast toast--' + (tipo === 'ok' ? 'n' : 'bad'); d.style.setProperty('--t', ms + 'ms');
  d.innerHTML = `${K.ic(tipo === 'ok' ? 'check' : 'alert')}<span>${esc(t)}</span>${deshacer ? '<button type="button" data-a="nada">Deshacer</button>' : ''}`;
  if (deshacer) d.querySelector('button').onclick = () => { deshacer(); d.remove(); };
  $('#toasts').append(d); setTimeout(() => d.remove(), ms);
}
function sello(t, mal) {
  const d = document.createElement('div'); d.className = 'sello' + (mal ? ' sello--bad' : ''); d.setAttribute('role', 'status');
  d.innerHTML = `<div class="sello__c"><svg viewBox="0 0 24 24"><path d="${mal ? 'M6 6l12 12M18 6 6 18' : 'M5 12.5l4.5 4.5L19 7.5'}"/></svg></div><b>${esc(t)}</b>`;
  document.body.append(d); setTimeout(() => d.remove(), 1350);
}
function capa(html, alCerrar) {
  const antes = document.activeElement, c = document.createElement('div'); c.className = 'capa'; c.innerHTML = html; document.body.append(c);
  let cerrada = false;
  const cerrar = () => { if (cerrada) return; cerrada = true; c.classList.add('sale'); setTimeout(() => c.remove(), 220); antes?.isConnected && antes.focus(); };
  c.pedirCierre = () => { alCerrar ? alCerrar(cerrar) : cerrar(); };
  c.addEventListener('mousedown', e => e.target === c && c.pedirCierre());
  c.addEventListener('keydown', e => {
    if (e.key === 'Escape') return c.pedirCierre();
    if (e.key !== 'Tab') return;
    const l = $$('button,input,select,textarea,a[href]', c).filter(x => !x.disabled && x.offsetParent);
    const i = l.indexOf(document.activeElement);
    if (e.shiftKey && i <= 0) { e.preventDefault(); l.at(-1)?.focus(); } else if (!e.shiftKey && i === l.length - 1) { e.preventDefault(); l[0]?.focus(); }
  });
  c.cerrar = cerrar; return c;
}
function confirmar({ titulo, texto, icono = 'alert', tono = 'magenta', ok = 'Confirmar', motivo }) {
  return new Promise(res => {
    const c = capa(`<form class="modal" role="alertdialog" aria-modal="true" aria-label="${esc(titulo)}" novalidate><div class="modal__ico tono-${tono}">${K.ic(icono)}</div><h2>${esc(titulo)}</h2><p>${esc(texto)}</p>${motivo ? `<div class="form" style="grid-template-columns:1fr">${campo(F('motivo', motivo, 'textarea', { req: 1 }), '', 0, true)}</div>` : ''}<div class="modal__bot"><button type="button" class="btn-s" data-a="no" style="height:2.7rem">Cancelar</button><button type="submit" class="btn-p ${tono === 'magenta' ? 'btn-p--bad' : ''}">${ok}</button></div></form>`, cerrar => { cerrar(); res(false); });
    const form = $('form', c), v = motivo ? conectar(form, [F('motivo', motivo, 'textarea', { req: 1 })]) : null;
    $('[data-a=no]', c).onclick = () => c.pedirCierre();
    form.onsubmit = e => { e.preventDefault(); if (v && !v.validar()) return; c.cerrar(); res(v ? v.valores().motivo : true); };
    (motivo ? $('textarea', c) : $('[data-a=no]', c)).focus();
  });
}
async function ocupar(btn, ms = 750) {
  if (!btn) return espera(ms);
  if (!btn.querySelector('span,svg')) btn.innerHTML = `<span>${btn.innerHTML}</span>`;
  else if ([...btn.childNodes].some(n => n.nodeType === 3 && n.textContent.trim())) btn.innerHTML = `<span style="display:contents">${[...btn.childNodes].map(n => n.nodeType === 3 ? `<span>${esc(n.textContent)}</span>` : n.outerHTML).join('')}</span>`;
  btn.classList.add('cargando'); btn.setAttribute('aria-busy', 'true'); await espera(ms); btn.classList.remove('cargando'); btn.removeAttribute('aria-busy');
}
/* PDF mínimo válido para que la descarga de la maqueta sea real */
function pdf(titulo, lineas) {
  const lat = s => String(s).normalize('NFC').replace(/[^\x20-\xFF]/g, '-').replace(/[\\()]/g, '\\$&');
  let t = `BT /F1 18 Tf 50 790 Td (${lat(titulo)}) Tj /F1 10 Tf 0 -18 Td (Juventud Iskali - Documento de ejemplo sin validez) Tj 0 -12 Td`;
  lineas.slice(0, 45).forEach(l => t += ` 0 -15 Td (${lat(l)}) Tj`); t += ' ET';
  const o = ['<</Type/Catalog/Pages 2 0 R>>', '<</Type/Pages/Kids[3 0 R]/Count 1>>', '<</Type/Page/Parent 2 0 R/MediaBox[0 0 595 842]/Resources<</Font<</F1 4 0 R>>>>/Contents 5 0 R>>', '<</Type/Font/Subtype/Type1/BaseFont/Helvetica/Encoding/WinAnsiEncoding>>', `<</Length ${t.length}>>stream\n${t}\nendstream`];
  let s = '%PDF-1.4\n'; const pos = o.map((b, i) => { const p = s.length; s += `${i + 1} 0 obj${b}endobj\n`; return p; });
  const x = s.length; s += `xref\n0 ${o.length + 1}\n0000000000 65535 f \n${pos.map(p => String(p).padStart(10, '0') + ' 00000 n \n').join('')}trailer<</Size ${o.length + 1}/Root 1 0 R>>\nstartxref\n${x}\n%%EOF`;
  return new Blob([Uint8Array.from(s, c => c.charCodeAt(0))], { type: 'application/pdf' });
}
async function descargar(btn, nombre, titulo, lineas) {
  const html = btn.innerHTML, icono = btn.classList.contains('btn-i');
  btn.innerHTML = icono ? K.ic('down', 'ico--s') : `${K.ic('down', 'ico--s')}<span>Generando…</span>`; btn.classList.add('bajando');
  await espera(1150);
  const u = URL.createObjectURL(nombre.endsWith('.pdf') ? pdf(titulo, lineas) : new Blob([`-- ${titulo}\n-- ${lineas.join('\n-- ')}\n`], { type: 'text/plain' }));
  const a = Object.assign(document.createElement('a'), { href: u, download: nombre.replace(/\.gz$/, '.txt') }); document.body.append(a); a.click(); a.remove(); setTimeout(() => URL.revokeObjectURL(u), 2000);
  btn.classList.remove('bajando'); btn.classList.add('hecho'); btn.innerHTML = K.ic('check', 'ico--s') + (icono ? '' : '<span>Listo</span>');
  aviso('Descarga lista: ' + a.download);
  await espera(1400); btn.classList.remove('hecho'); btn.innerHTML = html;
}

/* ---------- ajustes del sitio (cada sección se guarda por separado) ---------- */
const AJ = { sitio_titulo:'Juventud Iskali', hero_titulo:'Nadie puede hacerlo todo,\npero todos podemos\nhacer algo.', hero_texto:'Colectivo juvenil de servicio y cuidado del ambiente en San Martín Texmelucan y Tlaxcala.',
  titulo_nosotros:'Jóvenes que se organizan para que nadie se quede atrás.', titulo_hacemos:'Lo que hacemos.', titulo_historia:'Nuestra historia, año con año.', titulo_noticias:'Noticias y actividades', titulo_ayudar:'Hay un lugar para ti.', titulo_acopios:'Acopios: qué recibimos y dónde.', titulo_aliados:'Gracias a quienes caminan con nosotros.', titulo_redes:'Síguenos y entérate primero.' };
const largo = (n, l, max, t = 'text') => F(n, l, t, { max, full: 1 });
const red = n => F('red_' + n, tx(n), 'url', { ph: `https://${n}.com/…`, check: v => new RegExp(`^https://([\\w-]+\\.)*${n}\\.com(/|$)`).test(v) ? '' : `El enlace debe empezar con https y ser de ${n}.com.` });
Object.assign(CAMPOS, {
 identidad: [largo('sitio_titulo','Título del sitio',150), largo('sitio_descripcion','Descripción',300,'textarea'), largo('hero_texto','Texto de portada',500,'textarea'), largo('nosotros_texto','Nosotros',5000,'textarea'), F('mostrar_cifras','Mostrar cifras de impacto','switch',{full:1})],
 titulos: [F('hero_titulo','Título principal (máx. 3 líneas de 40)','textarea',{full:1,check:v => { const l = v.split('\n'); return l.length > 3 ? 'Máximo 3 líneas.' : l.some(x => x.trim().length > 40) ? 'Cada línea admite 40 caracteres.' : ''; }}), ...['nosotros','hacemos','historia','noticias','ayudar','acopios','aliados','redes'].map(s => F('titulo_' + s, 'Título de ' + s, 'text', { max: 120 }))],
 contacto: [F('contacto_whatsapp','WhatsApp','tel',{ph:'10 a 13 dígitos',check:v => /^\d{10,13}$/.test(v.replace(/[\s+()-]/g,'')) ? '' : 'Escribe de 10 a 13 dígitos.'}), F('contacto_correo','Correo','email'), largo('whatsapp_mensaje','Mensaje de WhatsApp',160), largo('contacto_direccion','Dirección',200), largo('contacto_horario','Horario',255), red('facebook'), red('instagram'), red('tiktok')],
 privacidad: [largo('aviso_privacidad','Aviso de privacidad',20000,'textarea')],
 canje: [F('id_voluntario','Voluntario','select',{req:1,num:1,o:optVol}), F('id_premio','Premio','select',{req:1,num:1,o:() => DB.premios.filter(p => p.activo && p.stock > 0).map(p => [p.id, `${p.nombre} · ${p.costo_puntos} pts`]),check:(v, a) => by('voluntarios', a.id_voluntario).b1 < by('premios', v).costo_puntos ? 'No le alcanzan sus puntos.' : ''})],
 penalizacion: [F('id_voluntario','Voluntario','select',{req:1,num:1,o:optVol}), F('id_actividad','Actividad','select',{req:1,num:1,o:() => DB.actividades.map(a => [a.id, a.titulo])}), F('tipo','Tipo','select',{req:1,o:opc(['retardo','inasistencia_injustificada'])}), F('motivo','Motivo','text',{max:255})],
 puntosM: [F('id_voluntario','Voluntario','select',{req:1,num:1,o:optVol}), F('bolsa','¿Qué puntos?','select',{req:1,o:[['b1','Para premios'],['b2','Para campamento'],['ambas','Ambas']]}), F('ajuste','Puntos a sumar o restar','number',{req:1,ph:'Ej. 10 o -5',check:v => +v === 0 ? 'No puede ser cero.' : ''}), F('motivo','¿Por qué?','textarea',{req:1,full:1})],
 diploma: [F('id_donador','Donador','select',{req:1,num:1,o:optDonadores}), F('id_campana','Campaña','select',{o:() => [['0','Sin campaña'], ...DB.campanas.map(c => [c.id, c.nombre])]}), F('descripcion','Descripción','textarea',{req:1,full:1}), F('otorgado_por','Otorgado por','text',{def:'Directiva',full:1})],
 nivel: [F('nombre','Nombre del nivel','text',{req:1,max:50,full:1,ph:'Ej. Platino',check:unico('niveles','nombre','Ya existe un nivel con ese nombre.')}), F('puntos_minimos','Desde cuántos puntos','number',{req:1,min:0}), F('puntos_maximos','Hasta cuántos puntos','number',{min:0,help:'Déjalo vacío si es el último nivel.',check:(v, a) => +v <= +a.puntos_minimos ? 'Debe ser mayor que el inicio.' : ''}), F('descripcion','Descripción','textarea',{full:1,max:255}), F('imagen','Imagen del nivel','file',{full:1,mb:4})],
 insignia: [F('nombre','Nombre de la insignia','text',{req:1,max:100,full:1}), F('descripcion','¿Cómo se gana?','textarea',{full:1,max:255}), F('puntos_otorgados','Puntos que regala','number',{req:1,min:0}), F('activa','Disponible','switch',{def:true}), F('imagen','Imagen de la insignia','file',{full:1,mb:4})],
 avance: [F('cantidad','¿Cuánto se juntó?','number',{req:1,gt:0,full:1}), F('nota','Nota (opcional)','text',{full:1})],
 fechaC: [F('fecha_cierre','Nueva fecha de cierre','date',{req:1,full:1})],
 fechaE: [F('fecha_entrega','Nueva fecha y hora','datetime-local',{req:1,full:1})],
 surtir: [F('cantidad','¿Cuántas piezas llegaron?','number',{req:1,gt:0,full:1})],
 reporte: [F('tipo','Tipo de reporte','select',{req:1,def:'donaciones',o:[['donadores','Donadores'],['beneficiarios','Beneficiarios'],['campanas','Campañas'],['donaciones','Donaciones'],['inventario','Inventario'],['voluntarios','Voluntarios']]}), F('region','Región','select',{def:'todas',o:[['todas','Todas'],['san_martin','San Martín Texmelucan'],['tlaxcala','Tlaxcala']]}), F('desde','Desde','date'), F('hasta','Hasta','date',{check:finDespues('desde')}), F('producto','Producto','text',{ph:'Ej. arroz',full:1,show:v => v.tipo === 'donaciones'})],
});

/* ---------- formularios de voluntario y donador: mismo diseño ---------- */
const soloLetras = { re: /^[\p{L}\p{M} ]+$/u, reMsg: 'Solo letras y espacios.' };
const claveNueva = [SEC('Contraseña (opcional)'), F('password','Nueva contraseña','password',{min:8,...fuerte,ph:'Déjala vacía si no la cambias',meter:1}), F('confirmar_password','Confirmar contraseña','password',{ph:'Repite la contraseña',always:1,check:(v, a) => v !== (a.password || '') ? 'Las contraseñas no coinciden.' : ''})];
Object.assign(CAMPOS, {
  perfilVol: [SEC('Lo que puedes cambiar'), { ...tel(), req:1 }, F('disponibilidad','Disponibilidad','select',{req:1,o:opc(['fines_semana','entre_semana','bajo_demanda'])}), F('foto','Foto de perfil','file',{full:1,mb:4}), ...claveNueva],
  perfilDon: [SEC('Lo que puedes cambiar'), F('nombre','Nombre o razón social','text',{req:1,min:2,full:1,fijo:row => row?.cambiado,help:'El nombre se puede cambiar una sola vez.'}), tel(), ...claveNueva],
  fotoWeb: [F('titulo_web','Título para la página principal','text',{req:1,max:100,full:1})],
  anuncios: [SEC('Qué quieres decir'), F('tipo','Tipo','select',{req:1,o:[['aviso','Aviso: solo para leer'],['pregunta','Pregunta: necesito que contesten']]}),
    F('sede','Sede','select',{req:1,o:opc(['ambas','san_martin','tlaxcala'])}), F('mensaje','Mensaje o pregunta','textarea',{req:1,min:5,max:200,full:1,ph:'Ej. ¿Qué día puedes ayudar a limpiar la bodega?'}),
    F('cierra','Fecha límite','date',{req:1,check:v => v < HOY ? 'Elige hoy o una fecha posterior.' : '',help:'Después de este día ya no se puede contestar.'}),
    F('como','¿Cómo contestan?','select',{req:1,show:v => v.tipo === 'pregunta',o:[['opciones','Eligen entre mis opciones'],['libre','Escriben su día u hora'],['ambas','Opciones o escribir otra']]}),
    F('opciones','Opciones (una por renglón)','textarea',{req:1,full:1,ph:'Sábado en la mañana\nDomingo en la tarde',show:v => v.tipo === 'pregunta' && v.como !== 'libre',check:v => v.split('\n').filter(x => x.trim()).length < 2 ? 'Escribe al menos 2 opciones.' : ''})],
  avisar: [SEC('Qué vas a donar'), F('categoria','Categoría','select',{req:1,o:['Alimentos','Ropa','Medicamentos','Útiles'].map(x => [x, x])}), F('cantidad','Cantidad aproximada','text',{req:1,ph:'Ej. 20 kg',max:60}),
    SEC('Cuándo y dónde'), F('fecha','Fecha estimada','date',{req:1,check:v => v < HOY ? 'Elige hoy o una fecha posterior.' : ''}), F('punto','Punto de acopio','select',{req:1,o:opc(['san_martin','tlaxcala'])}), F('detalle','Detalle','textarea',{full:1,max:255})],
});

/* ---------- pantalla completa: el mismo formulario para todo ---------- */
let punto = [innerWidth / 2, innerHeight / 2];           // de dónde "nace" la pantalla
document.addEventListener('click', e => { if (e.clientX || e.clientY) punto = [e.clientX, e.clientY]; }, true);

const ICONO = { anuncios:'bell', campanas:'megaphone', donadores:'users', donaciones:'gift', beneficiarios:'smile', entregas:'truck', usuarios:'user', voluntarios:'heart', asignaciones:'heart', actividades:'calendar', ajuste:'box', banners:'globe', publicaciones:'camera', ejes:'globe', hitos:'star', aliados:'award', puntos:'pin', premios:'gift', campamentos:'tent', canje:'gift', perfilVol:'user', perfilDon:'user', avisar:'gift', penalizacion:'alert', puntosM:'star', diploma:'award', nivel:'trophy', insignia:'award', avance:'chart', fechaC:'calendar', fechaE:'calendar', surtir:'box', identidad:'globe', titulos:'doc', contacto:'mail', privacidad:'shield' };
const GUIA = { anuncios:'Escribe corto y claro. Las preguntas quedan pendientes hasta que contesten o llegue la fecha límite.', campanas:'Ponle un nombre que se antoje apoyar y define cuánto quieren juntar.', donadores:'Con el correo podemos mandarle sus reconocimientos.', donaciones:'Anota qué llegó y en qué punto de acopio se recibió.', beneficiarios:'Revisamos la CURP para no registrar dos veces a la misma persona.', entregas:'Solo puedes entregar lo que ya está verificado y disponible.', usuarios:'El rol decide qué puede ver cada quien.', voluntarios:'Con su cumpleaños le preparamos su tarjeta.', actividades:'Los puntos se ganan al asistir.', ajuste:'Úsalo solo si el conteo real no coincide. Queda guardado en el historial.',
  banners:'Es lo primero que se ve al entrar a la página.', publicaciones:'Aparece en «Noticias y actividades» de la página.', ejes:'Aparece en la sección «Lo que hacemos».', hitos:'Aparece en «Nuestra historia», un recuerdo por año.', aliados:'Su logo aparece en la sección de colaboradores.', puntos:'La gente verá aquí dónde dejar sus donativos.', identidad:'El nombre y los textos principales de la página.', titulos:'Los encabezados de cada sección de la página.', contacto:'Cómo nos pueden escribir y seguir.', privacidad:'Explica cómo cuidamos los datos.',
  perfilVol:'Mantén tu teléfono al día para avisarte de las jornadas.', perfilDon:'Con tu correo te llegan los reconocimientos.', avisar:'Un aviso no es una donación: cuenta cuando Tesorería la recibe.',
  canje:'La pieza se aparta del stock desde que registras el canje.', nivel:'Los niveles se ganan juntando puntos.', insignia:'Una medalla por un logro especial.' };
const WEB = ['banners','publicaciones','ejes','hitos','aliados','puntos','identidad','titulos','contacto'];

function vistaPrevia(k, a) {
  const img = a.imagen ? `<img src="${a.imagen}" alt="">` : K.ic(ICONO[k], 'ico--l');
  const t = { banners:a.titulo, publicaciones:a.titulo, ejes:a.nombre, hitos:[a.anio, a.titulo].filter(Boolean).join(' · '), aliados:a.nombre, puntos:a.nombre, identidad:a.sitio_titulo, titulos:a.hero_titulo, contacto:'Contáctanos' }[k];
  const d = { banners:a.texto, publicaciones:a.descripcion, ejes:a.descripcion, hitos:a.texto, aliados:a.url, puntos:[a.direccion, a.horario].filter(Boolean).join(' · '), identidad:a.hero_texto || a.sitio_descripcion, titulos:[a.titulo_nosotros, a.titulo_hacemos, a.titulo_ayudar].filter(Boolean).join(' / '), contacto:[a.contacto_whatsapp, a.contacto_correo, a.contacto_direccion].filter(Boolean).join(' · ') }[k];
  return `<div class="previa__img">${img}</div><h3>${esc(t || 'Aquí va el título').replace(/\n/g, '<br>')}</h3><p>${esc(d || 'Aquí va el texto.')}</p>${a.boton_texto ? `<span class="previa__btn">${esc(a.boton_texto)}</span>` : ''}`;
}
function pantalla({ titulo, sub, icono, cuerpo, pie = '' }, alCerrar) {
  const c = capa(`<div class="pantalla" role="dialog" aria-modal="true" aria-label="${esc(titulo)}" style="--x:${punto[0]}px;--y:${punto[1]}px"><header class="pantalla__cab"><button type="button" class="pantalla__volver" data-x>‹ Volver</button><span class="pantalla__ico">${K.ic(icono || 'doc', 'ico--l')}</span><div><h2>${esc(titulo)}</h2><small>${esc(sub || '')}</small></div></header>${cuerpo}${pie}</div>`, alCerrar);
  c.classList.add('capa--full');
  $$('[data-x]', c).forEach(b => b.onclick = () => c.pedirCierre());
  return c;
}
function abrir({ clave, row, titulo, sub, alGuardar, boton = row ? 'Guardar cambios' : 'Registrar', tabla = clave, valores, mensaje, al }) {
  if (clave === 'donaciones') {
    if (row) valores = undefined, row.anonimo = !row.id_donador;
    alGuardar = alGuardar || (d => guardarDonacion(row, d));
  }
  const fs = CAMPOS[clave], secciones = fs.filter(f => f.t === 'sec'), web = WEB.includes(clave); let sucio = false, v;
  const c = pantalla({ titulo, sub: sub || 'Lo que tiene * es obligatorio.', icono: ICONO[clave], cuerpo:
    `<form novalidate><div class="pantalla__cuerpo"><aside class="pantalla__lado">${web ? `<div class="previa"><span class="previa__et">Así se verá en la página</span><div data-previa></div></div>` : `<div class="guia"><img src="assets/img/mascota-iski-1.png" alt=""><p>${GUIA[clave] || 'Llena los datos y dale guardar.'}</p></div>`}${web ? `<p class="muted">${GUIA[clave] || ''}</p>` : ''}<div class="llevas"><strong data-llevas></strong><div class="avance"><i></i></div></div>${secciones.length > 1 ? `<nav class="pasos">${secciones.map((s, i) => `<button type="button" data-paso="${i}"><b>${i + 1}</b>${s.l}</button>`).join('')}</nav>` : ''}</aside><section class="pantalla__form">${conAlcance(() => camposHTML(fs, row || valores))}</section></div><footer class="pantalla__pie"><button type="button" class="btn-s" data-x style="height:2.7rem">Cancelar</button><button type="submit" class="btn-p"><span>${boton}</span></button></footer></form>` },
    async cerrar => { if (!sucio || await confirmar({ titulo: '¿Salir sin guardar?', texto: 'Se va a perder lo que escribiste.', ok: 'Sí, salir' })) cerrar(); });
  const form = $('form', c); recortarOpciones(form, clave); v = conectar(form, fs, row);
  const obligatorios = fs.filter(f => f.req || (f.reqNew && !row));
  const refrescar = () => {
    const a = v.valores();
    const visibles = obligatorios.filter(f => !form.querySelector(`[data-f="${f.n}"]`).hidden), n = visibles.filter(f => f.t === 'items' ? !f.check(a[f.n]) : a[f.n] !== '' && a[f.n] !== false).length;
    $('.llevas', c).hidden = !visibles.length;
    $('[data-llevas]', c).textContent = n === visibles.length ? '¡Listo para guardar!' : `Llevas ${n} de ${visibles.length} datos obligatorios`;
    $('.llevas i', c).style.width = (visibles.length ? n / visibles.length * 100 : 0) + '%';
    if (web) $('[data-previa]', c).innerHTML = vistaPrevia(clave, a);
  };
  form.addEventListener('input', () => { sucio = true; refrescar(); });
  form.addEventListener('change', () => { sucio = true; setTimeout(refrescar, 60); });
  $$('[data-x]', form).forEach(b => b.onclick = () => c.pedirCierre());
  $$('[data-paso]', c).forEach(b => b.onclick = () => $$('.f--sec', form)[+b.dataset.paso].scrollIntoView({ behavior: 'smooth', block: 'start' }));
  refrescar();
  form.onsubmit = async e => {
    e.preventDefault(); if (!v.validar()) return aviso('Te faltan datos: revisa lo marcado.', { tipo: 'bad' });
    const b = $('[type=submit]', form), datos = v.limpios(); delete datos.confirmar_password;
    await ocupar(b, 700); b.classList.add('hecho'); b.innerHTML = `${K.ic('check')}<span>Guardado</span>`; await espera(450);
    const fotoAntes = row?.foto, id = alGuardar ? alGuardar(datos) : guardar(tabla, row, datos); sucio = false;
    if (clave === 'entregas' && datos.foto && datos.foto !== fotoAntes) DB.fotos.unshift({ id: nid(DB.fotos), titulo: 'Entrega #' + id, origen: 'Entrega #' + id, id_entrega: id, zona: 'ambas', por: K.yo, fecha: HOY, estado: 'por_revisar', web: false, imagen: datos.foto }); c.cerrar(); paint(true, id);
    mensaje ? sello(mensaje) : aviso(row ? 'Cambios guardados.' : 'Registro creado.'); al?.();
  };
  setTimeout(() => $('.pantalla__form input:not([type=file]):not([disabled]),.pantalla__form select:not([disabled]),.pantalla__form textarea', c)?.focus({ preventScroll: true }), 450);
}
function detalle({ titulo, sub, icono, cuerpo, botones = [] }) {
  botones = botones.filter(b => !b.p || permitido(...b.p));
  const c = pantalla({ titulo, sub, icono, cuerpo: `<div class="pantalla__cuerpo pantalla__cuerpo--ver">${cuerpo}</div>`,
    pie: `<footer class="pantalla__pie">${botones.map((b, i) => `<button type="button" class="${b.k || 'btn-s'}" data-b="${i}"><span>${b.t}</span></button>`).join('')}<button type="button" class="btn-s" data-x>Cerrar</button></footer>` });
  $$('[data-b]', c).forEach(el => el.onclick = async () => { const b = botones[+el.dataset.b]; if (b.cerrar !== false) c.cerrar(); await b.fn(el, c); });
  setTimeout(() => $('.pantalla__volver', c).focus(), 100);
  return c;
}
function guardar(tabla, row, datos) {
  if (row) { Object.assign(row, datos); return row.id; }
  const r = { id: nid(DB[tabla]), ...datos };
  if (tabla === 'donaciones') Object.assign(r, { estado: 'recibida', por: K.yo });
  if (tabla === 'entregas') Object.assign(r, { estado: 'programada', resp: K.yo });
  if (tabla === 'campanas') Object.assign(r, { estado: 'borrador', acopio: 0 });
  if (tabla === 'usuarios') r.creado = HOY;
  if (tabla === 'donadores') r.puntos_acumulados = 0;
  if (tabla === 'voluntarios') Object.assign(r, { b1: 0, b2: 0, faltas: 0 });
  if (tabla === 'asignaciones') r.estado = 'asignada';
  DB[tabla].unshift(r); return r.id;
}

function guardarDonacion(row, d) {
  let donador = null;
  if (!d.anonimo) {
    donador = d.id_donador === 'nuevo' ? nid(DB.donadores) : +d.id_donador;
    if (d.id_donador === 'nuevo') DB.donadores.push({ id: donador, tipo_persona: 'fisica', nombre: 'Invitación', apellido: 'pendiente', email: d.correo_nuevo, puntos_acumulados: 0, activo: true, invitado: true });
  }
  const comun = { id_donador: donador, id_campana: d.id_campana || null, fecha_recepcion: d.fecha_recepcion, id_punto: d.id_punto, descripcion: d.descripcion };
  const ids = d.productos.map(x => {
    let { producto, unidad } = x;
    if (producto === '+') { producto = x.nuevo.trim(); DB.tipos.push([producto, unidad]); }
    unidad = unidad || DB.tipos.find(t => t[0] === producto)?.[1];
    return guardar('donaciones', row, { ...comun, producto, cantidad: +x.cantidad, unidad_medida: unidad, caduca: x.caduca });
  });
  if (d.id_donador === 'nuevo' && !d.anonimo) setTimeout(() => aviso('Invitación enviada a ' + d.correo_nuevo), 900);
  return ids[0];
}

/* ---------- tablas y fichas ---------- */
const NOMBRE = { anuncios: r => `el anuncio «${r.mensaje}»`, campanas: r => r.nombre, donadores: nomD, donaciones: r => `la donación #${r.id}`, beneficiarios: nomD, entregas: r => `la entrega #${r.id}`, usuarios: nomU, voluntarios: r => nomV(r.id), asignaciones: r => `la tarea de ${nomV(r.id_voluntario)}`, actividades: r => r.titulo, hitos: r => `${r.anio} · ${r.titulo}`, notificaciones: r => r.asunto };
const SING = { anuncios:'anuncio', campanas:'campaña', donadores:'donador', donaciones:'donación', beneficiarios:'beneficiario', entregas:'entrega', usuarios:'usuario', voluntarios:'voluntario', asignaciones:'tarea', actividades:'actividad', banners:'imagen de portada', publicaciones:'noticia', ejes:'área', hitos:'recuerdo', aliados:'aliado', puntos:'punto de acopio', premios:'premio', campamentos:'campamento', nivel:'nivel', insignia:'insignia', niveles:'nivel', insignias:'insignia' };
const FEM = ['campanas','donaciones','entregas','asignaciones','actividades','banners','publicaciones','ejes','insignias','insignia'];
const nuevoTxt = t => `${FEM.includes(t) ? 'Nueva' : 'Nuevo'} ${SING[t]}`;
const CLAVE = { niveles: 'nivel', insignias: 'insignia' };
const SVG = { edit:'M4 20h4L19 9l-4-4L4 16zM13.500 6.500l4 4', trash:'M4 7h16M9 7V4h6v3M6 7l1 14h10l1-14M10 11v6M14 11v6', ojo:'M2 12s3.500-6 10-6 10 6 10 6-3.500 6-10 6S2 12 2 12zM12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6' };
const ib = (a, icono, titulo, t, id, k = '') => `<button type="button" class="btn-i ${k}" data-a="${a}" data-t="${t}" data-id="${id}" title="${titulo}" aria-label="${titulo}">${SVG[icono] ? `<svg class="ico ico--s" viewBox="0 0 24 24"><path d="${SVG[icono]}"/></svg>` : K.ic(icono, 'ico--s')}</button>`;
const bt = (a, texto, t, id, k = '') => `<button type="button" class="btn-s ${k}" data-a="${a}" data-t="${t}" data-id="${id}">${texto}</button>`;
const ED = (t, r) => ib('editar', 'edit', 'Editar', t, r.id) + ib('borrar', 'trash', 'Eliminar', t, r.id);
const VER = (t, r, txt = 'Ver detalle') => ib('ver', 'ojo', txt, t, r.id);
const acc = h => `<div class="acc-t">${h}</div>`;
const nada = (t = 'No encontramos nada', s = 'Prueba con otra palabra o filtro.') => `<div class="nada"><img src="assets/img/mascota-iski-1.png" alt=""><strong>${t}</strong><span>${s}</span></div>`;
const tabla = (cols, rows, clave) => rows.length ? `<div class="scroll"><table class="tabla"><thead><tr>${cols.map(c => `<th>${c[0]}</th>`).join('')}</tr></thead><tbody>${rows.map((r, i) => `<tr class="fila-t" data-row="${clave}-${r.id}" style="--i:${Math.min(i, 12)}">${cols.map(c => `<td>${c[1](r)}</td>`).join('')}</tr>`).join('')}</tbody></table></div>` : nada();
const avanceC = r => { const p = r.meta_cantidad ? Math.min(100, Math.round(r.acopio / r.meta_cantidad * 100)) : 0; return `<div class="mini"><small>${r.acopio} / ${r.meta_cantidad} · ${p}%</small><div class="prog__b"><i style="--p:${p}%"></i></div></div>`; };
const unidad = e => by('donaciones', e.id_donacion).unidad_medida || '';

const LISTAS = {
 campanas: { filtros: [['','Todas'],['borrador','Borrador'],['activa','Activas'],['cerrada','Cerradas'],['cancelada','Canceladas']], campo: 'estado',
   cols: [['Campaña', r => `<strong>${esc(r.nombre)}</strong><small>Cierra el ${fecha(r.fecha_cierre)}</small>`], ['Avance', avanceC], ['Estado', r => st(r.estado)],
     ['Acciones rápidas', r => acc((r.estado === 'borrador' ? bt('estado:activa','Activar','campanas',r.id,'btn-s--ok') : r.estado === 'activa' ? bt('sumar','+ Avance','campanas',r.id,'btn-s--ok') + bt('fechaC','Extender','campanas',r.id) + bt('estado:cerrada','Cerrar','campanas',r.id) : r.estado === 'cerrada' ? bt('estado:activa','Reabrir','campanas',r.id) : '') + VER('campanas', r) + ED('campanas', r))]] },
 donadores: { filtros: [['','Todos'],['fisica','Personas'],['moral','Empresas'],['grupo','Grupos']], campo: 'tipo_persona',
   cols: [['Donador', r => `<strong>${esc(nomD(r))}</strong><small>${esc(r.email)}</small>`], ['Tipo', r => et(tx(r.tipo_persona), 'n')], ['Puntos y nivel', r => `${r.puntos_acumulados} pts ${et(nivelD(r.puntos_acumulados), 'w')}`], ['Activo', r => `<label class="sw sw--t" title="Activar o pausar"><input type="checkbox" data-activo="${r.id}" ${r.activo ? 'checked' : ''} aria-label="Donador activo"></label>`],
     ['Acciones rápidas', r => acc((r.activo ? bt('donar','+ Donación','donadores',r.id,'btn-s--ok') : '') + VER('donadores', r) + ib('constancia','award','Descargar reconocimiento','donadores',r.id) + ED('donadores', r))]] },
 donaciones: { filtros: [['','Todas'],['recibida','Por verificar'],['verificada','Verificadas'],['rechazada','Rechazadas']], campo: 'estado',
   cols: [['No.', r => '#' + r.id], ['Qué y quién', r => `<strong>${esc(r.producto)} · ${cu(r.cantidad, r.unidad_medida)}</strong><small>${esc(nomD(by('donadores', r.id_donador)))}</small>`], ['Recibido en', r => `${esc(nomP(r.id_punto || 1))}<small>${fecha(r.fecha_recepcion)}</small>`], ['Estado', r => st(r.estado)],
     ['Acciones rápidas', r => acc((r.estado === 'recibida' ? bt('verificar','Verificar','donaciones',r.id,'btn-s--ok') + bt('rechazar','Rechazar','donaciones',r.id,'btn-s--bad') : r.estado === 'verificada' && r.id_donador ? ib('constancia','down','Descargar constancia','donaciones',r.id) : '') + VER('donaciones', r) + ED('donaciones', r))]] },
 beneficiarios: { filtros: [['','Todos'],['fisica','Personas'],['moral','Empresas'],['grupo','Grupos']], campo: 'tipo_persona',
   cols: [['Nombre', r => `<strong>${esc(nomD(r))}</strong><small>${esc(r.curp || r.rfc || (r.representante ? 'Representa: ' + r.representante : 'Sin CURP'))}</small>`], ['Tipo', r => et(tx(r.tipo_persona), 'n')], ['Comunidad', r => esc(r.id_comunidad)], ['Estado', r => st(r.estado)],
     ['Acciones rápidas', r => acc((r.estado === 'en_espera' ? bt('activar','Activar','beneficiarios',r.id,'btn-s--ok') : bt('apoyar','+ Entrega','beneficiarios',r.id)) + VER('beneficiarios', r, 'Ver sus apoyos') + ED('beneficiarios', r))]] },
 entregas: { filtros: [['','Todas'],['programada','Programadas'],['en_proceso','En camino'],['completada','Entregadas'],['cancelada','Canceladas']], campo: 'estado',
   cols: [['Qué', r => `<strong>${esc(by('donaciones', r.id_donacion).producto || '—')} · ${cu(r.cantidad_entregada, unidad(r))}</strong><small>Entrega #${r.id}</small>`], ['Para', r => esc(nomD(by('beneficiarios', r.id_beneficiario)))], ['Cuándo', r => `${fecha(r.fecha_entrega)}<small>${r.fecha_entrega.slice(11)}</small>`], ['Va en', r => `${st(r.estado)}<span class="puntos-e">${[0,1,2].map(i => `<i class="${r.estado !== 'cancelada' && i <= ['programada','en_proceso','completada'].indexOf(r.estado) ? 'on' : ''}"></i>`).join('')}</span>`],
     ['Acciones rápidas', r => acc((r.estado === 'programada' ? bt('estado:en_proceso','Ya salió','entregas',r.id,'btn-s--ok') + bt('fechaE','Cambiar fecha','entregas',r.id) : r.estado === 'en_proceso' ? bt('estado:completada','Ya se entregó','entregas',r.id,'btn-s--ok') : r.estado === 'completada' ? ib('constancia','down','Descargar comprobante','entregas',r.id) : '') + bt('ver','Ver estado','entregas',r.id) + ED('entregas', r))]] },
 usuarios: { filtros: [['','Todos'],['ACTIVO','Activos'],['PENDIENTE','Pendientes'],['BLOQUEADO','Bloqueados'],['INACTIVO','Inactivos']], campo: 'estatus',
   cols: [['Nombre', r => `<strong>${esc(nomU(r))}</strong><small>${esc(r.email)}</small>`], ['Rol', r => et(tx(r.id_rol), 'n')], ['Estado', r => st(r.estatus)], ['Desde', r => fecha(r.creado)],
     ['Acciones rápidas', r => acc((r.estatus === 'PENDIENTE' && r.menor ? bt('permiso','Revisar permiso','usuarios',r.id,'btn-s--ok') : r.estatus === 'PENDIENTE' ? bt('aprobar','Aprobar','usuarios',r.id,'btn-s--ok') : r.estatus === 'BLOQUEADO' ? bt('desbloquear','Desbloquear','usuarios',r.id) : '') + ED('usuarios', r))]] },
 voluntarios: { cols: [['Voluntario', r => `<strong>${esc(nomV(r.id))}</strong><small>${esc(r.telefono_contacto || 'Sin teléfono')}</small>`], ['Zona', r => tx(r.zona_asignada)], ['Puede', r => tx(r.disponibilidad)], ['Cumpleaños', r => fecha(r.fecha_nacimiento)], ['Activo', r => r.activo ? et('Sí','ok') : et('No','w')], ['Acciones rápidas', r => acc(ib('constancia','cake','Descargar tarjeta de cumpleaños','voluntarios',r.id) + ED('voluntarios', r))]] },
};

function lista(clave) {
  const L = LISTAS[clave], q = (S.q[clave] || '').toLowerCase(), f = S.filtro[clave] || '';
  const texto = r => [NOMBRE[clave]?.(r), r.email, r.producto, r.curp, r.rfc, r.estado, r.estatus, r.id_rol, r.id_comunidad, r.id_donador && nomD(by('donadores', r.id_donador)), r.id_beneficiario && nomD(by('beneficiarios', r.id_beneficiario)), r.id_donacion && by('donaciones', r.id_donacion).producto].join(' ').toLowerCase();
  const base = DB[clave].filter(r => !q || texto(r).includes(q));
  return `${L.filtros ? `<div class="seg" role="group" aria-label="Filtrar">${L.filtros.map(([v, t]) => `<button type="button" data-a="filtro" data-t="${clave}" data-v="${v}" aria-pressed="${f === v}">${t} · ${v ? base.filter(r => r[L.campo] === v).length : base.length}</button>`).join('')}</div>` : ''}<div data-tabla="${clave}" style="width:100%">${tabla(L.cols, base.filter(r => !f || r[L.campo] === f), clave)}</div>`;
}
const listaCard = (clave, titulo, cls = 'c12') => K.card(cls, titulo, `<div class="herr"><label class="buscar">${K.ic('scan', 'ico--s')}<input type="search" data-q="${clave}" value="${esc(S.q[clave] || '')}" placeholder="Buscar ${SING[clave]}…" aria-label="Buscar ${SING[clave]}"></label></div><div class="herr" data-lista="${clave}">${lista(clave)}</div>`);
const boton = (t, texto = nuevoTxt(t), a = 'nuevo') => `<button type="button" class="btn-p" data-a="${a}" data-t="${t}">${K.ic('plus', 'ico--s')}<span>${texto}</span></button>`;
const pagina = (t, sub, body, right = '') => K.page(t, sub, body, '', right);
const tabs = (v, list) => `<div class="seg seg--t">${list.map(([id, t]) => `<button type="button" data-a="tab" data-t="${v}" data-v="${id}" aria-pressed="${(S.tab[v] || list[0][0]) === id}">${t}</button>`).join('')}</div>`;

const fichas = (t, info, extra = () => '') => DB[t].length ? `<div class="items">${DB[t].map((r, i) => { const [tit, sub, pill, icono] = info(r); return `<article class="ficha" data-row="${t}-${r.id}" style="--i:${i}"><div class="ficha__img">${r.imagen ? `<img src="${r.imagen}" alt="${esc(r.alt || tit)}">` : K.ic(icono)}</div><h3>${esc(tit)}</h3><p>${esc(sub)}</p><div class="ficha__pie">${pill}<div class="acc-t">${extra(r)}${ED(t, r)}</div></div></article>`; }).join('')}</div>` : nada('Todavía no hay nada', 'Usa el botón de arriba para agregar lo primero.');
const pub = r => r.activo ? et('Visible', 'ok') : et('Oculto', 'w');

/* ---------- formularios que hacen algo más que guardar ---------- */
const ACC = {
  ajuste: (a) => { const i = by('inventario', a.id_tipo_bien); const prev = [i.recibido, i.entregado]; Object.assign(i, { recibido: a.cantidad_total_recibida, entregado: a.cantidad_total_entregada, fecha: HOY, por: K.yo }); const id = nid(DB.movimientos); DB.movimientos.unshift({ id, idb: i.id, prev, clase: 'Ajuste', bien: i.nombre, det: a.motivo, fecha: HOY, por: K.yo }); return i.id; },
  canje: a => { const vol = by('voluntarios', a.id_voluntario), p = by('premios', a.id_premio); vol.b1 -= p.costo_puntos; p.stock--; const id = nid(DB.canjes); DB.canjes.unshift({ id, id_voluntario: vol.id, id_premio: p.id, puntos: p.costo_puntos, estado: 'pendiente', fecha: HOY }); return id; },
  penalizacion: a => { const vol = by('voluntarios', a.id_voluntario), pts = a.tipo === 'retardo' ? 2 : 5; vol.b1 = Math.max(0, vol.b1 - pts); vol.b2 = Math.max(0, vol.b2 - pts); if (a.tipo !== 'retardo') vol.faltas++; const id = nid(DB.penalizaciones); DB.penalizaciones.unshift({ id, id_voluntario: vol.id, actividad: by('actividades', a.id_actividad).titulo, tipo: a.tipo, puntos: pts, motivo: a.motivo, por: K.yo }); return id; },
  puntosM: a => { const vol = by('voluntarios', a.id_voluntario); (a.bolsa === 'ambas' ? ['b1','b2'] : [a.bolsa]).forEach(b => vol[b] = Math.max(0, vol[b] + a.ajuste)); return vol.id; },
  diploma: a => { const d = by('donadores', a.id_donador), id = nid(DB.diplomas); DB.diplomas.unshift({ id, folio: `JI-DON-EJEMPLO-${String(id).padStart(3, '0')}`, nivel: nivelD(d.puntos_acumulados), tipo: 'Donador', receptor: nomD(d), fecha: HOY }); return id; },
};
const FORM = { ajuste: ['Ajustar cantidades', 'Guardar ajuste', 'Inventario ajustado'], canje: ['Registrar canje', 'Registrar canje', 'Canje registrado'], penalizacion: ['Registrar penalización', 'Registrar', 'Penalización registrada'], puntosM: ['Ajustar puntos', 'Guardar ajuste', 'Puntos ajustados'], diploma: ['Crear diploma', 'Crear diploma', 'Diploma creado'] };
const formulario = (k, valores) => abrir({ clave: k, titulo: FORM[k][0], boton: FORM[k][1], mensaje: FORM[k][2], valores, alGuardar: ACC[k] });
const SECC = [['identidad','Portada y nosotros'],['titulos','Títulos de cada sección'],['contacto','Contacto y redes'],['privacidad','Aviso de privacidad']];

/* ---------- vistas ---------- */
const ZONA = { san_martin:'z-sm', tlaxcala:'z-tx', ambas:'z-am' };
function ranking() {
  const b = S.bolsa || 'b2', l = [...DB.voluntarios].sort((x, y) => y[b] - x[b]), max = l[0]?.[b] || 1;
  const podio = [1, 0, 2].filter(i => l[i]).map(i => { const r = l[i], n = nomV(r.id); return `<div class="podio__p p${i + 1}"><span class="podio__av">${esc(n.split(' ').map(x => x[0]).join(''))}</span><strong>${esc(n)}</strong><small>${r[b]} puntos</small><div class="podio__base">${i + 1}</div></div>`; }).join('');
  return K.card('c12', 'Ranking de voluntarios', `<div class="herr"><div class="seg">${[['b2','Para campamento'],['b1','Para premios']].map(([v, t]) => `<button type="button" data-a="bolsa" data-v="${v}" aria-pressed="${b === v}">${t}</button>`).join('')}</div></div><div class="podio">${podio}</div><ol class="rank">${l.map((r, i) => `<li data-row="bolsas-${r.id}" style="--i:${i}"><b>${i + 1}</b><div class="rank__n"><strong>${esc(nomV(r.id))}</strong><small>${tx(r.zona_asignada)}${r.faltas >= 2 ? ' · sin campamento (faltas)' : ''}</small></div><div class="prog__b"><i style="--p:${Math.round(r[b] / max * 100)}%;--i:${i}"></i></div><span class="pts">${r[b]} pts</span><div class="acc-t">${ib('puntos','star','Ajustar puntos','voluntarios',r.id)}${ib('diploma','award','Darle un diploma','voluntarios',r.id)}</div></li>`).join('')}</ol>`);
}
/* ---------- decoración de temporada (Sitio web) ---------- */
const efectosCfg = () => ({ activo: true, estacion: 'auto', ...(window.AjustesEfectos?.leer() || {}) });
function decoracion() {
  const c = efectosCfg(), ops = [['auto','Automática por fecha'],['invierno','❄️ Invierno'],['primavera','🌸 Primavera'],['verano','🌿 Verano'],['otono','🍂 Otoño']];
  return `<div class="g"><section class="card rise c12" data-row="efectos-1"><div class="card__cab"><h2>Decoración de temporada ${c.activo ? et('Prendida','ok') : et('Apagada','n')}</h2><button type="button" class="${c.activo ? 'btn-s' : 'btn-p'}" data-a="efecto">${c.activo ? 'Apagar' : 'Prender'}</button></div>
    <p class="muted">Copos, pétalos u hojas sobre la página principal. No tapa botones ni enlaces.</p>
    <div class="herr"><div class="seg seg--w" role="group" aria-label="Estación">${ops.map(([k, n]) => `<button type="button" data-a="estacionWeb" data-v="${k}" aria-pressed="${c.estacion === k}">${n}</button>`).join('')}</div></div>
    <p><button type="button" class="btn-p" data-ir="index.html">Ver la página</button></p></section></div>`;
}
/* ---------- anuncios ---------- */
const paraQuien = a => DB.voluntarios.filter(v => v.activo && (a.sede === 'ambas' || v.zona_asignada === a.sede || v.zona_asignada === 'ambas'));
const abierto = a => a.cierra >= HOY;
const SEDE = { ambas: 'Ambas sedes', san_martin: 'San Martín', tlaxcala: 'Tlaxcala' };
function listaAnuncios() {
  if (!DB.anuncios.length) return nada('Todavía no hay anuncios', 'Usa «Nuevo anuncio».');
  return `<div class="items items--a">${DB.anuncios.map((a, i) => { const p = paraQuien(a), q = a.tipo === 'pregunta', n = p.filter(v => q ? a.resp[v.id] : a.leidos.includes(v.id)).length;
    const mio = ROL !== 'coordinador' || a.sede === 'tlaxcala';
    return `<article class="ficha" data-row="anuncios-${a.id}" style="--i:${i}"><div class="ficha__cab">${et(q ? 'Pregunta' : 'Aviso', q ? 'w' : 'n')} ${et(abierto(a) ? 'Abierto' : 'Cerrado', abierto(a) ? 'ok' : 'n')}</div><h3>${esc(a.mensaje)}</h3><p>${SEDE[a.sede]} · ${abierto(a) ? 'cierra' : 'cerró'} el ${fecha(a.cierra)}</p><div class="mini mini--a"><small>${q ? 'Contestaron' : 'Lo abrieron'} ${n} de ${p.length}</small><div class="prog__b"><i style="--p:${p.length ? Math.round(n / p.length * 100) : 0}%"></i></div></div><div class="ficha__pie">${q ? bt('resultados', 'Ver respuestas', 'anuncios', a.id, 'btn-s--ok') : '<span></span>'}<div class="acc-t">${mio ? ib('borrar', 'trash', 'Eliminar', 'anuncios', a.id) : ''}</div></div></article>`; }).join('')}</div>`;
}
function verRespuestas(a) {
  const p = paraQuien(a), con = p.filter(v => a.resp[v.id]), sin = p.filter(v => !a.resp[v.id]);
  const nombres = l => lst(l.map(v => [esc(nomV(v.id)), SEDE[v.zona_asignada]]), 'Nadie.');
  const ops = (a.como === 'libre' ? [] : a.opciones).map(o => { const l = con.filter(v => a.resp[v.id].op.includes(o)); return bloque(`${esc(o)} · ${l.length}`, nombres(l)); }).join('');
  const libres = con.filter(v => a.resp[v.id].libre);
  detalle({ titulo: a.mensaje, sub: `${con.length} de ${p.length} contestaron · ${abierto(a) ? 'cierra' : 'cerró'} el ${fecha(a.cierra)}`, icono: 'bell',
    cuerpo: ops + (a.como === 'opciones' ? '' : bloque(`${a.como === 'libre' ? 'Su día u hora' : 'Otro horario'} · ${libres.length}`, lst(libres.map(v => [esc(nomV(v.id)), esc(a.resp[v.id].libre)]), 'Nadie.')))
      + bloque(`${abierto(a) ? 'Faltan por contestar' : 'No contestaron'} · ${sin.length}`, nombres(sin), 1) });
}

const V = {
 campanas: () => pagina('Campañas', 'Crea campañas de recaudación y sigue su avance.', listaCard('campanas', 'Todas las campañas'), boton('campanas')),
 donadores: () => pagina('Donadores', 'Registra a quienes donan y revisa sus puntos y niveles.', listaCard('donadores', 'Quiénes nos apoyan'), boton('donadores')),
 donaciones: () => pagina('Donaciones', 'Registra lo que llega y revísalo antes de entregarlo.', listaCard('donaciones', 'Lo que nos han donado'), boton('donaciones')),
 beneficiarios: () => pagina('Beneficiarios', 'Anota a quién apoyamos y revisa qué ha recibido.', listaCard('beneficiarios', 'A quién apoyamos'), boton('beneficiarios')),
 entregas: () => pagina('Entregas', 'Programa las entregas y sigue en qué va cada una.', listaCard('entregas', 'Todas las entregas'), boton('entregas')),
 usuarios: () => pagina('Usuarios', 'Cuentas, roles, aprobaciones y desbloqueos.', listaCard('usuarios', 'Las cuentas'), boton('usuarios')),
 voluntarios: () => { const t = S.tab.voluntarios || 'lista', act = by('actividades', S.qr);
   const body = t === 'lista' ? listaCard('voluntarios', 'Lista de voluntarios', 'c12')
     : t === 'asignaciones' ? K.card('c12', 'Quién hace qué', tabla([['Voluntario', r => esc(nomV(r.id_voluntario))], ['Entrega', r => '#' + r.id_entrega], ['Para el día', r => fecha(r.fecha_compromiso)], ['Estado', r => st(r.estado)], ['', r => acc((r.estado === 'asignada' ? bt('estado:aceptada','Aceptar','asignaciones',r.id,'btn-s--ok') : r.estado === 'aceptada' ? bt('estado:completada','Completar','asignaciones',r.id,'btn-s--ok') : '') + ib('borrar','trash','Eliminar','asignaciones',r.id))]], DB.asignaciones, 'asignaciones'), boton('asignaciones'))
     : K.card('c5', 'Código QR de asistencia', `<div class="form" style="grid-template-columns:1fr"><label>Actividad<select data-qr><option value="">Elige una actividad…</option>${DB.actividades.filter(a => a.estado !== 'completada').map(a => `<option value="${a.id}" ${a.id === S.qr ? 'selected' : ''}>${esc(a.titulo)}</option>`).join('')}</select></label></div>${act.id ? `<div class="qr-z">${K.qr()}</div><p style="text-align:center;font-weight:800">${esc(act.titulo)} · dura 2 horas</p>` : nada('Elige una actividad', 'Aquí va a salir el código.')}`)
     + K.card('c7', 'Pasar lista con PIN', `<form data-form="pin" novalidate><div class="form" style="grid-template-columns:1fr">${campo(F('id_voluntario','Voluntario','select',{req:1,o:optVol}), '', 0, true)}</div><div class="pin-in" aria-label="PIN de 6 dígitos">${[1,2,3,4,5,6].map(i => `<input inputmode="numeric" maxlength="1" aria-label="Dígito ${i}">`).join('')}</div><p class="muted" style="text-align:center">PIN de ejemplo: 482913</p><div class="f__acc"><button type="submit" class="btn-p"><span>Marcar asistencia</span></button></div></form>`)
     + K.card('c12', 'Quién ya llegó', tabla([['Voluntario', r => esc(nomV(r.v))], ['Actividad', r => esc(r.a)], ['Zona', r => tx(r.zona)], ['Cómo', r => r.metodo], ['Estado', () => et('Asistió', 'ok')]], DB.asistencias.map((a, i) => ({ id: i, ...a })), 'asistencias'));
   return pagina('Voluntarios', 'Suma voluntarios, repárteles tareas y pasa lista.', tabs('voluntarios', [['lista','Lista'],['asignaciones','Tareas'],['asistencia','Asistencia']]) + `<div class="g">${body}</div>`, t === 'lista' ? boton('voluntarios') : ''); },
 inventario: () => { const t = S.tab.inventario || 'existencias', pct = i => i.recibido ? Math.round((i.recibido - i.entregado) / i.recibido * 100) : 0;
   const body = t === 'existencias' ? K.card('c12', 'Lo que hay en almacén', tabla([['Qué', r => `<strong>${r.nombre}</strong><small>En ${r.unidad}</small>`], ['Llegó', r => r.recibido], ['Se entregó', r => r.entregado], ['Queda', r => `<div class="mini"><small>${r.recibido - r.entregado} · ${pct(r)}%</small><div class="prog__b"><i class="${pct(r) < 20 ? 'bad' : ''}" style="--p:${pct(r)}%"></i></div></div>`], ['¿Alcanza?', r => pct(r) < 20 ? et('Queda poco', 'bad') : et('Sí', 'ok')], ['Última vez', r => `${fecha(r.fecha)}<small>${esc(r.por)}</small>`], ['', r => acc(bt('ajustar','Ajustar','inventario',r.id))]], DB.inventario, 'inventario'), `<button type="button" class="btn-s" data-a="exportar" data-t="inventario">${K.ic('down','ico--s')}<span>Descargar PDF</span></button>`)
     : K.card('c12', 'Historial de movimientos', `<div class="herr"><div class="seg">${['','Entrada','Salida','Ajuste'].map(v => `<button type="button" data-a="filtro" data-t="movimientos" data-v="${v}" aria-pressed="${(S.filtro.movimientos || '') === v}">${v ? v + 's' : 'Todos'}</button>`).join('')}</div></div>${tabla([['Fecha', r => fecha(r.fecha)], ['Tipo', r => et(r.clase, r.clase === 'Entrada' ? 'ok' : r.clase === 'Salida' ? 'w' : 'n')], ['Qué', r => `<strong>${esc(r.bien)}</strong><small>${esc(r.det)}</small>`], ['Quién', r => esc(r.por || '—')], ['', r => r.prev ? bt('revertir','Deshacer','movimientos',r.id) : '']], DB.movimientos.filter(m => !S.filtro.movimientos || m.clase === S.filtro.movimientos), 'movimientos')}`);
   return pagina('Inventario', 'Revisa lo que hay en almacén y corrige cantidades.', tabs('inventario', [['existencias','Lo que hay'],['movimientos','Historial']]) + body, boton('ajuste', 'Ajustar cantidades', 'form')); },
 respaldos: () => pagina('Respaldos', 'Guarda copias de la información y recupéralas si hace falta.', `<div class="g">`
     + K.card('c6', 'Guardar una copia', `<p class="muted">Copia de toda la información en un archivo.</p><button type="button" class="btn-p" data-a="respaldar">${K.ic('db','ico--s')}<span>Guardar copia ahora</span></button><div id="av-r" hidden><div class="avance" role="progressbar" aria-label="Progreso de la copia"><i></i></div><small class="muted"></small></div><p class="muted" style="margin-top:1rem">Se guarda sola cada 30 días · la próxima: <strong>19 ene 2027</strong>.</p>`)
     + K.card('c6', 'Recuperar una copia', `<form data-form="importar" novalidate><label class="drop" id="drop-r">${K.ic('down','ico--l')}<span>Arrastra un archivo .sql.gz o .zip, o haz clic</span><input type="file" accept=".gz,.zip"></label><div class="f__acc"><button type="submit" class="btn-p btn-p--bad"><span>Recuperar</span></button></div></form>`)
     + K.card('c12', 'Historial', tabla([['Tipo', r => et(r.tipo, 'n')], ['Qué se hizo', r => r.op === 'Generación' ? 'Copia' : 'Recuperación'], ['Archivo', r => esc(r.archivo)], ['Tamaño', r => r.tam], ['Quién', r => r.quien], ['Fecha', r => fecha(r.fecha)], ['Estado', r => st(r.estado)], ['', r => acc(ib('constancia','down','Descargar','respaldos',r.id))]], DB.respaldos, 'respaldos')) + `</div>`),
 cms: () => { const t = S.tab.cms || 'banners';
   const info = { banners: r => [r.titulo, r.texto || '', pub(r), 'megaphone'], publicaciones: r => [r.titulo, `${tx(r.categoria)} · ${fecha(r.fecha_jornada)}`, pub(r), 'camera'], ejes: r => [r.nombre, r.descripcion, pub(r), 'globe'], hitos: r => [`${r.anio} · ${r.titulo}`, r.texto || '', pub(r), 'star'], aliados: r => [r.nombre, `${tx(r.tipo)}${r.nivel ? ' · ' + r.nivel : ''}`, pub(r), 'award'], puntos: r => [r.nombre, `${r.tipo === 'colaborador' ? 'Local de ' + r.colaborador : 'Del colectivo'} · ${tx(r.sede)} · ${r.direccion}`, pub(r), 'pin'] };
   const body = t === 'decoracion' ? decoracion() : t === 'textos' ? `<div class="g">${SECC.map(([k, n], i) => `<section class="card rise c6" data-row="ajustes-${k}" style="--i:${i}"><div class="card__cab"><h2>${n}</h2><button type="button" class="btn-s" data-a="textos" data-v="${k}">Editar</button></div>${CAMPOS[k].filter(f => AJ[f.n]).slice(0, 3).map(f => `<p class="dato"><small>${f.l.split(' (')[0]}</small>${esc(AJ[f.n])}</p>`).join('') || '<p class="muted">Todavía no hay texto.</p>'}</section>`).join('')}</div>` : fichas(t, info[t]);
   return pagina('Sitio web', 'Cambia las fotos y textos que se ven en la página.', tabs('cms', [['banners','Portada'],['publicaciones','Noticias'],['ejes','Lo que hacemos'],['hitos','Nuestra historia'],['aliados','Aliados'],['puntos','Puntos de acopio'],['textos','Textos y contacto'],['decoracion','Decoración']]) + body, t === 'textos' || t === 'decoracion' ? '' : boton(t)); },
 gamificacion: () => { const t = S.tab.gamificacion || 'ranking';
   const apartados = id => DB.canjes.filter(c => c.id_premio === id && ['pendiente','validado'].includes(c.estado)).length;
   const body = {
    ranking,
    niveles: () => `<div class="c12"><div class="card__cab"><h2>Niveles</h2>${boton('niveles')}</div><div class="niveles">${[...DB.niveles].sort((a, b) => a.puntos_minimos - b.puntos_minimos).map((n, i) => `<article class="ficha nivel" data-row="niveles-${n.id}" style="--i:${i}"><div class="ficha__img nivel--${i % 4}">${n.imagen ? `<img src="${n.imagen}" alt="">` : K.ic('trophy')}</div><h3>${esc(n.nombre)}</h3><p><strong>${n.puntos_minimos}${n.puntos_maximos ? ' a ' + n.puntos_maximos : ' o más'} puntos</strong><br>${esc(n.descripcion || '')}</p><div class="ficha__pie">${et('Nivel ' + (i + 1), 'n')}${acc(ED('niveles', n))}</div></article>`).join('')}</div></div>
      <div class="c12"><div class="card__cab"><h2>Insignias</h2>${boton('insignias')}</div>${fichas('insignias', r => [r.nombre, `${r.descripcion || ''} +${r.puntos_otorgados} pts`, r.activa ? et('Disponible','ok') : et('Pausada','w'), 'award'])}</div>`,
    premios: () => `<div class="c12"><div class="card__cab"><h2>Catálogo de premios</h2>${boton('premios')}</div>${fichas('premios', r => [r.nombre, `${r.costo_puntos} puntos · quedan ${r.stock}`, r.stock <= 3 ? et('Últimas piezas','bad') : r.activo ? et('Disponible','ok') : et('Pausado','w'), 'gift'], r => VER('premios', r, 'Ver premio'))}</div>`,
    canjes: () => K.card('c12', 'Stock de premios', `<div class="stock">${DB.premios.map(p => `<div class="stock__p" data-row="stock-${p.id}"><strong>${esc(p.nombre)}</strong><div><span><b>${p.stock}</b> libres</span><span><b>${apartados(p.id)}</b> apartados</span></div>${bt('surtir','+ Stock','premios',p.id)}</div>`).join('')}</div>`)
      + K.card('c12', 'Canjes', `<div class="herr"><div class="seg">${[['','Todos'],['pendiente','Pendientes'],['validado','Validados'],['entregado','Entregados'],['cancelado','Cancelados']].map(([v, n]) => `<button type="button" data-a="filtro" data-t="canjes" data-v="${v}" aria-pressed="${(S.filtro.canjes || '') === v}">${n} · ${v ? DB.canjes.filter(c => c.estado === v).length : DB.canjes.length}</button>`).join('')}</div></div>${tabla([['Voluntario', r => `<strong>${esc(nomV(r.id_voluntario))}</strong><small>${fecha(r.fecha)}</small>`], ['Premio', r => esc(by('premios', r.id_premio).nombre || '—')], ['Puntos', r => r.puntos], ['Estado', r => st(r.estado)], ['Acciones rápidas', r => acc((r.estado === 'pendiente' ? bt('validar','Validar premio','canjes',r.id,'btn-s--ok') : r.estado === 'validado' ? bt('entregar','Entregar','canjes',r.id,'btn-s--ok') : '') + (['pendiente','validado'].includes(r.estado) ? bt('anularCanje','Cancelar','canjes',r.id,'btn-s--bad') : ''))]], DB.canjes.filter(c => !S.filtro.canjes || c.estado === S.filtro.canjes), 'canjes')}`, boton('canje', 'Registrar canje', 'form')),
    penalizaciones: () => K.card('c12', 'Penalizaciones', tabla([['Voluntario', r => esc(nomV(r.id_voluntario))], ['Actividad', r => esc(r.actividad)], ['Tipo', r => tx(r.tipo)], ['Puntos', r => '−' + r.puntos], ['Motivo', r => esc(r.motivo || '—')], ['', r => bt('anular','Anular','penalizaciones',r.id)]], DB.penalizaciones, 'penalizaciones'), boton('penalizacion', 'Registrar penalización', 'form')),
    campamentos: () => K.card('c12', 'Campamentos', tabla([['Nombre', r => `<strong>${esc(r.nombre)}</strong><small>${tx(r.zona)}</small>`], ['Fechas', r => `${fecha(r.fecha_inicio)}<small>${fecha(r.fecha_fin)}</small>`], ['Lugares', r => r.cupo || '—'], ['Puntos', r => r.umbral_puntos], ['Ya pueden ir', r => DB.voluntarios.filter(v => v.b2 >= r.umbral_puntos && v.faltas < 2).length], ['Estado', r => st(r.estado)], ['', r => acc(ED('campamentos', r))]], DB.campamentos, 'campamentos'), boton('campamentos')),
    diplomas: () => K.card('c12', 'Diplomas entregados', tabla([['No.', r => r.folio], ['Para', r => esc(r.receptor)], ['Tipo', r => r.tipo], ['Nivel', r => r.nivel], ['Fecha', r => fecha(r.fecha)], ['PDF', r => ib('constancia','down','Descargar diploma','diplomas',r.id)]], DB.diplomas, 'diplomas'), boton('diploma', 'Crear diploma', 'form'))
   }[t]();
   return pagina('Gamificación', 'Revisa el ranking, crea niveles e insignias y entrega premios.', tabs('gamificacion', [['ranking','Ranking'],['niveles','Niveles e insignias'],['premios','Premios'],['canjes','Canjes'],['penalizaciones','Penalizaciones'],['campamentos','Campamentos'],['diplomas','Diplomas']]) + `<div class="g">${body}</div>`, t === 'ranking' ? boton('puntosM', 'Ajustar puntos', 'form') : ''); },
 planning: () => { const d = new Date(2026, 11 + S.mes, 1), y = d.getFullYear(), m = d.getMonth(), ym = `${y}-${String(m + 1).padStart(2, '0')}`;
   const del = DB.actividades.filter(a => a.fecha_inicio.startsWith(ym)).sort((a, b) => a.fecha_inicio.localeCompare(b.fecha_inicio));
   const sig = DB.actividades.filter(a => a.fecha_inicio >= HOY && a.estado === 'planeada').sort((a, b) => a.fecha_inicio.localeCompare(b.fecha_inicio))[0];
   const n = new Date(y, m + 1, 0).getDate(), ini = (d.getDay() + 6) % 7;
   const celdas = Array(ini).fill('<span></span>').join('') + Array.from({ length: n }, (_, i) => { const f = `${ym}-${String(i + 1).padStart(2, '0')}`, x = del.filter(a => a.fecha_inicio.startsWith(f)); return `<button type="button" class="dia ${f === HOY ? 'hoy' : ''} ${x.length ? 'con' : ''}" data-a="dia" data-v="${f}" aria-label="Agregar actividad el ${fecha(f)}">${i + 1}${x.map(a => `<i class="${ZONA[a.zona]}" title="${esc(a.titulo)}">${esc(a.titulo)}</i>`).join('')}</button>`; }).join('');
   const nombre = d.toLocaleDateString('es-MX', { month: 'long', year: 'numeric' });
   const faltan = sig ? Math.round((new Date(sig.fecha_inicio.slice(0, 10)) - new Date(HOY)) / 864e5) : 0;
   return pagina('Planning', 'Arma el calendario y revisa qué actividad sigue.', (sig ? `<section class="sigue rise"><div class="sigue__d"><b>${faltan}</b><span>${faltan === 1 ? 'día' : 'días'}</span></div><div><small>Lo que sigue</small><h2>${esc(sig.titulo)}</h2><p>${fecha(sig.fecha_inicio)} · ${sig.fecha_inicio.slice(11)} · ${tx(sig.zona)} · +${sig.puntos} puntos</p></div><button type="button" class="hb" data-a="ver" data-t="actividades" data-id="${sig.id}">Ver actividad</button></section>` : '')
     + `<div class="g">` + K.card('c8', nombre[0].toUpperCase() + nombre.slice(1), `<div class="cal">${['Lun','Mar','Mié','Jue','Vie','Sáb','Dom'].map(x => `<b>${x}</b>`).join('')}${celdas}</div><div class="zonas"><span class="z-sm">San Martín</span><span class="z-tx">Tlaxcala</span><span class="z-am">Ambas</span><small class="muted">Toca un día para agregar algo.</small></div>`, `<div style="display:flex;gap:.4rem"><button type="button" class="btn-s" data-a="mes" data-v="-1" aria-label="Mes anterior">‹</button><button type="button" class="btn-s" data-a="mes" data-v="1" aria-label="Mes siguiente">›</button></div>`)
     + K.card('c4', `Actividades del mes · ${del.length}`, del.length ? `<ul class="lista">${del.map((a, i) => `<li class="act ${ZONA[a.zona]}" data-row="actividades-${a.id}" style="--i:${i}"><div class="fecha"><b>${a.fecha_inicio.slice(8, 10)}</b><span>${MES[m]}</span></div><div class="fila__txt"><strong>${esc(a.titulo)}</strong><small>${tx(a.zona)} · ${a.puntos} pts</small>${st(a.estado)}</div>${acc(VER('actividades', a) + ED('actividades', a))}</li>`).join('')}</ul>` : nada('Mes libre', 'Todavía no hay actividades.')) + `</div>`, boton('actividades')); },
 reportes: () => { const r = S.rep;
   return pagina('Reportes', 'Elige un reporte, míralo y descárgalo en PDF.', `<div class="g">` + K.card('c5', 'Armar reporte', `<form novalidate data-form="reporte">${camposHTML(CAMPOS.reporte, S.repVals)}<div class="f__acc f__acc--par"><button type="submit" class="btn-p"><span>Ver en pantalla</span></button><button type="button" class="btn-s" data-pdf style="height:2.7rem">${K.ic('down','ico--s')}<span>Descargar PDF</span></button></div></form>`)
     + K.card('c7', r ? 'Así se ve · ' + tx(r.tipo) : 'Así se verá', r ? (r.filas.length ? K.table(r.cab, r.filas.map(f => f.map(esc))) : nada('No hay datos con esos filtros', 'Cambia las fechas.')) : nada('Aún no hay reporte', 'Llena los filtros y toca «Ver en pantalla».')) + `</div>`); },
 fotos: () => { const t = S.tab.fotos || 'por_revisar';
   const l = DB.fotos.filter(f => t === 'web' ? f.web : f.estado === t);
   const body = l.length ? `<div class="items">${l.map((f, i) => `<article class="ficha" data-row="fotos-${f.id}" style="--i:${i}"><div class="ficha__img"><img src="${f.imagen || 'assets/img/imagen-prueba.jpg'}" alt="${esc(f.titulo)}"></div><h3>${esc(f.web ? f.titulo_web : f.titulo)}</h3><p>${esc(f.origen)} · subió ${esc(f.por)} · ${fecha(f.fecha)}</p><div class="ficha__pie">${f.web ? et('En la página','ok') : f.estado === 'aprobada' ? et('Validada','ok') : et('Por revisar','w')}<div class="acc-t">${f.estado === 'por_revisar' ? bt('validarFoto','Validar','fotos',f.id,'btn-s--ok') + bt('rechazarFoto','Rechazar','fotos',f.id,'btn-s--bad') : f.web ? bt('quitarFoto','Quitar','fotos',f.id) : bt('publicarFoto','Poner en la página','fotos',f.id)}</div></div></article>`).join('')}</div>` : nada('No hay fotos aquí', 'Coordinación y administración las suben desde la app o al registrar una entrega.');
   return pagina('Fotos', 'Revisa la privacidad antes de usar una foto. Al validar una de entrega, se agradece a quien donó.', tabs('fotos', [['por_revisar','Por revisar'],['aprobada','Validadas'],['web','En la página']]) + body); },
 notificaciones: () => { const manda = puede('anuncios','crear'), tabA = manda && S.tab.notificaciones === 'anuncios';
   const nuevoA = manda ? `<button type="button" class="btn-p" data-a="anuncio" data-t="anuncios">${K.ic('plus', 'ico--s')}<span>Nuevo anuncio</span></button>` : '';
   const pest = manda ? tabs('notificaciones', [['sistema','Del sistema'],['anuncios',`Anuncios enviados · ${DB.anuncios.length}`]]) : '';
   if (tabA) return pagina('Notificaciones', 'Tus anuncios y lo que te han contestado.', pest + listaAnuncios(), nuevoA);
   const n = DB.notificaciones.filter(x => !x.leida).length, f = S.filtro.notificaciones || '';
   const l = DB.notificaciones.filter(x => !f || (f === 'nl' ? !x.leida : x.nivel === f)).sort((a, b) => a.leida - b.leida || b.fecha.localeCompare(a.fecha));
   const grupos = [['alta','Urgente','alert'],['media','Del sistema','bell'],['baja','Para enterarte','check']].map(([k, nombre, icono]) => { const g = l.filter(x => x.nivel === k); return g.length ? `<section class="avisos av--${k}"><h2>${K.ic(icono)} ${nombre} <span>${g.length}</span></h2><ul>${g.map((x, i) => `<li class="noti ${x.leida ? 'leida' : ''}" data-row="notificaciones-${x.id}" style="--i:${i}"><span class="punto"></span><div class="fila__txt"><strong>${esc(x.asunto)}</strong><small>${esc(x.mensaje)} · ${x.tipo} · ${fecha(x.fecha)}</small></div><div class="acc-t">${bt('ir','Ir a ver','notificaciones',x.id)}${x.leida ? '' : ib('leer','check','Marcar como leída','notificaciones',x.id)}${ib('borrar','trash','Eliminar','notificaciones',x.id)}</div></li>`).join('')}</ul></section>` : ''; }).join('');
   return pagina('Notificaciones', 'Revisa tus avisos, primero los urgentes.', pest + `<div class="seg seg--t">${[['','Todas'],['alta','Urgentes'],['media','Del sistema'],['baja','Para enterarte'],['nl',`Sin leer · ${n}`]].map(([v, t]) => `<button type="button" data-a="filtro" data-t="notificaciones" data-v="${v}" aria-pressed="${f === v}">${t}</button>`).join('')}</div>${grupos || nada('Todo al día', 'No hay avisos aquí.')}`, `<div class="acc-p">${n ? '<button type="button" class="btn-s" data-a="leerTodas"><span>Marcar todo como leído</span></button>' : ''}${nuevoA}</div>`); },
};

/* ---------- permisos por rol (rol_permiso + app/Services/PermisosUsuario.php) ---------- */
let ROL = 'superadmin', VISIBLES = [];
const PERM = {
  directiva: 'users.view users.approve users.block cms.manage reports.generate events.create events.edit attendance.scan evidence.upload inventory.view deliveries.view campaigns.manage penalties.manage rewards.manage notifications.send dashboard.view camps.manage rewards.deliver volunteers.manage'.split(' '),
  tesoreria: 'donations.create donors.manage inventory.view inventory.adjust beneficiaries.manage deliveries.create deliveries.view reports.generate dashboard.view rewards.deliver'.split(' '),
  coordinador: 'users.view_zone events.create events.edit attendance.scan evidence.upload inventory.view deliveries.view campaigns.manage penalties.manage notifications.send dashboard.view'.split(' '),
};
const crud = p => ({ crear: p, editar: p, eliminar: p });
const MAPA = {
  campanas: crud(['campaigns.manage']), donaciones: crud(['donations.create']), donadores: crud(['donors.manage']),
  beneficiarios: { ver: ['beneficiaries.manage'], ...crud(['beneficiaries.manage']) }, entregas: crud(['deliveries.create']),
  usuarios: { crear: ['users.create'], editar: ['users.create'], eliminar: ['roles.manage'], aprobar: ['users.approve'], desbloquear: ['users.block'] },
  voluntarios: crud(['volunteers.manage']), asignaciones: crud(['attendance.scan']), fotos: { ver: ['evidence.upload'], validar: ['evidence.upload'], publicar: ['cms.manage'] },
  planning: { crear: ['events.create'], editar: ['events.edit'], eliminar: ['events.edit'] },
  inventario: { editar: ['inventory.adjust'] }, cms: crud(['cms.manage']), anuncios: crud(['notifications.send']),
  gamificacion: { ...crud(['rewards.manage']), entregar: ['rewards.deliver'], campamentos: ['camps.manage'], penalizar: ['penalties.manage'] },
  reconocimientos: { ver: ['donors.manage','rewards.manage'], crear: ['donors.manage','rewards.manage'] },
};
const puede = (m, a) => ROL === 'superadmin' || (MAPA[m]?.[a] || []).some(x => PERM[ROL]?.includes(x));
const modDe = t => ({ actividades:'planning', banners:'cms', publicaciones:'cms', ejes:'cms', hitos:'cms', aliados:'cms', puntos:'cms', niveles:'gamificacion', insignias:'gamificacion', premios:'gamificacion', nivel:'gamificacion', insignia:'gamificacion' })[t] || t;
function permitido(a, t) {
  if (ROL === 'superadmin') return true;
  if (a === 'nuevo' || a === 'editar' || a === 'borrar') {
    if (t === 'notificaciones') return true;
    const acc = a === 'nuevo' ? 'crear' : a === 'editar' ? 'editar' : 'eliminar';
    return t === 'campamentos' ? puede('gamificacion', 'campamentos') : puede(modDe(t), acc);
  }
  if (a.startsWith('estado:')) return puede(modDe(t), 'editar');
  if (a === 'form') return t === 'penalizacion' ? puede('gamificacion','penalizar') : t === 'diploma' ? puede('reconocimientos','crear') : t === 'canje' ? puede('gamificacion','crear') : t === 'puntosM' ? puede('gamificacion','editar') : t === 'ajuste' ? puede('inventario','editar') : false;
  const M = { anuncio:['anuncios','crear'], resultados:['anuncios','crear'], verificar:['donaciones','editar'], rechazar:['donaciones','editar'], sumar:['campanas','editar'], fechaC:['campanas','editar'], fechaE:['entregas','editar'], donar:['donaciones','crear'], apoyar:['entregas','crear'], activar:['beneficiarios','editar'],
    ajustar:['inventario','editar'], revertir:['inventario','editar'], surtir:['gamificacion','editar'], validar:['gamificacion','editar'], entregar:['gamificacion','entregar'], anularCanje:['gamificacion','editar'], anular:['gamificacion','penalizar'],
    puntos:['gamificacion','editar'], diploma:['gamificacion','crear'], aprobar:['usuarios','aprobar'], desbloquear:['usuarios','desbloquear'], textos:['cms','editar'], efecto:['cms','editar'], estacionWeb:['cms','editar'], respaldar:['respaldos','crear'], dia:['planning','crear'], permiso:['usuarios','aprobar'], validarFoto:['fotos','validar'], rechazarFoto:['fotos','validar'], publicarFoto:['fotos','publicar'], quitarFoto:['fotos','publicar'] }[a];
  return M ? puede(...M) : true;
}
const SIN_TAB = { tesoreria: ['penalizaciones','campamentos'], coordinador: ['diplomas'] };
const SUBTITULO = {
  donaciones: 'Consulta lo que ha llegado y en qué estado está.', entregas: 'Consulta en qué va cada entrega.', inventario: 'Consulta lo que hay en almacén.',
  usuarios: 'Aprueba las cuentas nuevas y desbloquea las que lo necesiten.', gamificacion: { tesoreria: 'Consulta el ranking y premios, entrega canjes y crea diplomas.', coordinador: 'Consulta el ranking de tu sede y registra penalizaciones.' },
};
/* quita de la pantalla todo lo que el rol no puede hacer */
function podar(root) {
  if (ROL === 'superadmin') return;
  $$('[data-a]', root).forEach(b => { if (b.dataset.a !== 'dia' && !permitido(b.dataset.a, b.dataset.t)) b.remove(); });
  $$('[data-activo]', root).forEach(i => { if (!puede('donadores','editar')) i.disabled = true; });
  (SIN_TAB[ROL] || []).forEach(t => $(`[data-a="tab"][data-v="${t}"]`, root)?.remove());
  $$('[data-a="tab"][data-v="diplomas"]', root).forEach(b => { if (!puede('reconocimientos','ver')) b.remove(); });
  if (VISTA === 'inventario') $$('[data-row^="movimientos-"] td:last-child', root).forEach(td => { if (!puede('inventario','editar')) td.textContent = '—'; });
  const h1 = $('.pagh h1', root), p = $('.pagh p', root), consulta = ['donaciones','entregas','inventario'].includes(VISTA) && !['crear','editar','eliminar'].some(a => puede(VISTA, a));
  if (h1 && consulta && !$('.et', h1)) h1.insertAdjacentHTML('beforeend', ' ' + et('Solo consulta', 'w'));
  const sub = SUBTITULO[VISTA];
  if (p && sub) { const txt = VISTA === 'gamificacion' ? sub[ROL] : VISTA === 'usuarios' ? (puede('usuarios','crear') ? '' : sub) : consulta ? sub : ''; if (txt) p.textContent = txt; }
}
/* la coordinación solo ve su sede (Usuario::zonasVisibles). Se filtra al pintar; los datos no se tocan. */
function conAlcance(fn) {
  if (ROL === 'superadmin') return fn();
  const antes = {}, poner = (t, f) => { if (!(t in antes)) antes[t] = DB[t]; DB[t] = DB[t].filter(f); };
  poner('notificaciones', n => VISIBLES.includes(n.ir));
  if (ROL === 'coordinador') {
    const zonas = ['tlaxcala','ambas'];
    poner('voluntarios', v => zonas.includes(v.zona_asignada));
    const ids = DB.voluntarios.map(v => v.id), nombres = ids.map(nomV);
    ['asignaciones','penalizaciones','canjes'].forEach(t => poner(t, r => ids.includes(r.id_voluntario)));
    poner('actividades', a => zonas.includes(a.zona));
    poner('anuncios', a => a.sede !== 'san_martin');
    poner('campamentos', c => zonas.includes(c.zona));
    poner('fotos', f => zonas.includes(f.zona));
    poner('asistencias', a => nombres.includes(nomV(a.v)));
  }
  try { return fn(); } finally { Object.assign(DB, antes); }
}
/* en los formularios: opciones que el rol no debe ver */
function recortarOpciones(form, clave) {
  if (ROL === 'superadmin') return;
  if (ROL === 'tesoreria') $('[data-f="foto"]', form)?.remove();
  if (ROL === 'coordinador') $$('select[name="sede"] option', form).forEach(o => ['san_martin','ambas'].includes(o.value) && o.remove());
  if (ROL === 'coordinador') $$('select[name="zona"] option, select[name="zona_asignada"] option', form).forEach(o => ['san_martin'].includes(o.value) && o.remove());
  if (clave === 'voluntarios') $$('select[name="id_usuario"] option', form).forEach(o => o.value && by('usuarios', o.value).id_rol !== 'voluntario' && o.remove());
}

/* ---------- pintar y eventos ---------- */
function paint(quieto, nueva) {
  if (!VISTA || !V[VISTA]) return;
  const y = scrollY;
  MAIN.classList.toggle('quieto', !!quieto);
  conAlcance(() => { MAIN.innerHTML = V[VISTA](); enlazar(); podar(MAIN); });
  if (quieto) { MAIN.classList.add('entra'); scrollTo(0, y); } else { MAIN.classList.remove('entra'); requestAnimationFrame(() => requestAnimationFrame(() => MAIN.classList.add('entra'))); }
  K.alPintar?.();
  if (nueva != null) $$('[data-row]', MAIN).find(e => e.dataset.row.endsWith('-' + nueva))?.classList.add('nueva');
}
function refrescarLista(t) { conAlcance(() => { const z = $(`[data-lista="${t}"]`, MAIN); z.innerHTML = lista(t); podar(z); }); }
function enlazar() {
  $$('[data-form]', MAIN).forEach(form => {
    const k = form.dataset.form, btn = $('[type=submit]', form);
    if (k === 'pin') {
      const v = conectar(form, [F('id_voluntario','Voluntario','select',{req:1,o:optVol})]), cajas = $$('.pin-in input', form);
      cajas.forEach((c, i) => { c.oninput = () => { c.value = c.value.replace(/\D/g, ''); if (c.value) cajas[i + 1]?.focus(); }; c.onkeydown = e => { if (e.key === 'Backspace' && !c.value) cajas[i - 1]?.focus(); }; c.onpaste = e => { e.preventDefault(); [...e.clipboardData.getData('text').replace(/\D/g, '')].slice(0, 6 - i).forEach((d, j) => cajas[i + j].value = d); }; });
      form.onsubmit = async e => { e.preventDefault(); if (!v.validar()) return; await ocupar(btn);
        if (!S.qr || cajas.map(c => c.value).join('') !== '482913') { const z = $('.pin-in', form); z.classList.remove('sacude'); void z.offsetWidth; z.classList.add('sacude'); return aviso(S.qr ? 'Ese PIN no es.' : 'Primero elige la actividad.', { tipo: 'bad' }); }
        const id = +v.valores().id_voluntario, a = by('actividades', S.qr);
        if (DB.asistencias.some(x => x.v === id && x.a === a.titulo)) return aviso('Ya tenía su asistencia marcada.', { tipo: 'bad' });
        DB.asistencias.unshift({ v: id, a: a.titulo, zona: a.zona, metodo: 'PIN' }); sello('¡Asistencia lista!'); paint(true); };
      return;
    }
    if (k === 'importar') {
      const inp = $('input', form), d = $('.drop', form); let archivo;
      const tomar = f => { if (!f) return; if (!/\.(sql\.gz|zip)$/i.test(f.name)) return aviso('Solo se aceptan archivos .sql.gz o .zip.', { tipo: 'bad' }); archivo = f; $('span', d).textContent = f.name; d.classList.add('sobre'); };
      inp.onchange = () => tomar(inp.files[0]); d.ondragover = e => { e.preventDefault(); d.classList.add('sobre'); }; d.ondragleave = () => !archivo && d.classList.remove('sobre'); d.ondrop = e => { e.preventDefault(); tomar(e.dataTransfer.files[0]); };
      form.onsubmit = async e => { e.preventDefault(); if (!archivo) { d.classList.remove('sacude'); void d.offsetWidth; d.classList.add('sacude'); return aviso('Primero elige el archivo.', { tipo: 'bad' }); }
        if (!await confirmar({ titulo: '¿Recuperar esta copia?', texto: `Lo que hay ahora se cambiará por lo de ${archivo.name}.`, ok: 'Sí, recuperar' })) return;
        await ocupar(btn, 1600); const id = nid(DB.respaldos); DB.respaldos.unshift({ id, tipo: 'Manual', op: 'Restauración', archivo: archivo.name, tam: `${Math.max(1, Math.round(archivo.size / 1048576))} MB`, quien: K.yo, fecha: HOY, estado: 'Correcto' }); sello('Copia recuperada'); paint(true, id); };
      return;
    }
    const v = conectar(form, CAMPOS.reporte, S.repVals);
    const armar = () => { if (!v.validar()) { aviso('Revisa lo marcado.', { tipo: 'bad' }); return false; } S.repVals = v.valores(); S.rep = reporte(v.limpios()); return true; };
    form.onsubmit = async e => { e.preventDefault(); if (!armar()) return; await ocupar(btn); paint(true); };
    $('[data-pdf]', form).onclick = async e => { const b = e.currentTarget; if (!armar()) return; await descargar(b, `reporte_${S.rep.tipo}.pdf`, 'Reporte de ' + tx(S.rep.tipo), [S.rep.cab.join(' | '), ...S.rep.filas.map(f => f.join(' | '))]); paint(true); };
  });
}
function reporte(a) {
  const R = {
    donadores: [['Donador','Tipo','Puntos'], DB.donadores.map(d => [nomD(d), tx(d.tipo_persona), d.puntos_acumulados])],
    beneficiarios: [['Beneficiario','Comunidad','Estado'], DB.beneficiarios.map(b => [nomD(b), b.id_comunidad, tx(b.estado)])],
    campanas: [['Campaña','Meta','Juntado','Estado'], DB.campanas.filter(c => (!a.desde || c.fecha_cierre >= a.desde) && (!a.hasta || c.fecha_inicio <= a.hasta)).map(c => [c.nombre, c.meta_cantidad, c.acopio, tx(c.estado)])],
    donaciones: [['Fecha','Producto','Cantidad','Estado'], DB.donaciones.filter(d => (!a.desde || d.fecha_recepcion >= a.desde) && (!a.hasta || d.fecha_recepcion <= a.hasta) && (!a.producto || d.producto.toLowerCase().includes(a.producto.toLowerCase()))).map(d => [fecha(d.fecha_recepcion), d.producto, `${cu(d.cantidad, d.unidad_medida)}`, tx(d.estado)])],
    inventario: [['Qué','Llegó','Se entregó','Queda'], DB.inventario.map(i => [i.nombre, i.recibido, i.entregado, i.recibido - i.entregado])],
    voluntarios: [['Voluntario','Zona','Puntos'], DB.voluntarios.filter(v => a.region === 'todas' || v.zona_asignada === a.region).map(v => [nomV(v.id), tx(v.zona_asignada), v.b2])],
  }[a.tipo];
  const contar = (l, f) => Object.entries(l.reduce((o, x) => (o[f(x)] = (o[f(x)] || 0) + 1, o), {}));
  if (a.tipo === 'beneficiarios' && !puede('beneficiarios','ver')) return { tipo: a.tipo, cab: ['Comunidad', 'Total'], filas: contar(DB.beneficiarios, b => b.id_comunidad) };
  if (a.tipo === 'donadores' && !puede('donadores','editar')) return { tipo: a.tipo, cab: ['Tipo de donador', 'Total'], filas: contar(DB.donadores, d => tx(d.tipo_persona)) };
  return { tipo: a.tipo, cab: R[0], filas: R[1] };
}

/* ---------- ver detalle ---------- */
const datos = l => `<dl class="datos">${l.filter(x => x[1] !== undefined && x[1] !== '').map(([k, v], i) => `<div style="--i:${i}"><dt>${k}</dt><dd>${v}</dd></div>`).join('')}</dl>`;
const camino = (pasos, actual, cancelado) => `<ol class="camino ${cancelado ? 'camino--x' : ''}">${pasos.map(([t, s], i) => `<li class="${cancelado ? '' : i < actual ? 'ya' : i === actual ? 'ahora' : ''}" style="--i:${i}"><span>${i < actual && !cancelado ? K.ic('check') : i + 1}</span><strong>${t}</strong><small>${s}</small></li>`).join('')}</ol>`;
const bloque = (t, h, ancho) => `<section class="card ${ancho ? 'ancho' : ''}"><h2>${t}</h2>${h}</section>`;
const lst = (l, vacio) => l.length ? `<ul class="lista">${l.map(([a, b, c]) => `<li class="fila"><div class="fila__txt"><strong>${a}</strong><small>${b}</small></div>${c || ''}</li>`).join('')}</ul>` : `<p class="muted">${vacio}</p>`;
function ver(t, row) { return conAlcance(() => verDetalle(t, row)); }
function verDetalle(t, row) {
  const editar = { t: 'Editar', p: ['editar', t], fn: () => abrir({ clave: t, row, titulo: 'Editar ' + SING[t], sub: NOMBRE[t]?.(row) || row.nombre }) };
  const otra = () => ver(t, row);
  const cambiar = (estado, msg) => async el => { await ocupar(el); row.estado = estado; paint(true, row.id); document.querySelector('.capa--full:not(.sale)')?.cerrar(); sello(msg); setTimeout(otra, 900); };
  if (t === 'entregas') {
    const paso = ['programada','en_proceso','completada'].indexOf(row.estado), d = by('donaciones', row.id_donacion), b = by('beneficiarios', row.id_beneficiario), x = row.estado === 'cancelada';
    return detalle({ titulo: `Entrega #${row.id}`, sub: x ? 'Esta entrega se canceló.' : ['Todavía no sale.','Va en camino.','¡Ya se entregó!'][paso], icono: 'truck',
      cuerpo: bloque('¿En qué va?', camino([['Programada', 'Ya tiene fecha'], ['En camino', 'Salió del almacén'], ['Entregada', 'La recibió el beneficiario']], row.estado === 'completada' ? 3 : paso, x), 1)
        + bloque('Qué se entrega', datos([['Producto', esc(d.producto)], ['Cantidad', `${cu(row.cantidad_entregada, d.unidad_medida)}`], ['Cuándo', `${fecha(row.fecha_entrega)} · ${row.fecha_entrega.slice(11)}`], ['Responsable', row.resp], ['Notas', esc(row.observaciones || '')]]))
        + bloque('Para quién', datos([['Nombre', esc(nomD(b))], ['Comunidad', b.id_comunidad], ['Teléfono', puede('beneficiarios','ver') ? b.telefono || '—' : undefined]])),
      botones: [...(row.estado === 'programada' ? [{ t: 'Ya salió', p: ['estado:', 'entregas'], k: 'btn-p', cerrar: false, fn: cambiar('en_proceso', 'Va en camino') }] : row.estado === 'en_proceso' ? [{ t: 'Ya se entregó', p: ['estado:', 'entregas'], k: 'btn-p', cerrar: false, fn: cambiar('completada', '¡Entregado!') }] : []), editar] });
  }
  if (t === 'donaciones') {
    const don = by('donadores', row.id_donador), p = by('puntos', row.id_punto || 1), e = DB.entregas.filter(x => x.id_donacion === row.id), x = row.estado === 'rechazada';
    return detalle({ titulo: `${row.producto} · ${cu(row.cantidad, row.unidad_medida)}`, sub: `Donación #${row.id}`, icono: 'gift',
      cuerpo: bloque('¿En qué va?', camino([['Recibida', 'Llegó al punto de acopio'], ['Verificada', 'Se revisó que esté bien'], ['Entregada', 'Ya la tiene alguien']], x ? 0 : row.estado === 'recibida' ? 1 : disponible(row) <= 0 ? 3 : 2, x), 1)
        + bloque('Lo que se donó', datos([['Producto', esc(row.producto)], ['Cantidad', `${cu(row.cantidad, row.unidad_medida)}`], ['Queda por entregar', x ? '—' : `${cu(disponible(row), row.unidad_medida)}`], ['Fecha', fecha(row.fecha_recepcion)], ['Detalles', esc(row.descripcion || '')], ['Campaña', esc(by('campanas', row.id_campana).nombre || 'Donación general')], ['Caduca', row.caduca ? fecha(row.caduca) : ''], ['Registró', row.por]]))
        + bloque('Quién y dónde', datos([['Donó', esc(nomD(don))], ['Correo', puede('donadores','editar') ? esc(don.email || '') : undefined], ['Punto de acopio', esc(p.nombre || '—')], ['Local de', p.tipo === 'colaborador' ? esc(p.colaborador) : 'El colectivo'], ['Dirección', esc(p.direccion || '')]]))
        + bloque('Entregas hechas con esta donación', lst(e.map(x => [esc(nomD(by('beneficiarios', x.id_beneficiario))), `${cu(x.cantidad_entregada, row.unidad_medida)} · ${fecha(x.fecha_entrega)}`, st(x.estado)]), 'Todavía no se ha entregado nada.'), 1),
      botones: [...(row.estado === 'recibida' ? [{ t: 'Verificar', p: ['verificar'], k: 'btn-p', cerrar: false, fn: cambiar('verificada', 'Donación verificada') }] : []), editar] });
  }
  if (t === 'campanas') {
    const p = row.meta_cantidad ? Math.min(100, Math.round(row.acopio / row.meta_cantidad * 100)) : 0, dons = DB.donaciones.filter(d => d.id_campana === row.id);
    return detalle({ titulo: row.nombre, sub: row.descripcion || 'Campaña de recaudación', icono: 'megaphone',
      cuerpo: bloque('¿Cuánto llevamos?', `<div class="meta"><b>${p}%</b><span>${row.acopio} de ${row.meta_cantidad}</span></div><div class="avance"><i style="width:${p}%"></i></div>`, 1)
        + bloque('Datos', datos([['Estado', st(row.estado)], ['Tipo de meta', tx(row.tipo_meta)], ['Empezó', fecha(row.fecha_inicio)], ['Cierra', fecha(row.fecha_cierre)]]))
        + bloque('Donaciones de esta campaña', lst(dons.map(d => [esc(d.producto), `${cu(d.cantidad, d.unidad_medida)} · ${esc(nomD(by('donadores', d.id_donador)))}`, st(d.estado)]), 'Todavía no hay donaciones.')),
      botones: [...(row.estado === 'activa' ? [{ t: '+ Avance', p: ['sumar'], k: 'btn-p', fn: () => rapido('avance', row) }] : []), editar] });
  }
  if (t === 'donadores') { const dons = DB.donaciones.filter(d => d.id_donador === row.id);
    return detalle({ titulo: nomD(row), sub: `${tx(row.tipo_persona)} · nivel ${nivelD(row.puntos_acumulados)}`, icono: 'users',
      cuerpo: bloque('Contacto', datos([['Correo', esc(row.email)], ['Teléfono', row.telefono || '—'], ['Representante', esc(row.representante || row.representante_legal || '')], ['Puntos', row.puntos_acumulados]])) + (row.invitado ? bloque('Invitación', `<p>Pendiente: todavía no crea su cuenta. El enlace vale 7 días y se puede reenviar.</p>`, 1) : '') + bloque('Lo que ha donado', lst(dons.map(d => [esc(d.producto), `${cu(d.cantidad, d.unidad_medida)} · ${fecha(d.fecha_recepcion)}`, st(d.estado)]), 'Todavía no registra donaciones.')),
      botones: [...(row.invitado ? [{ t: 'Reenviar invitación', p: ['editar','donadores'], cerrar: false, fn: () => aviso('Invitación reenviada a ' + row.email) }] : []), { t: '+ Donación', p: ['donar'], k: 'btn-p', fn: () => abrir({ clave: 'donaciones', titulo: 'Nueva donación', valores: { id_donador: row.id } }) }, editar] }); }
  if (t === 'beneficiarios') { const l = DB.entregas.filter(e => e.id_beneficiario === row.id);
    return detalle({ titulo: nomD(row), sub: `${tx(row.tipo_persona)} · ${row.id_comunidad}`, icono: 'smile',
      cuerpo: bloque('Datos', datos([['Estado', st(row.estado)], ['CURP', row.curp || ''], ['RFC', row.rfc || ''], ['Representante', esc(row.representante || '')], ['Teléfono', row.telefono || '—'], ['Dirección', esc(row.direccion || '')]])) + bloque('Apoyos que ha recibido', lst(l.map(e => [esc(by('donaciones', e.id_donacion).producto || '—'), `${cu(e.cantidad_entregada, unidad(e))} · ${fecha(e.fecha_entrega)}`, st(e.estado)]), 'Todavía no ha recibido apoyos.')),
      botones: [{ t: '+ Entrega', p: ['apoyar'], k: 'btn-p', fn: () => abrir({ clave: 'entregas', titulo: 'Nueva entrega', valores: { id_beneficiario: row.id } }) }, editar] }); }
  if (t === 'premios') { const c = DB.canjes.filter(x => x.id_premio === row.id), alcanza = DB.voluntarios.filter(v => v.b1 >= row.costo_puntos);
    return detalle({ titulo: row.nombre, sub: `${row.costo_puntos} puntos · quedan ${row.stock}`, icono: 'gift',
      cuerpo: `<section class="card ancho premio"><div class="premio__img">${row.imagen ? `<img src="${row.imagen}" alt="">` : K.ic('gift')}</div><div><p>${esc(row.descripcion || 'Sin descripción.')}</p>${datos([['Cuesta', row.costo_puntos + ' puntos'], ['En stock', row.stock], ['Canjeados', c.filter(x => x.estado !== 'cancelado').length], ['Estado', row.activo ? et('Disponible','ok') : et('Pausado','w')]])}</div></section>`
        + bloque('A quién ya le alcanza', lst(alcanza.map(v => [esc(nomV(v.id)), `${v.b1} puntos para premios`]), 'A nadie todavía.')) + bloque('Últimos canjes', lst(c.map(x => [esc(nomV(x.id_voluntario)), fecha(x.fecha), st(x.estado)]), 'Nadie lo ha canjeado.')),
      botones: [...(row.stock > 0 && row.activo ? [{ t: 'Registrar canje', p: ['form', 'canje'], k: 'btn-p', fn: () => formulario('canje', { id_premio: row.id }) }] : []), { t: '+ Stock', p: ['surtir'], fn: () => rapido('surtir', row) }, editar] }); }
  if (t === 'actividades') return detalle({ titulo: row.titulo, sub: `${fecha(row.fecha_inicio)} · ${tx(row.zona)}`, icono: 'calendar',
      cuerpo: bloque('De qué trata', `<p>${esc(row.descripcion || 'Sin descripción todavía.')}</p>`, 1) + bloque('Datos', datos([['Empieza', `${fecha(row.fecha_inicio)} · ${row.fecha_inicio.slice(11)}`], ['Termina', row.fecha_fin ? row.fecha_fin.slice(11) : '—'], ['Puntos', row.puntos], ['Estado', st(row.estado)], ['En la página', row.publicar_en_web ? 'Sí' : 'No']])) + bloque('Quién asistió', lst(DB.asistencias.filter(a => a.a === row.titulo).map(a => [esc(nomV(a.v)), 'Con ' + a.metodo]), 'Todavía nadie.')),
      botones: [editar] });
}
function verPermiso(u) {
  const listo = u.permiso === 'enviado';
  detalle({ titulo: 'Permiso de ' + nomU(u), sub: listo ? 'Revisa el documento antes de activar la cuenta.' : u.permiso === 'rechazado' ? 'Rechazado: falta que lo suba otra vez.' : 'Todavía no sube el permiso.', icono: 'shield',
    cuerpo: bloque('Datos', datos([['Correo', esc(u.email)], ['Tutor', esc(u.tutor || '—')], ['Celular del tutor', u.tutor_cel || '—'], ['Aceptó el aviso de privacidad', fecha(u.acepto)], ['Permiso', u.permiso === 'enviado' ? 'permiso_firmado.pdf' : u.motivo_permiso ? 'Rechazado: ' + esc(u.motivo_permiso) : 'Sin subir']]), 1),
    botones: !listo ? [] : [{ t: 'Descargar PDF', cerrar: false, fn: el => descargar(el, 'permiso_firmado.pdf', 'Permiso firmado (ejemplo)', [nomU(u), 'Tutor: ' + (u.tutor || '')]) },
      { t: 'Aprobar cuenta', k: 'btn-p', p: ['aprobar'], fn: () => { u.estatus = 'ACTIVO'; u.permiso = 'aprobado'; paint(true, u.id); sello('Cuenta aprobada'); } },
      { t: 'Rechazar permiso', p: ['aprobar'], fn: async () => { const m = await confirmar({ titulo: 'Rechazar permiso', texto: nomU(u), motivo: '¿Qué debe corregir?', ok: 'Rechazar' }); if (!m) return; u.permiso = 'rechazado'; u.motivo_permiso = m; paint(true, u.id); sello('Permiso rechazado', true); } }] });
}
/* cambios rápidos de un solo dato */
function rapido(k, row) {
  const C = { avance: ['Sumar avance', row.nombre, 'campanas', d => { row.acopio += d.cantidad; return row.id; }, '¡Avance sumado!'],
    fechaC: ['Extender campaña', row.nombre, 'campanas', d => { row.fecha_cierre = d.fecha_cierre; return row.id; }, 'Fecha cambiada'],
    fechaE: ['Cambiar fecha', 'Entrega #' + row.id, 'entregas', d => { row.fecha_entrega = d.fecha_entrega; return row.id; }, 'Fecha cambiada'],
    surtir: ['Agregar stock', row.nombre, 'premios', d => { row.stock += d.cantidad; return row.id; }, 'Stock actualizado'] }[k];
  abrir({ clave: k, titulo: C[0], sub: C[1], boton: 'Guardar', alGuardar: C[3], mensaje: C[4], valores: k === 'fechaC' || k === 'fechaE' ? row : undefined });
}
const filaDe = el => el.closest('[data-row]');

async function accion(b) {
  const { a, t, v } = b.dataset, row = t && DB[t] ? by(t, b.dataset.id) : null;
  if (!permitido(a, t)) return aviso('Tu rol no tiene permiso para esta acción.', { tipo: 'bad' });
  if (a === 'tab') { S.tab[t] = v; return paint(); }
  if (a === 'filtro') { S.filtro[t] = v; if (LISTAS[t]) return refrescarLista(t); return paint(true); }
  if (a === 'bolsa') { S.bolsa = v; return paint(true); }
  if (a === 'mes') { S.mes += +v; return paint(true); }
  if (a === 'dia') return abrir({ clave: 'actividades', titulo: 'Nueva actividad', sub: fecha(v), valores: { fecha_inicio: v + 'T10:00', fecha_fin: v + 'T12:00' } });
  if (a === 'nuevo') return abrir({ clave: CLAVE[t] || t, tabla: t, titulo: nuevoTxt(t) });
  if (a === 'form') return formulario(t);
  if (a === 'anuncio') return abrir({ clave: 'anuncios', titulo: 'Nuevo anuncio', boton: 'Enviar anuncio', mensaje: '¡Anuncio enviado!', alGuardar: d => { const id = nid(DB.anuncios); DB.anuncios.unshift({ id, ...d, opciones: (d.opciones || '').split('\n').map(x => x.trim()).filter(Boolean), creado: HOY, por: K.yo, resp: {}, leidos: [] }); S.tab.notificaciones = 'anuncios'; return id; } });
  if (a === 'resultados') return conAlcance(() => verRespuestas(row));
  if (a === 'efecto' || a === 'estacionWeb') {
    const c = efectosCfg();
    if (a === 'efecto') c.activo = !c.activo; else c.estacion = v;
    window.AjustesEfectos?.guardar(c); sello(a === 'estacionWeb' ? 'Estación guardada' : c.activo ? 'Decoración prendida' : 'Decoración apagada'); return paint(true);
  }
  if (a === 'textos') return abrir({ clave: v, row: AJ, titulo: SECC.find(x => x[0] === v)[1], sub: 'Lo que escribas sale en la página.', alGuardar: d => { Object.assign(AJ, d); return v; } });
  if (a === 'editar') return abrir({ clave: CLAVE[t] || t, tabla: t, row, titulo: 'Editar ' + SING[t], sub: NOMBRE[t]?.(row) || row.nombre || row.titulo });
  if (a === 'ver') return ver(t, row);
  if (a === 'sumar') return rapido('avance', row);
  if (a === 'fechaC' || a === 'fechaE') return rapido(a, row);
  if (a === 'surtir') return rapido('surtir', row);
  if (a === 'donar') return abrir({ clave: 'donaciones', titulo: 'Nueva donación', valores: { id_donador: row.id } });
  if (a === 'apoyar') return abrir({ clave: 'entregas', titulo: 'Nueva entrega', valores: { id_beneficiario: row.id } });
  if (a === 'activar') { await ocupar(b); row.estado = 'activo'; sello('Activado'); return paint(true, row.id); }
  if (a === 'ajustar') return formulario('ajuste', { id_tipo_bien: row.id, cantidad_total_recibida: row.recibido, cantidad_total_entregada: row.entregado });
  if (a === 'puntos') return formulario('puntosM', { id_voluntario: row.id });
  if (a === 'borrar') {
    const nombre = NOMBRE[t]?.(row) || row.nombre || row.titulo;
    if (!await confirmar({ titulo: '¿Lo eliminamos?', texto: `Se va a borrar ${nombre}. Puedes deshacerlo unos segundos.`, ok: 'Sí, eliminar' })) return;
    const tr = $(`[data-row="${t}-${row.id}"]`, MAIN); tr?.classList.add('fuera'); await espera(430);
    const i = DB[t].indexOf(row); DB[t].splice(i, 1); paint(true);
    return aviso('Eliminado.', { deshacer: () => { DB[t].splice(i, 0, row); paint(true, row.id); } });
  }
  if (a.startsWith('estado:')) {
    const nuevo = a.split(':')[1]; await ocupar(b); row.estado = nuevo;
    sello({ en_proceso: 'Va en camino', completada: '¡Listo!', activa: 'Activada', cerrada: 'Cerrada' }[nuevo] || tx(nuevo)); return paint(true, row.id);
  }
  if (a === 'verificar') { await ocupar(b); row.estado = 'verificada'; sello('Donación verificada'); return paint(true, row.id); }
  if (a === 'rechazar') { const m = await confirmar({ titulo: 'Rechazar donación', texto: `${row.producto}, ${cu(row.cantidad, row.unidad_medida)}`, motivo: '¿Por qué se rechaza?', ok: 'Rechazar' }); if (!m) return; await ocupar(b); row.estado = 'rechazada'; row.descripcion = m; sello('Donación rechazada', true); return paint(true, row.id); }
  if (a === 'permiso') return verPermiso(row);
  if (a === 'validarFoto') {
    if (!await confirmar({ titulo: '¿Validar esta foto?', texto: 'Confirma: sin menores reconocibles, adultos con permiso y sin documentos, direcciones ni nombres.', icono: 'camera', tono: 'teal', ok: 'Sí, validar' })) return;
    row.estado = 'aprobada';
    const don = by('donaciones', by('entregas', row.id_entrega).id_donacion).id_donador;
    if (don) DB.agradecimientos.unshift({ id: nid(DB.agradecimientos), id_donador: don, motivo: row.titulo, fecha: HOY, leido: false, imagen: row.imagen });
    sello(don ? 'Foto validada y gracias enviadas' : 'Foto validada'); return paint(true, row.id);
  }
  if (a === 'rechazarFoto') { const m = await confirmar({ titulo: 'Rechazar foto', texto: row.titulo, motivo: '¿Por qué no se puede usar?', ok: 'Rechazar' }); if (!m) return; row.estado = 'rechazada'; row.motivo = m; sello('Foto rechazada', true); return paint(true); }
  if (a === 'publicarFoto') return abrir({ clave: 'fotoWeb', titulo: 'Poner en la página', sub: row.titulo, boton: 'Publicar', mensaje: 'Publicada en la página', alGuardar: d => { Object.assign(row, d, { web: true }); return row.id; } });
  if (a === 'quitarFoto') { row.web = false; sello('Quitada de la página'); return paint(true); }
  if (a === 'aprobar') { if (!await confirmar({ titulo: '¿Aprobar cuenta?', texto: `${nomU(row)} ya podrá entrar.`, icono: 'check', tono: 'teal', ok: 'Aprobar' })) return; await ocupar(b); row.estatus = 'ACTIVO'; sello('Cuenta aprobada'); return paint(true, row.id); }
  if (a === 'desbloquear') { await ocupar(b); row.estatus = 'ACTIVO'; sello('Cuenta desbloqueada'); return paint(true, row.id); }
  if (a === 'validar') { await ocupar(b); row.estado = 'validado'; sello('Premio validado'); return paint(true, row.id); }
  if (a === 'entregar') { await ocupar(b); row.estado = 'entregado'; sello('Premio entregado'); return paint(true, row.id); }
  if (a === 'anularCanje') { if (!await confirmar({ titulo: '¿Cancelar el canje?', texto: 'Se regresan los puntos y la pieza vuelve al stock.', ok: 'Sí, cancelar' })) return; await ocupar(b); row.estado = 'cancelado'; by('voluntarios', row.id_voluntario).b1 += row.puntos; by('premios', row.id_premio).stock++; sello('Canje cancelado', true); return paint(true, row.id); }
  if (a === 'anular') { if (!await confirmar({ titulo: '¿Anular penalización?', texto: 'Se regresan los puntos que se quitaron.', ok: 'Anular' })) return; filaDe(b).classList.add('fuera'); await espera(430); const vol = by('voluntarios', row.id_voluntario); vol.b1 += row.puntos; vol.b2 += row.puntos; if (row.tipo !== 'retardo') vol.faltas = Math.max(0, vol.faltas - 1); DB[t].splice(DB[t].indexOf(row), 1); sello('Penalización anulada'); return paint(true); }
  if (a === 'revertir') { if (!await confirmar({ titulo: '¿Deshacer este ajuste?', texto: `${row.bien} volverá a las cantidades de antes.`, ok: 'Deshacer' })) return; await ocupar(b); const i = by('inventario', row.idb); [i.recibido, i.entregado] = row.prev; delete row.prev; row.det += ' (deshecho)'; sello('Ajuste deshecho'); return paint(true, row.id); }
  if (a === 'leer') { row.leida = true; filaDe(b).classList.add('leida'); await espera(350); return paint(true); }
  if (a === 'leerTodas') { for (const el of $$('.noti:not(.leida)', MAIN)) { el.classList.add('leida'); await espera(90); } DB.notificaciones.forEach(x => { if (ROL === 'superadmin' || VISIBLES.includes(x.ir)) x.leida = true; }); await espera(250); sello('Todo leído'); return paint(true); }
  if (a === 'ir') { row.leida = true; return $(`.side__a[data-go="${row.ir}"]`)?.click(); }
  if (a === 'diploma') { if (!await confirmar({ titulo: 'Darle un diploma', texto: `Se creará un diploma para ${nomV(row.id)}.`, icono: 'award', tono: 'teal', ok: 'Crear' })) return; const id = nid(DB.diplomas); DB.diplomas.unshift({ id, folio: `JI-VOL-EJEMPLO-${String(id).padStart(3, '0')}`, nivel: '—', tipo: 'Voluntario', receptor: nomV(row.id), fecha: HOY }); return sello('Diploma creado'); }
  if (a === 'constancia') {
    const doc = { donadores: ['reconocimiento', 'Reconocimiento a donador', r => [nomD(r), 'Nivel ' + nivelD(r.puntos_acumulados)]], donaciones: ['constancia', 'Constancia de donación', r => [nomD(by('donadores', r.id_donador)), `${r.producto}: ${cu(r.cantidad, r.unidad_medida)}`, fecha(r.fecha_recepcion), 'No es un comprobante fiscal.']], entregas: ['comprobante', 'Comprobante de entrega', r => [nomD(by('beneficiarios', r.id_beneficiario)), `${by('donaciones', r.id_donacion).producto}: ${r.cantidad_entregada}`, fecha(r.fecha_entrega)]], voluntarios: ['cumpleanos', '¡Feliz cumpleaños!', r => [nomV(r.id), 'Con cariño, el colectivo Juventud Iskali.']], diplomas: ['diploma', 'Diploma de agradecimiento', r => [r.receptor, 'Folio ' + r.folio, fecha(r.fecha)]] }[t];
    if (t === 'respaldos') return descargar(b, row.archivo, 'Respaldo de ejemplo', [row.archivo, fecha(row.fecha)]);
    return descargar(b, `${doc[0]}_${row.id}.pdf`, doc[1], doc[2](row));
  }
  if (a === 'exportar') return descargar(b, 'inventario.pdf', 'Inventario', DB.inventario.map(i => `${i.nombre}: ${i.recibido - i.entregado} ${i.unidad} disponibles`));
  if (a === 'respaldar') {
    const z = $('#av-r', MAIN), bar = $('i', z), txt = $('small', z); z.hidden = false; b.disabled = true;
    for (const [p, s] of [[15,'Preparando…'],[45,'Juntando la información…'],[78,'Comprimiendo…'],[100,'Revisando el archivo…']]) { bar.style.width = p + '%'; txt.textContent = `${s} ${p}%`; await espera(550); if (!z.isConnected) break; }
    const id = nid(DB.respaldos); DB.respaldos.unshift({ id, tipo: 'Manual', op: 'Generación', archivo: `backup_iskali_20261224_${id}.sql.gz`, tam: '18 MB', quien: K.yo, fecha: HOY, estado: 'Correcto' });
    sello('¡Copia guardada!'); return paint(true, id);
  }
}
let ocupado = false;
document.addEventListener('click', async e => {
  const b = e.target.closest('#main [data-a]'); if (!b || !VISTA || ocupado) return;
  ocupado = true; try { await accion(b); } finally { ocupado = false; }
});
document.addEventListener('input', e => { const q = e.target.dataset?.q; if (!q) return; S.q[q] = e.target.value; refrescarLista(q); });
document.addEventListener('change', e => {
  if (e.target.matches('[data-qr]')) { S.qr = +e.target.value; paint(true); }
  if (e.target.matches('[data-activo]')) { const d = by('donadores', e.target.dataset.activo); d.activo = e.target.checked; aviso(`${nomD(d)} ${d.activo ? 'está activo' : 'quedó en pausa'}.`); setTimeout(() => paint(true, d.id), 300); }
});

return {
  tiene: v => !!V[v],
  abrir(main, vista, piezas, rol, visibles) { K = piezas; MAIN = main; VISTA = vista; ROL = rol; VISIBLES = visibles; $$('.capa').forEach(c => c.remove()); paint(); },
  reiniciar() { S.tab = {}; S.filtro = {}; S.q = {}; S.mes = 0; delete S.rep; delete S.repVals; delete S.qr; delete S.bolsa; },
  tab(vista, t) { S.tab[vista] = t; },
  nuevo(t) { accion({ dataset: { a: 'nuevo', t } }); },
  formulario(piezas, opciones) { K = piezas; abrir(opciones); },
  usar(piezas) { K = piezas; }, detalle, paraQuien, camino, bloque, datos, hoy: HOY,
  fecha,
  confirmar, sello, aviso, descargar, db: DB,
  salir() { VISTA = null; MAIN?.classList.remove('quieto'); $$('.capa').forEach(c => c.remove()); },
};
})();

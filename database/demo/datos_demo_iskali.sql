-- Juventud Iskali - datos de prueba para iskali_nueva (NO usar en produccion)
-- 1) Catalogo de insignias, niveles y premios (tu catalogo-ejemplo.sql)
-- Catalogo de EJEMPLO para la base nueva. Haga una copia de la base antes de ejecutarlo.
-- Lo nuevo entra APAGADO (activo/activa = 0) para que lo revise. Las imagenes van en public/img/diseno/.
SET NAMES utf8mb4;

-- Nombres de rol para la interfaz (coinciden con el maquetado)
UPDATE roles SET nombre='SuperAdmin' WHERE slug='superadmin';
UPDATE roles SET nombre='Directiva' WHERE slug='directiva';
UPDATE roles SET nombre='Tesorería' WHERE slug='tesoreria';
UPDATE roles SET nombre='Coordinador Operativo' WHERE slug='coordinador';
UPDATE roles SET nombre='Voluntario' WHERE slug='voluntario';
UPDATE roles SET nombre='Donador' WHERE slug='donador';

START TRANSACTION;

UPDATE insignias SET imagen_url='img/diseno/insignias/primera-donacion.png' WHERE nombre='Primera donacion';
UPDATE insignias SET imagen_url='img/diseno/insignias/aliado-constante.png' WHERE nombre='Aliado constante';
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Corazón generoso','Diez aportaciones verificadas',100,'img/diseno/insignias/corazon-generoso.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Corazón generoso');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Despensa llena','Aportar alimentos en tres campañas',40,'img/diseno/insignias/despensa-llena.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Despensa llena');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Ropero solidario','Aportar ropa o calzado en buen estado',30,'img/diseno/insignias/ropero-solidario.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Ropero solidario');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Mochila lista','Apoyar una campaña de útiles escolares',30,'img/diseno/insignias/mochila-lista.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Mochila lista');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Salud para todos','Apoyar una campaña de medicamentos',30,'img/diseno/insignias/salud-para-todos.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Salud para todos');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Primer paso','Asistir a la primera actividad',10,'img/diseno/insignias/primer-paso.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Primer paso');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Siempre puntual','Cinco asistencias sin retardo',25,'img/diseno/insignias/siempre-puntual.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Siempre puntual');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Racha de fuego','Asistir cuatro semanas seguidas',40,'img/diseno/insignias/racha-de-fuego.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Racha de fuego');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Guardián verde','Tres actividades ambientales',30,'img/diseno/insignias/guardian-verde.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Guardián verde');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Manos a la obra','Diez actividades con asistencia',60,'img/diseno/insignias/manos-a-la-obra.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Manos a la obra');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Fábrica de sonrisas','Participar en "Un juguete, una sonrisa"',30,'img/diseno/insignias/sonrisas.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Fábrica de sonrisas');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Ojo de cronista','Subir evidencias aprobadas de tres jornadas',25,'img/diseno/insignias/cronista.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Ojo de cronista');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Cero residuo','Participar en recolecta de tapitas o colillas',20,'img/diseno/insignias/cero-residuo.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Cero residuo');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Rumbo al campamento','Alcanzar los puntos para un campamento',0,'img/diseno/insignias/campista.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Rumbo al campamento');
INSERT INTO insignias (nombre,descripcion,puntos_otorgados,imagen_url,activa) SELECT 'Voz Iskali','Invitar a una persona que complete su primera jornada',20,'img/diseno/insignias/voz-iskali.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM insignias WHERE nombre='Voz Iskali');
UPDATE niveles_gamificacion SET imagen_url='img/diseno/niveles/nivel-bronce.png' WHERE nombre='Bronce';
UPDATE niveles_gamificacion SET imagen_url='img/diseno/niveles/nivel-plata.png' WHERE nombre='Plata';
UPDATE niveles_gamificacion SET imagen_url='img/diseno/niveles/nivel-oro.png' WHERE nombre='Oro';
UPDATE niveles_gamificacion SET imagen_url='img/diseno/niveles/nivel-diamante.png' WHERE nombre='Diamante';
UPDATE cat_premios SET imagen_url='img/diseno/premios/playera.png' WHERE nombre='Playera Iskali';
UPDATE cat_premios SET imagen_url='img/diseno/premios/termo.png' WHERE nombre='Termo Iskali';
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Pulsera Iskali','Pulsera de tela con el nombre del colectivo',8,0,'img/diseno/premios/pulsera.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Pulsera Iskali');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Paquete de calcomanías','Cuatro calcomanías de la temporada',5,0,'img/diseno/premios/stickers.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Paquete de calcomanías');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Pin Iskali','Pin metálico para mochila o gafete',10,0,'img/diseno/premios/pin.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Pin Iskali');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Libreta de jornadas','Libreta para apuntar ideas y actividades',15,0,'img/diseno/premios/libreta.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Libreta de jornadas');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Paliacate Iski','Paliacate como el de nuestra mascota',12,0,'img/diseno/premios/paliacate.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Paliacate Iski');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Gorra Iskali','Gorra para jornadas al aire libre',25,0,'img/diseno/premios/gorra.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Gorra Iskali');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Bolsa de tela','Bolsa reutilizable para tus compras',18,0,'img/diseno/premios/bolsa.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Bolsa de tela');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Botella reutilizable','Botella para evitar plásticos de un solo uso',22,0,'img/diseno/premios/botella.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Botella reutilizable');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Taza Iskali','Taza de cerámica con logotipo',20,0,'img/diseno/premios/taza.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Taza Iskali');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Mochila ligera','Mochila para campamentos',60,0,'img/diseno/premios/mochila.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Mochila ligera');
INSERT INTO cat_premios (nombre,descripcion,costo_puntos,stock,imagen_url,activo) SELECT 'Sudadera Iskali','Sudadera de temporada',80,0,'img/diseno/premios/sudadera.png',0 FROM DUAL WHERE NOT EXISTS (SELECT 1 FROM cat_premios WHERE nombre='Sudadera Iskali');

COMMIT;

-- ---------------------------------------------------------------------------
-- 2) DATOS DE PRUEBA. Todas las cuentas nuevas: contrasena Iskali2026!
--    Correos @demo.iskali.test. Se ejecuta una sola vez y todo o nada.
-- ---------------------------------------------------------------------------
DROP PROCEDURE IF EXISTS cargar_demo;
DELIMITER $$
CREATE PROCEDURE cargar_demo()
proc: BEGIN
  DECLARE i, j, n INT DEFAULT 0;
  DECLARE v_hash VARCHAR(255);
  DECLARE v_admin, v_dir, v_tes, v_coord, v_u, v_don, v_dona, v_ben, v_ent, v_act, v_vol, v_inv, v_tipo, v_camp, v_punto, v_com INT UNSIGNED;
  DECLARE v_rol_vol, v_rol_don INT UNSIGNED;
  DECLARE v_cant, v_antes DECIMAL(12,2);
  DECLARE v_estado, v_zona, v_nom, v_ape, v_tipod VARCHAR(100);
  DECLARE v_fecha DATETIME;
  DECLARE EXIT HANDLER FOR SQLEXCEPTION BEGIN ROLLBACK; RESIGNAL; END;

  IF EXISTS (SELECT 1 FROM usuarios WHERE email LIKE '%@demo.iskali.test') THEN
    SELECT 'Los datos de prueba YA estaban cargados. No se hizo nada.' AS aviso; LEAVE proc;
  END IF;

  SELECT u.id_usuario, u.contrasena_hash INTO v_admin, v_hash FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol
   WHERE r.slug='superadmin' AND u.email='superadmin1@iskali.test';
  IF v_admin IS NULL THEN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT='No existe superadmin1@iskali.test (base equivocada).'; END IF;
  SET @iskali_usuario_id = v_admin;
  SELECT id_rol INTO v_rol_vol FROM roles WHERE slug='voluntario';
  SELECT id_rol INTO v_rol_don FROM roles WHERE slug='donador';
  SELECT MIN(u.id_usuario) INTO v_dir FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE r.slug='directiva';
  SELECT MIN(u.id_usuario) INTO v_tes FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE r.slug='tesoreria';
  SELECT MIN(u.id_usuario) INTO v_coord FROM usuarios u JOIN roles r ON r.id_rol=u.id_rol WHERE r.slug='coordinador';

  START TRANSACTION;

  -- Voluntarios (40): activos, pendientes, inactivos, bloqueados y menores
  SET i=1;
  WHILE i<=40 DO
    SET v_nom = ELT(1+(i-1)%20,'Alondra','Bruno','Camila','Diego','Elena','Fabian','Gabriela','Hugo','Ivana','Jorge','Karla','Leonel','Mariana','Nestor','Olivia','Pablo','Regina','Saul','Tania','Uriel');
    SET v_ape = ELT(1+(i*7)%10,'Aguilar','Bautista','Cortes','Dominguez','Estrada','Fuentes','Gomez','Herrera','Juarez','Lara');
    SET v_estado = IF(i<=28,'ACTIVO',IF(i<=33,'PENDIENTE',IF(i<=37,'INACTIVO','BLOQUEADO')));
    SET v_zona = ELT(1+i%3,'san_martin','tlaxcala','ambas');
    INSERT INTO usuarios (id_rol,nombre,apellido,email,contrasena_hash,estatus,intentos_fallidos,email_verificado_en,acepto_privacidad_en,ultimo_acceso,created_at)
    VALUES (v_rol_vol,v_nom,CONCAT(v_ape,' Demo'),CONCAT('vol',LPAD(i,2,'0'),'@demo.iskali.test'),v_hash,v_estado,IF(v_estado='BLOQUEADO',5,0),NOW(),NOW(),
            IF(v_estado='ACTIVO',NOW()-INTERVAL i DAY,NULL),NOW()-INTERVAL (i*9) DAY);
    SET v_u = LAST_INSERT_ID();
    INSERT INTO voluntarios (id_usuario,telefono_contacto,fecha_nacimiento,zona_asignada,disponibilidad,activo,fecha_ingreso,notas,tutor_nombre,tutor_telefono)
    VALUES (v_u,CONCAT('24800',LPAD(10000+i,5,'0')),
            IF(i%6=0, CURDATE()-INTERVAL 16 YEAR-INTERVAL i DAY, CURDATE()-INTERVAL (19+i%12) YEAR + INTERVAL (i%9) DAY),
            v_zona, ELT(1+i%3,'fines_semana','entre_semana','bajo_demanda'), v_estado='ACTIVO',
            CURDATE()-INTERVAL (i*9) DAY, 'Dato de prueba',
            IF(i%6=0,CONCAT('Tutor de ',v_nom),NULL), IF(i%6=0,'2480099999',NULL));
    SET v_vol = LAST_INSERT_ID();
    IF i%6=0 THEN
      INSERT INTO permisos_tutor (id_voluntario,archivo_ruta,estado,motivo_rechazo,id_usuario_revisor,revisado_en)
      VALUES (v_vol,'permisos/demo/permiso.pdf',ELT(1+(i DIV 6)%3,'enviado','aprobado','rechazado'),
              IF((i DIV 6)%3=2,'La firma no se ve',NULL), IF((i DIV 6)%3=0,NULL,v_dir), IF((i DIV 6)%3=0,NULL,NOW()));
    END IF;
    SET i=i+1;
  END WHILE;

  -- Donadores (45): 20 personas con cuenta, 7 sin cuenta, 10 empresas, 8 grupos
  SET i=1;
  WHILE i<=45 DO
    SET v_nom = ELT(1+(i-1)%15,'Andrea','Benito','Carmen','Daniel','Erika','Felipe','Gloria','Hector','Irene','Julio','Lidia','Marco','Noemi','Oscar','Paola');
    SET v_ape = ELT(1+(i*3)%9,'Luna','Mejia','Nava','Ortiz','Ponce','Rios','Salas','Tellez','Vargas');
    SET v_tipod = IF(i<=27,'persona',IF(i<=37,'organizacion','grupo'));
    SET v_u = NULL;
    IF i<=20 THEN
      INSERT INTO usuarios (id_rol,nombre,apellido,email,contrasena_hash,estatus,email_verificado_en,acepto_privacidad_en,created_at)
      VALUES (v_rol_don,v_nom,CONCAT(v_ape,' Demo'),CONCAT('don',LPAD(i,2,'0'),'@demo.iskali.test'),v_hash,IF(i=20,'INACTIVO','ACTIVO'),NOW(),NOW(),NOW()-INTERVAL (i*11) DAY);
      SET v_u = LAST_INSERT_ID();
    END IF;
    INSERT INTO donadores (id_usuario,tipo_donante,puntos_acumulados,email,telefono,activo,created_at)
    VALUES (v_u,v_tipod,ELT(1+i%8,0,40,90,150,320,560,780,1300),CONCAT('donador',LPAD(i,2,'0'),'@demo.iskali.test'),
            CONCAT('22200',LPAD(20000+i,5,'0')), i NOT IN (20,27,37), NOW()-INTERVAL (i*11) DAY);
    SET v_don = LAST_INSERT_ID();
    IF v_tipod='persona' THEN
      INSERT INTO donadores_fisicos (id_donador,nombre,apellido,fecha_nacimiento) VALUES (v_don,v_nom,CONCAT(v_ape,' Demo'),CURDATE()-INTERVAL (22+i) YEAR);
    ELSEIF v_tipod='organizacion' THEN
      INSERT INTO donadores_morales (id_donador,razon_social,representante_legal,giro_comercial)
      VALUES (v_don,CONCAT(ELT(i-27,'Abarrotes El Sol','Ferreteria Central','Farmacia Vida','Papeleria Arcoiris','Panaderia Dona Mari','Textiles Malintzi','Lacteos del Valle','Muebles Roble','Agua Clara','Imprenta Color'),' (demo)'),CONCAT(v_nom,' ',v_ape),'Comercio');
    ELSE
      INSERT INTO donadores_grupos (id_donador,nombre_grupo,representante)
      VALUES (v_don,CONCAT(ELT(i-37,'Vecinos La Joya','Grupo Scout 12','Alumnos de Prepa','Coro San Jose','Club Ciclista','Mamas Unidas','Taller de Teatro','Equipo de Futbol'),' (demo)'),CONCAT(v_nom,' ',v_ape));
    END IF;
    SET i=i+1;
  END WHILE;

  -- Beneficiarios (40)
  SET i=1;
  WHILE i<=40 DO
    SET v_tipod = IF(i<=28,'fisica',IF(i<=34,'moral','grupo'));
    SELECT id_comunidad INTO v_com FROM comunidades ORDER BY id_comunidad LIMIT 1;
    IF i%2=0 THEN SELECT MAX(id_comunidad) INTO v_com FROM comunidades; END IF;
    INSERT INTO beneficiarios (tipo_persona,id_comunidad,direccion,telefono,estado,notas,id_usuario_registrador,created_at)
    VALUES (v_tipod,v_com,CONCAT('Calle Demo ',i),CONCAT('24600',LPAD(30000+i,5,'0')),IF(i%9=0,'en_espera',IF(i%13=0,'inactivo','activo')),'Dato de prueba',v_tes,NOW()-INTERVAL (i*6) DAY);
    SET v_ben = LAST_INSERT_ID();
    IF v_tipod='fisica' THEN
      INSERT INTO beneficiarios_fisicos (id_beneficiario,nombre,apellido,fecha_nacimiento)
      VALUES (v_ben,ELT(1+i%10,'Rosa','Pedro','Lucia','Ramon','Teresa','Ismael','Juana','Victor','Elvira','Tomas'),CONCAT(ELT(1+i%7,'Flores','Cruz','Mora','Reyes','Perez','Soto','Vega'),' Demo ',i),CURDATE()-INTERVAL (8+i*2) YEAR);
    ELSEIF v_tipod='moral' THEN
      INSERT INTO beneficiarios_morales (id_beneficiario,razon_social) VALUES (v_ben,CONCAT(ELT(i-28,'Casa Hogar Luz','Asilo San Rafael','Comedor La Esperanza','Albergue Nuevo Dia','Primaria Benito Juarez','Centro de Salud Norte'),' (demo)'));
    ELSE
      INSERT INTO beneficiarios_grupos (id_beneficiario,nombre_grupo,representante) VALUES (v_ben,CONCAT('Familias de la colonia ',i-34,' (demo)'),'Representante Demo');
    END IF;
    SET i=i+1;
  END WHILE;

  -- Campanas (6) en todos los estados
  INSERT INTO campanas (id_usuario_creador,nombre,descripcion,meta_cantidad,fecha_inicio,fecha_cierre,estado,imagen_url) VALUES
   (v_dir,'Demo: Despensas solidarias','Acopio de alimentos',800,CURDATE()-INTERVAL 90 DAY,CURDATE()+INTERVAL 45 DAY,'activa','img/diseno/web/campanas/acopio-alimentos.jpg'),
   (v_dir,'Demo: Cobijas de invierno','Cobijas y ropa abrigadora',300,CURDATE()-INTERVAL 30 DAY,CURDATE()+INTERVAL 60 DAY,'activa','img/diseno/web/campanas/cobijas.jpg'),
   (v_dir,'Demo: Botiquin comunitario','Medicamentos y curacion',150,CURDATE()-INTERVAL 120 DAY,CURDATE()+INTERVAL 10 DAY,'pausada','img/diseno/web/campanas/medicina.jpg'),
   (v_dir,'Demo: Regreso a clases','Utiles escolares',200,CURDATE()-INTERVAL 160 DAY,CURDATE()-INTERVAL 100 DAY,'cerrada','img/diseno/web/campanas/utiles.jpg'),
   (v_dir,'Demo: Ropero solidario','Ropa en buen estado',400,CURDATE()+INTERVAL 20 DAY,CURDATE()+INTERVAL 80 DAY,'borrador','img/diseno/web/campanas/re-vistete.jpg'),
   (v_dir,'Demo: Feria cancelada','Para probar el estado cancelada',50,CURDATE()-INTERVAL 40 DAY,CURDATE()-INTERVAL 5 DAY,'cancelada',NULL);

  -- Donaciones (150) repartidas en 12 meses; las verificadas entran al inventario
  SET i=1;
  WHILE i<=150 DO
    SET v_estado = IF(i%10 IN (1,2,3,4,5,6),'verificada',IF(i%10 IN (7,8),'recibida',IF(i%10=9,'pendiente','rechazada')));
    SELECT id_donador INTO v_don FROM donadores WHERE email=CONCAT('donador',LPAD(1+(i*7)%45,2,'0'),'@demo.iskali.test') OR id_usuario=(SELECT id_usuario FROM usuarios WHERE email=CONCAT('don',LPAD(1+(i*7)%45,2,'0'),'@demo.iskali.test')) LIMIT 1;
    IF i%23=0 THEN SET v_don=NULL; END IF;
    SELECT id_tipo_bien INTO v_tipo FROM tipos_bien WHERE activo=1 ORDER BY id_tipo_bien LIMIT 1 OFFSET 0;
    SET n=(SELECT COUNT(*) FROM tipos_bien WHERE activo=1), j=i%n;
    SELECT id_tipo_bien INTO v_tipo FROM tipos_bien WHERE activo=1 ORDER BY id_tipo_bien LIMIT j,1;
    SET n=(SELECT COUNT(*) FROM puntos_acopio), j=i%n;
    SELECT id_punto INTO v_punto FROM puntos_acopio ORDER BY id_punto LIMIT j,1;
    SELECT id_campana INTO v_camp FROM campanas WHERE nombre=ELT(1+i%4,'Demo: Despensas solidarias','Demo: Cobijas de invierno','Demo: Botiquin comunitario','Demo: Regreso a clases') LIMIT 1;
    IF i%8=0 THEN SET v_camp=NULL; END IF;
    SET v_fecha = NOW()-INTERVAL ((i*37)%360) DAY, v_cant = 5+(i*13)%60;
    INSERT INTO donaciones (id_donador,id_campana,id_usuario_registrador,fecha_recepcion,estado,id_punto,motivo_rechazo,created_at)
    VALUES (v_don,v_camp,v_tes,v_fecha,v_estado,v_punto,IF(v_estado='rechazada','Producto en mal estado',NULL),v_fecha);
    SET v_dona = LAST_INSERT_ID();
    INSERT INTO donaciones_especie (id_donacion,id_tipo_bien,descripcion,cantidad,caduca)
    VALUES (v_dona,v_tipo,CONCAT('Donacion de prueba ',i),v_cant,IF(i%5=0,CURDATE()+INTERVAL (i%90) DAY,NULL));
    IF v_estado='verificada' THEN
      INSERT IGNORE INTO inventario (id_tipo_bien) VALUES (v_tipo);
      SELECT id_inventario,cantidad_disponible INTO v_inv,v_antes FROM inventario WHERE id_tipo_bien=v_tipo;
      UPDATE inventario SET cantidad_total_recibida=cantidad_total_recibida+v_cant,id_usuario_actualizador=v_tes WHERE id_inventario=v_inv;
      INSERT INTO movimientos_inventario (id_inventario,id_usuario,tipo_movimiento,cantidad,cantidad_anterior,cantidad_posterior,tipo_referencia,id_referencia,motivo,fecha)
      VALUES (v_inv,v_tes,'entrada',v_cant,v_antes,v_antes+v_cant,'donacion',v_dona,'Donacion verificada (demo)',v_fecha);
      -- Entrega de la mitad en 2 de cada 3 donaciones verificadas
      IF i%3<>0 THEN
        SELECT id_beneficiario INTO v_ben FROM beneficiarios WHERE estado='activo' AND notas='Dato de prueba' ORDER BY (id_beneficiario*31+i)%101, id_beneficiario LIMIT 1;
        SET v_estado = ELT(1+i%5,'completada','completada','completada','programada','en_proceso');
        INSERT INTO entregas (id_donacion,id_beneficiario,id_usuario_responsable,cantidad_entregada,fecha_entrega,estado,observaciones)
        VALUES (v_dona,v_ben,v_coord,CEIL(v_cant/2),IF(v_estado='completada',v_fecha+INTERVAL 3 HOUR,NOW()+INTERVAL (i%20) DAY),v_estado,'Entrega de prueba');
        SET v_ent = LAST_INSERT_ID();
        IF v_estado='completada' THEN
          SET v_antes=v_antes+v_cant;
          UPDATE inventario SET cantidad_total_entregada=cantidad_total_entregada+CEIL(v_cant/2) WHERE id_inventario=v_inv;
          INSERT INTO movimientos_inventario (id_inventario,id_usuario,tipo_movimiento,cantidad,cantidad_anterior,cantidad_posterior,tipo_referencia,id_referencia,motivo,fecha)
          VALUES (v_inv,v_coord,'salida',CEIL(v_cant/2),v_antes,v_antes-CEIL(v_cant/2),'entrega',v_ent,'Entrega completada (demo)',v_fecha+INTERVAL 3 HOUR);
        END IF;
      END IF;
    END IF;
    SET i=i+1;
  END WHILE;

  -- Actividades (20), inscripciones, asistencias y puntos
  SET i=1;
  WHILE i<=20 DO
    SET v_estado = IF(i<=11,'completada',IF(i=12,'cancelada',IF(i=13,'en_curso','planeada')));
    SET v_fecha = TIMESTAMP(CURDATE()+INTERVAL ((i-13)*8) DAY,'10:00:00');
    INSERT INTO actividades (titulo,descripcion,fecha_inicio,fecha_fin,zona,estado,publicar_en_web,puntos,id_responsable,tipo,lugar,cupo,que_llevar)
    VALUES (CONCAT('Demo: ',ELT(1+i%8,'Acopio en el centro','Visita a adultos mayores','Armado de botiquines','Recoleccion de colillas','Feria solidaria','Limpieza de barranca','Posada comunitaria','Entrega de utiles'),' ',i),
            'Actividad de prueba',v_fecha,v_fecha+INTERVAL 3 HOUR,ELT(1+i%3,'san_martin','tlaxcala','ambas'),v_estado,i%2,5+(i%4)*5,v_coord,IF(i%2=0,'Social','Ambiental'),'Punto de reunion demo',24,'Agua y gorra');
    SET v_act = LAST_INSERT_ID();
    SET j=1;
    WHILE j<=12 DO
      SELECT v.id_voluntario INTO v_vol FROM voluntarios v JOIN usuarios u ON u.id_usuario=v.id_usuario
       WHERE u.email=CONCAT('vol',LPAD(1+(i+j*2)%28,2,'0'),'@demo.iskali.test');
      INSERT IGNORE INTO actividad_inscripciones (id_actividad,id_voluntario,estado) VALUES (v_act,v_vol,IF(j=12,'cancelado','inscrito'));
      IF v_estado='completada' AND j<=9 THEN
        INSERT IGNORE INTO asistencia_voluntarios (id_voluntario,id_actividad,fecha_hora,metodo,presente) VALUES (v_vol,v_act,v_fecha,IF(j%3=0,'qr','manual'),1);
        INSERT IGNORE INTO movimientos_puntos (id_voluntario,tipo,puntos_canjeables,puntos_campamento,id_actividad,motivo,id_usuario,fecha)
        VALUES (v_vol,'asistencia',5+(i%4)*5,5+(i%4)*5,v_act,'Asistencia (demo)',v_coord,v_fecha);
      ELSEIF v_estado='completada' AND j=10 THEN
        INSERT IGNORE INTO penalizaciones_asistencia (id_voluntario,id_actividad,tipo,puntos_descontados,motivo,id_usuario_registra,fecha)
        VALUES (v_vol,v_act,'retardo',2,'Llego tarde (demo)',v_coord,v_fecha);
      END IF;
      SET j=j+1;
    END WHILE;
    SET i=i+1;
  END WHILE;

  INSERT INTO bolsa_voluntario (id_voluntario,puntos_canjeables,puntos_campamento)
  SELECT m.id_voluntario, GREATEST(SUM(m.puntos_canjeables),0), GREATEST(SUM(m.puntos_campamento),0)
    FROM movimientos_puntos m JOIN voluntarios v ON v.id_voluntario=m.id_voluntario JOIN usuarios u ON u.id_usuario=v.id_usuario
   WHERE u.email LIKE '%@demo.iskali.test' GROUP BY m.id_voluntario
  ON DUPLICATE KEY UPDATE puntos_canjeables=VALUES(puntos_canjeables), puntos_campamento=VALUES(puntos_campamento);

  -- Premios con existencias y canjes (pendiente, entregado, cancelado)
  UPDATE cat_premios SET activo=1, stock=IF(stock=0,25,stock);
  UPDATE insignias SET activa=1 WHERE nombre IN ('Corazón generoso','Despensa llena','Ropero solidario','Mochila lista','Salud para todos');
  SET i=1;
  WHILE i<=8 DO
    SELECT v.id_voluntario INTO v_vol FROM voluntarios v JOIN usuarios u ON u.id_usuario=v.id_usuario WHERE u.email=CONCAT('vol',LPAD(i*3,2,'0'),'@demo.iskali.test');
    SELECT id_premio,costo_puntos INTO v_tipo,n FROM cat_premios WHERE costo_puntos<=12 ORDER BY (id_premio+i)%7,id_premio LIMIT 1;
    IF (SELECT COALESCE(MAX(puntos_canjeables),0) FROM bolsa_voluntario WHERE id_voluntario=v_vol) >= n THEN
      SET v_estado=ELT(1+i%3,'pendiente','entregado','cancelado');
      INSERT INTO canjes_premios (id_voluntario,id_premio,puntos_usados,estado,fecha_entrega,id_usuario_registra,observaciones)
      VALUES (v_vol,v_tipo,n,v_estado,IF(v_estado='entregado',NOW(),NULL),v_dir,'Canje de prueba');
      IF v_estado<>'cancelado' THEN
        INSERT INTO movimientos_puntos (id_voluntario,tipo,puntos_canjeables,puntos_campamento,id_canje,motivo,id_usuario)
        VALUES (v_vol,'canje',-n,0,LAST_INSERT_ID(),'Canje (demo)',v_dir);
        UPDATE bolsa_voluntario SET puntos_canjeables=puntos_canjeables-n WHERE id_voluntario=v_vol;
      END IF;
    END IF;
    SET i=i+1;
  END WHILE;

  -- Reconocimientos, insignias de donador y avisos
  INSERT INTO reconocimientos (id_donador,tipo,descripcion,folio,id_usuario_emisor,otorgado_por,nivel,total_aportaciones,periodo,receptor_nombre,fecha_emision)
  SELECT d.id_donador,'diploma','Diploma de prueba',CONCAT('DEMO-',LPAD(d.id_donador,5,'0')),v_dir,'Directiva Juventud Iskali',
         IF(d.puntos_acumulados>=1000,'Diamante',IF(d.puntos_acumulados>=500,'Oro',IF(d.puntos_acumulados>=100,'Plata','Bronce'))),
         (SELECT COUNT(*) FROM donaciones x WHERE x.id_donador=d.id_donador AND x.estado='verificada'),YEAR(CURDATE()),
         COALESCE((SELECT CONCAT(nombre,' ',apellido) FROM donadores_fisicos f WHERE f.id_donador=d.id_donador),
                  (SELECT razon_social FROM donadores_morales m WHERE m.id_donador=d.id_donador),
                  (SELECT nombre_grupo FROM donadores_grupos g WHERE g.id_donador=d.id_donador)),
         NOW()-INTERVAL (d.id_donador%60) DAY
    FROM donadores d WHERE d.email LIKE '%@demo.iskali.test' AND d.puntos_acumulados>=100 LIMIT 18;

  INSERT IGNORE INTO donador_insignias (id_donador,id_insignia,id_usuario_asignador)
  SELECT d.id_donador,(SELECT MIN(id_insignia) FROM insignias),v_dir FROM donadores d WHERE d.email LIKE '%@demo.iskali.test' AND d.puntos_acumulados>0;

  SET i=1;
  WHILE i<=30 DO
    INSERT INTO notificaciones (id_usuario,destinatario_email,tipo,canal,asunto,mensaje,leida,nivel,fecha_envio)
    VALUES (IF(i%3=0,v_dir,v_admin),IF(i%3=0,(SELECT email FROM usuarios WHERE id_usuario=v_dir),'superadmin1@iskali.test'),'sistema','web',
            CONCAT(ELT(1+i%5,'Nueva donacion por revisar','Cuenta bloqueada','Stock bajo','Voluntario nuevo','Foto por revisar'),' (demo ',i,')'),
            'Aviso de prueba',i%4=0,ELT(1+i%3,'alta','media','baja'),NOW()-INTERVAL i HOUR);
    SET i=i+1;
  END WHILE;

  -- Noticias del sitio web (una apagada y una con categoria ambiental)
  INSERT INTO cms_publicaciones (titulo,descripcion,imagen,alt,categoria,fecha_jornada,sin_menores_confirmado,destacado,activo,id_usuario)
  SELECT CONCAT('Demo: ',t),CONCAT('Noticia de prueba sobre ',LOWER(t),'.'),CONCAT('img/diseno/web/noticias/',f,'.jpg'),t,c,CURDATE()-INTERVAL d DAY,1,d=7,d<>60,v_dir
  FROM (SELECT 'Despensas' t,'despensas' f,'social' c,7 d UNION ALL SELECT 'Hospitales','hospitales','social',14
        UNION ALL SELECT 'Huertos','huertos','ambiental',21 UNION ALL SELECT 'Juguetes','juguetes','social',28
        UNION ALL SELECT 'Libros','libros','social',35 UNION ALL SELECT 'Reforestacion','reforestacion','ambiental',42
        UNION ALL SELECT 'Ropa','ropa','social',49 UNION ALL SELECT 'Tapitas','tapitas','ambiental',60) x;

  COMMIT;
  SELECT 'Listo: datos de prueba cargados.' AS aviso;
END$$
DELIMITER ;
CALL cargar_demo();
DROP PROCEDURE cargar_demo;

-- Catalogo de EJEMPLO para la base nueva. Haga una copia de la base antes de ejecutarlo.
-- Lo nuevo entra APAGADO (activo/activa = 0) para que lo revise. Las imagenes van en public/img/diseno/.
SET NAMES utf8mb4;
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

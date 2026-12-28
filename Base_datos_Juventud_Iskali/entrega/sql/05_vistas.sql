-- =====================================================================
-- JUVENTUD ISKALI - 05. Vistas
-- Calculan lo derivado (nivel, edad, disponible, avance) sin guardarlo.
-- =====================================================================
SET NAMES utf8mb4;

-- Usuarios SIN contrasena ni datos de bloqueo
CREATE VIEW v_usuarios AS
SELECT u.id_usuario, u.nombre, u.apellido, u.email, r.slug AS rol, r.nombre AS rol_nombre,
       u.estatus, u.sede, u.ultimo_acceso, u.created_at
FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol;

CREATE VIEW v_permisos_por_rol AS
SELECT r.slug AS rol, p.modulo, p.slug AS permiso, p.descripcion
FROM rol_permiso rp
JOIN roles r ON r.id_rol = rp.id_rol
JOIN permisos p ON p.id_permiso = rp.id_permiso;

CREATE VIEW v_donadores AS
SELECT d.id_donador, d.id_usuario, d.tipo_donante,
       COALESCE(CONCAT(f.nombre, ' ', f.apellido), m.razon_social, g.nombre_grupo, 'Anónimo') AS donador,
       d.email, d.telefono, d.puntos_acumulados,
       (SELECT n.nombre FROM niveles_gamificacion n
         WHERE n.puntos_minimos <= d.puntos_acumulados
         ORDER BY n.puntos_minimos DESC LIMIT 1) AS nivel,
       d.activo
FROM donadores d
LEFT JOIN donadores_fisicos f ON f.id_donador = d.id_donador
LEFT JOIN donadores_morales m ON m.id_donador = d.id_donador
LEFT JOIN donadores_grupos g ON g.id_donador = d.id_donador;

CREATE VIEW v_donaciones AS
SELECT d.id_donacion, d.fecha_recepcion, d.estado,
       IF(d.id_donador IS NULL, 'Anónimo', vd.donador) AS donador, d.id_donador,
       tb.nombre AS producto, cb.nombre AS categoria, e.cantidad, tb.unidad_medida, e.caduca,
       e.cantidad - COALESCE(x.entregado, 0) AS disponible,
       c.nombre AS campana, p.nombre AS punto_acopio, p.sede, d.motivo_rechazo
FROM donaciones d
JOIN donaciones_especie e ON e.id_donacion = d.id_donacion
JOIN tipos_bien tb ON tb.id_tipo_bien = e.id_tipo_bien
LEFT JOIN puntos_acopio p ON p.id_punto = d.id_punto
LEFT JOIN categorias_bien cb ON cb.id_categoria = tb.id_categoria
LEFT JOIN campanas c ON c.id_campana = d.id_campana
LEFT JOIN v_donadores vd ON vd.id_donador = d.id_donador
LEFT JOIN (SELECT id_donacion, SUM(cantidad_entregada) AS entregado FROM entregas
            WHERE estado <> 'cancelada' GROUP BY id_donacion) x ON x.id_donacion = d.id_donacion;

CREATE VIEW v_beneficiarios AS
SELECT b.id_beneficiario, b.tipo_persona,
       COALESCE(CONCAT(f.nombre, ' ', f.apellido), m.razon_social, g.nombre_grupo) AS beneficiario,
       f.curp, m.rfc, g.representante, f.fecha_nacimiento,
       TIMESTAMPDIFF(YEAR, f.fecha_nacimiento, CURDATE()) AS edad,
       c.nombre AS comunidad, c.municipio, c.estado AS entidad, b.direccion, b.telefono, b.estado
FROM beneficiarios b
LEFT JOIN beneficiarios_fisicos f ON f.id_beneficiario = b.id_beneficiario
LEFT JOIN beneficiarios_morales m ON m.id_beneficiario = b.id_beneficiario
LEFT JOIN beneficiarios_grupos g ON g.id_beneficiario = b.id_beneficiario
LEFT JOIN comunidades c ON c.id_comunidad = b.id_comunidad;

-- Para quien NO puede ver datos personales: solo conteos
CREATE VIEW v_beneficiarios_por_comunidad AS
SELECT COALESCE(c.nombre, 'Sin comunidad') AS comunidad, c.municipio, b.estado, COUNT(*) AS total
FROM beneficiarios b LEFT JOIN comunidades c ON c.id_comunidad = b.id_comunidad
GROUP BY c.id_comunidad, c.nombre, c.municipio, b.estado;

-- Entregas sin CURP, direccion ni telefono del beneficiario
CREATE VIEW v_entregas AS
SELECT en.id_entrega, en.fecha_entrega, en.estado, en.id_donacion, tb.nombre AS producto,
       en.cantidad_entregada, tb.unidad_medida,
       COALESCE(CONCAT(f.nombre, ' ', f.apellido), m.razon_social, g.nombre_grupo) AS beneficiario,
       c.nombre AS comunidad, CONCAT(u.nombre, ' ', u.apellido) AS responsable, en.observaciones
FROM entregas en
JOIN donaciones_especie e ON e.id_donacion = en.id_donacion
JOIN tipos_bien tb ON tb.id_tipo_bien = e.id_tipo_bien
JOIN beneficiarios b ON b.id_beneficiario = en.id_beneficiario
LEFT JOIN beneficiarios_fisicos f ON f.id_beneficiario = b.id_beneficiario
LEFT JOIN beneficiarios_morales m ON m.id_beneficiario = b.id_beneficiario
LEFT JOIN beneficiarios_grupos g ON g.id_beneficiario = b.id_beneficiario
LEFT JOIN comunidades c ON c.id_comunidad = b.id_comunidad
LEFT JOIN usuarios u ON u.id_usuario = en.id_usuario_responsable;

CREATE VIEW v_inventario AS
SELECT i.id_inventario, tb.nombre AS producto, cb.nombre AS categoria, tb.unidad_medida,
       i.cantidad_total_recibida, i.cantidad_total_entregada, i.cantidad_disponible, i.ultima_actualizacion
FROM inventario i
JOIN tipos_bien tb ON tb.id_tipo_bien = i.id_tipo_bien
LEFT JOIN categorias_bien cb ON cb.id_categoria = tb.id_categoria;

CREATE VIEW v_campanas_avance AS
SELECT c.id_campana, c.nombre, c.estado, c.fecha_inicio, c.fecha_cierre, c.meta_cantidad,
       COALESCE(a.acopiado, 0) AS acopiado,
       CASE WHEN c.meta_cantidad > 0 THEN LEAST(100, ROUND(COALESCE(a.acopiado, 0) * 100 / c.meta_cantidad, 2)) END AS porcentaje,
       (SELECT COUNT(*) FROM donaciones d WHERE d.id_campana = c.id_campana AND d.estado = 'verificada') AS donaciones_verificadas
FROM campanas c
LEFT JOIN (SELECT id_campana, SUM(cantidad_acopiada) AS acopiado FROM avances_campana GROUP BY id_campana) a
       ON a.id_campana = c.id_campana;

CREATE VIEW v_voluntarios AS
SELECT v.id_voluntario, v.id_usuario, u.nombre, u.apellido, u.email, u.estatus, v.telefono_contacto,
       v.fecha_nacimiento, TIMESTAMPDIFF(YEAR, v.fecha_nacimiento, CURDATE()) AS edad,
       v.zona_asignada, v.disponibilidad, v.activo,
       CASE WHEN TIMESTAMPDIFF(YEAR, v.fecha_nacimiento, CURDATE()) >= 18 OR v.fecha_nacimiento IS NULL THEN 'no_requiere'
            ELSE COALESCE((SELECT p.estado FROM permisos_tutor p WHERE p.id_voluntario = v.id_voluntario
                           ORDER BY p.id_permiso_tutor DESC LIMIT 1), 'sin_subir') END AS permiso_tutor,
       COALESCE(b.puntos_canjeables, 0) AS puntos_canjeables, COALESCE(b.puntos_campamento, 0) AS puntos_campamento,
       COALESCE(b.faltas_injustificadas, 0) AS faltas_injustificadas
FROM voluntarios v
JOIN usuarios u ON u.id_usuario = v.id_usuario
LEFT JOIN bolsa_voluntario b ON b.id_voluntario = v.id_voluntario;

-- Ranking publico entre voluntarios: nombre e inicial, nada mas
CREATE VIEW v_ranking_voluntarios AS
SELECT RANK() OVER (ORDER BY b.puntos_campamento DESC) AS lugar,
       CONCAT(u.nombre, ' ', LEFT(u.apellido, 1), '.') AS voluntario, v.zona_asignada, b.puntos_campamento AS puntos
FROM voluntarios v
JOIN usuarios u ON u.id_usuario = v.id_usuario
JOIN bolsa_voluntario b ON b.id_voluntario = v.id_voluntario
WHERE v.activo = 1 AND u.estatus = 'ACTIVO';

CREATE VIEW v_anuncios_pendientes AS
SELECT a.id_anuncio, a.mensaje, a.cierra, v.id_voluntario, CONCAT(u.nombre, ' ', u.apellido) AS voluntario
FROM anuncios a
JOIN voluntarios v ON v.activo = 1 AND (a.sede = 'ambas' OR v.zona_asignada IN (a.sede, 'ambas'))
JOIN usuarios u ON u.id_usuario = v.id_usuario AND u.estatus = 'ACTIVO'
LEFT JOIN anuncio_respuestas r ON r.id_anuncio = a.id_anuncio AND r.id_voluntario = v.id_voluntario
WHERE a.tipo = 'pregunta' AND r.id_anuncio IS NULL;

CREATE VIEW v_reporte_mensual AS
SELECT DATE_FORMAT(d.fecha_recepcion, '%Y-%m') AS mes, COALESCE(cb.nombre, 'Sin categoría') AS categoria,
       tb.nombre AS producto, tb.unidad_medida, COUNT(*) AS donaciones, SUM(e.cantidad) AS cantidad
FROM donaciones d
JOIN donaciones_especie e ON e.id_donacion = d.id_donacion
JOIN tipos_bien tb ON tb.id_tipo_bien = e.id_tipo_bien
LEFT JOIN categorias_bien cb ON cb.id_categoria = tb.id_categoria
WHERE d.estado = 'verificada'
GROUP BY mes, cb.nombre, tb.id_tipo_bien, tb.nombre, tb.unidad_medida;

CREATE VIEW v_bitacora AS
SELECT b.id_bitacora, b.fecha, b.tabla, b.accion, b.id_registro,
       COALESCE(CONCAT(u.nombre, ' ', u.apellido), 'Sin identificar') AS usuario, b.usuario_bd,
       b.valores_anteriores, b.valores_nuevos
FROM bitacora b LEFT JOIN usuarios u ON u.id_usuario = b.id_usuario;

-- Sitio web publico
CREATE VIEW v_web_puntos_acopio AS
SELECT id_punto, sede, tipo, colaborador, nombre, direccion, referencia, telefono, horario, insumos_prioritarios, maps_url, orden
FROM puntos_acopio WHERE activo = 1;

CREATE VIEW v_web_banners AS
SELECT id_banner, titulo, texto, imagen, alt, boton_texto, boton_url, orden
FROM cms_banners WHERE activo = 1
  AND (visible_desde IS NULL OR visible_desde <= CURDATE())
  AND (visible_hasta IS NULL OR visible_hasta >= CURDATE());

-- Revision de saldos guardados (deben devolver CERO filas)
CREATE VIEW v_control_bolsas AS
SELECT b.id_voluntario, b.puntos_canjeables, COALESCE(SUM(m.puntos_canjeables), 0) AS segun_movimientos_canjeables,
       b.puntos_campamento, COALESCE(SUM(m.puntos_campamento), 0) AS segun_movimientos_campamento
FROM bolsa_voluntario b LEFT JOIN movimientos_puntos m ON m.id_voluntario = b.id_voluntario
GROUP BY b.id_bolsa, b.id_voluntario, b.puntos_canjeables, b.puntos_campamento
HAVING puntos_canjeables <> segun_movimientos_canjeables OR puntos_campamento <> segun_movimientos_campamento;

CREATE VIEW v_control_inventario AS
SELECT i.id_inventario, tb.nombre AS producto, i.cantidad_disponible, m.cantidad_posterior AS segun_ultimo_movimiento
FROM inventario i
JOIN tipos_bien tb ON tb.id_tipo_bien = i.id_tipo_bien
JOIN movimientos_inventario m ON m.id_movimiento =
     (SELECT MAX(x.id_movimiento) FROM movimientos_inventario x WHERE x.id_inventario = i.id_inventario)
WHERE i.cantidad_disponible <> m.cantidad_posterior;

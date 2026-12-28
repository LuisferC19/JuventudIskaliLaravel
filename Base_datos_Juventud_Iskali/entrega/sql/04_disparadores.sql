-- =====================================================================
-- JUVENTUD ISKALI - 04. Disparadores (reglas del negocio y bitacora)
-- La aplicacion debe ejecutar al inicio de cada peticion:
--     SET @iskali_usuario_id = <id del usuario con sesion>;
-- =====================================================================
SET NAMES utf8mb4;
DELIMITER $$

CREATE TRIGGER trg_entregas_regla_bi BEFORE INSERT ON entregas FOR EACH ROW
BEGIN
  DECLARE v_estado VARCHAR(20) DEFAULT NULL;
  DECLARE v_total, v_usado DECIMAL(12,2) DEFAULT 0;
  IF NEW.estado <> 'cancelada' THEN
    IF (SELECT estado FROM beneficiarios WHERE id_beneficiario = NEW.id_beneficiario) <> 'activo' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El beneficiario no esta activo.';
    END IF;
    SELECT d.estado, e.cantidad INTO v_estado, v_total
      FROM donaciones d JOIN donaciones_especie e ON e.id_donacion = d.id_donacion
     WHERE d.id_donacion = NEW.id_donacion FOR UPDATE;
    IF v_estado IS NULL OR v_estado <> 'verificada' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se puede entregar una donacion verificada.';
    END IF;
    SELECT COALESCE(SUM(cantidad_entregada),0) INTO v_usado FROM entregas
     WHERE id_donacion = NEW.id_donacion AND estado <> 'cancelada' AND id_entrega <> COALESCE(NEW.id_entrega,0);
    IF v_usado + NEW.cantidad_entregada > v_total THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad supera lo disponible de esta donacion.';
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_entregas_regla_bu BEFORE UPDATE ON entregas FOR EACH ROW
BEGIN
  DECLARE v_estado VARCHAR(20) DEFAULT NULL;
  DECLARE v_total, v_usado DECIMAL(12,2) DEFAULT 0;
  IF NEW.estado <> 'cancelada' AND (OLD.estado = 'cancelada' OR NEW.cantidad_entregada <> OLD.cantidad_entregada
      OR NEW.id_donacion <> OLD.id_donacion) THEN
    SELECT d.estado, e.cantidad INTO v_estado, v_total
      FROM donaciones d JOIN donaciones_especie e ON e.id_donacion = d.id_donacion
     WHERE d.id_donacion = NEW.id_donacion FOR UPDATE;
    IF v_estado IS NULL OR v_estado <> 'verificada' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Solo se puede entregar una donacion verificada.';
    END IF;
    SELECT COALESCE(SUM(cantidad_entregada),0) INTO v_usado FROM entregas
     WHERE id_donacion = NEW.id_donacion AND estado <> 'cancelada' AND id_entrega <> COALESCE(NEW.id_entrega,0);
    IF v_usado + NEW.cantidad_entregada > v_total THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad supera lo disponible de esta donacion.';
    END IF;
  END IF;
  IF NEW.id_beneficiario <> OLD.id_beneficiario THEN
    IF (SELECT estado FROM beneficiarios WHERE id_beneficiario = NEW.id_beneficiario) <> 'activo' THEN
      SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El beneficiario no esta activo.';
    END IF;
  END IF;
END$$

CREATE TRIGGER trg_donaciones_regla_bu BEFORE UPDATE ON donaciones FOR EACH ROW
BEGIN
  IF OLD.estado = 'verificada' AND NEW.estado <> 'verificada'
     AND EXISTS (SELECT 1 FROM entregas WHERE id_donacion = OLD.id_donacion AND estado <> 'cancelada') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La donacion ya tiene entregas: no puede cambiar de estado.';
  END IF;
END$$

CREATE TRIGGER trg_especie_regla_bu BEFORE UPDATE ON donaciones_especie FOR EACH ROW
BEGIN
  IF NEW.cantidad < (SELECT COALESCE(SUM(cantidad_entregada),0) FROM entregas
                      WHERE id_donacion = OLD.id_donacion AND estado <> 'cancelada') THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La cantidad no puede ser menor a lo que ya se entrego.';
  END IF;
END$$

CREATE TRIGGER trg_beneficiarios_fisicos_tipo_bi BEFORE INSERT ON beneficiarios_fisicos FOR EACH ROW
BEGIN
  IF (SELECT tipo_persona FROM beneficiarios WHERE id_beneficiario = NEW.id_beneficiario) <> 'fisica' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_beneficiarios_morales_tipo_bi BEFORE INSERT ON beneficiarios_morales FOR EACH ROW
BEGIN
  IF (SELECT tipo_persona FROM beneficiarios WHERE id_beneficiario = NEW.id_beneficiario) <> 'moral' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_beneficiarios_grupos_tipo_bi BEFORE INSERT ON beneficiarios_grupos FOR EACH ROW
BEGIN
  IF (SELECT tipo_persona FROM beneficiarios WHERE id_beneficiario = NEW.id_beneficiario) <> 'grupo' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_donadores_fisicos_tipo_bi BEFORE INSERT ON donadores_fisicos FOR EACH ROW
BEGIN
  IF (SELECT tipo_donante FROM donadores WHERE id_donador = NEW.id_donador) <> 'persona' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_donadores_morales_tipo_bi BEFORE INSERT ON donadores_morales FOR EACH ROW
BEGIN
  IF (SELECT tipo_donante FROM donadores WHERE id_donador = NEW.id_donador) <> 'organizacion' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_donadores_grupos_tipo_bi BEFORE INSERT ON donadores_grupos FOR EACH ROW
BEGIN
  IF (SELECT tipo_donante FROM donadores WHERE id_donador = NEW.id_donador) <> 'grupo' THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El tipo del registro principal no coincide con este detalle.';
  END IF;
END$$

CREATE TRIGGER trg_donadores_email_bi BEFORE INSERT ON donadores FOR EACH ROW
BEGIN
  IF NEW.id_usuario IS NOT NULL THEN
    SET NEW.email = (SELECT email FROM usuarios WHERE id_usuario = NEW.id_usuario);
  END IF;
END$$

CREATE TRIGGER trg_donadores_email_bu BEFORE UPDATE ON donadores FOR EACH ROW
BEGIN
  IF NEW.id_usuario IS NOT NULL THEN
    SET NEW.email = (SELECT email FROM usuarios WHERE id_usuario = NEW.id_usuario);
  END IF;
END$$

CREATE TRIGGER trg_usuarios_sync_au AFTER UPDATE ON usuarios FOR EACH ROW
BEGIN
  IF NOT (NEW.email <=> OLD.email) THEN
    UPDATE donadores SET email = NEW.email WHERE id_usuario = NEW.id_usuario;
  END IF;
END$$

CREATE TRIGGER trg_donadores_fisicos_nombre_au AFTER UPDATE ON donadores_fisicos FOR EACH ROW
BEGIN
  UPDATE usuarios u JOIN donadores d ON d.id_usuario = u.id_usuario
     SET u.nombre = NEW.nombre, u.apellido = NEW.apellido
   WHERE d.id_donador = NEW.id_donador;
END$$

CREATE TRIGGER trg_donadores_morales_nombre_au AFTER UPDATE ON donadores_morales FOR EACH ROW
BEGIN
  UPDATE usuarios u JOIN donadores d ON d.id_usuario = u.id_usuario
     SET u.nombre = LEFT(NEW.razon_social,100), u.apellido = ''
   WHERE d.id_donador = NEW.id_donador;
END$$

CREATE TRIGGER trg_donadores_grupos_nombre_au AFTER UPDATE ON donadores_grupos FOR EACH ROW
BEGIN
  UPDATE usuarios u JOIN donadores d ON d.id_usuario = u.id_usuario
     SET u.nombre = LEFT(NEW.nombre_grupo,100), u.apellido = ''
   WHERE d.id_donador = NEW.id_donador;
END$$

CREATE TRIGGER trg_voluntarios_edad_bi BEFORE INSERT ON voluntarios FOR EACH ROW
BEGIN
  IF NEW.fecha_nacimiento IS NOT NULL AND TIMESTAMPDIFF(YEAR, NEW.fecha_nacimiento, CURDATE()) < 15 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un voluntario debe tener al menos 15 anios.';
  END IF;
END$$

CREATE TRIGGER trg_respuestas_cierre_bi BEFORE INSERT ON anuncio_respuestas FOR EACH ROW
BEGIN
  IF (SELECT cierra FROM anuncios WHERE id_anuncio = NEW.id_anuncio) < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El anuncio ya cerro: no se puede contestar.';
  END IF;
END$$

CREATE TRIGGER trg_voluntarios_edad_bu BEFORE UPDATE ON voluntarios FOR EACH ROW
BEGIN
  IF NOT (NEW.fecha_nacimiento <=> OLD.fecha_nacimiento) AND NEW.fecha_nacimiento IS NOT NULL AND TIMESTAMPDIFF(YEAR, NEW.fecha_nacimiento, CURDATE()) < 15 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un voluntario debe tener al menos 15 anios.';
  END IF;
END$$

CREATE TRIGGER trg_respuestas_cierre_bu BEFORE UPDATE ON anuncio_respuestas FOR EACH ROW
BEGIN
  IF (SELECT cierra FROM anuncios WHERE id_anuncio = NEW.id_anuncio) < CURDATE() THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El anuncio ya cerro: no se puede contestar.';
  END IF;
END$$

CREATE TRIGGER trg_usuarios_superadmin_bu BEFORE UPDATE ON usuarios FOR EACH ROW
BEGIN
  IF (SELECT slug FROM roles WHERE id_rol = OLD.id_rol) = 'superadmin' AND OLD.estatus = 'ACTIVO' AND (NEW.estatus <> 'ACTIVO' OR NEW.id_rol <> OLD.id_rol)
     AND (SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
        WHERE r.slug = 'superadmin' AND u.estatus = 'ACTIVO' AND u.id_usuario <> OLD.id_usuario) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debe quedar al menos un SuperAdmin activo.';
  END IF;
END$$

CREATE TRIGGER trg_usuarios_superadmin_bd BEFORE DELETE ON usuarios FOR EACH ROW
BEGIN
  IF (SELECT slug FROM roles WHERE id_rol = OLD.id_rol) = 'superadmin' AND OLD.estatus = 'ACTIVO'
     AND (SELECT COUNT(*) FROM usuarios u JOIN roles r ON r.id_rol = u.id_rol
        WHERE r.slug = 'superadmin' AND u.estatus = 'ACTIVO' AND u.id_usuario <> OLD.id_usuario) = 0 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Debe quedar al menos un SuperAdmin activo.';
  END IF;
END$$

CREATE TRIGGER trg_bitacora_bu BEFORE UPDATE ON bitacora FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora no se puede modificar ni borrar.';
END$$

CREATE TRIGGER trg_bitacora_bd BEFORE DELETE ON bitacora FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora no se puede modificar ni borrar.';
END$$

CREATE TRIGGER bit_usuarios_ai AFTER INSERT ON usuarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('usuarios', 'CREAR', NEW.id_usuario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_usuario', NEW.id_usuario, 'id_rol', NEW.id_rol, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'email', NEW.email, 'estatus', NEW.estatus, 'sede', NEW.sede, 'foto_url', NEW.foto_url, 'email_verificado_en', NEW.email_verificado_en, 'acepto_privacidad_en', NEW.acepto_privacidad_en));
END$$

CREATE TRIGGER bit_usuarios_au AFTER UPDATE ON usuarios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_usuario <=> BINARY NEW.id_usuario) OR NOT (BINARY OLD.id_rol <=> BINARY NEW.id_rol) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.apellido <=> BINARY NEW.apellido) OR NOT (BINARY OLD.email <=> BINARY NEW.email) OR NOT (BINARY OLD.estatus <=> BINARY NEW.estatus) OR NOT (BINARY OLD.sede <=> BINARY NEW.sede) OR NOT (BINARY OLD.foto_url <=> BINARY NEW.foto_url) OR NOT (BINARY OLD.email_verificado_en <=> BINARY NEW.email_verificado_en) OR NOT (BINARY OLD.acepto_privacidad_en <=> BINARY NEW.acepto_privacidad_en) OR NOT (BINARY OLD.contrasena_hash <=> BINARY NEW.contrasena_hash) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('usuarios', 'CAMBIAR', NEW.id_usuario, @iskali_usuario_id, USER(), JSON_OBJECT('id_usuario', OLD.id_usuario, 'id_rol', OLD.id_rol, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'email', OLD.email, 'estatus', OLD.estatus, 'sede', OLD.sede, 'foto_url', OLD.foto_url, 'email_verificado_en', OLD.email_verificado_en, 'acepto_privacidad_en', OLD.acepto_privacidad_en), JSON_OBJECT('id_usuario', NEW.id_usuario, 'id_rol', NEW.id_rol, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'email', NEW.email, 'estatus', NEW.estatus, 'sede', NEW.sede, 'foto_url', NEW.foto_url, 'email_verificado_en', NEW.email_verificado_en, 'acepto_privacidad_en', NEW.acepto_privacidad_en, 'cambio_contrasena', IF(OLD.contrasena_hash <=> NEW.contrasena_hash, 'no', 'si')));
  END IF;
END$$

CREATE TRIGGER bit_usuarios_ad AFTER DELETE ON usuarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('usuarios', 'BORRAR', OLD.id_usuario, @iskali_usuario_id, USER(), JSON_OBJECT('id_usuario', OLD.id_usuario, 'id_rol', OLD.id_rol, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'email', OLD.email, 'estatus', OLD.estatus, 'sede', OLD.sede, 'foto_url', OLD.foto_url, 'email_verificado_en', OLD.email_verificado_en, 'acepto_privacidad_en', OLD.acepto_privacidad_en), NULL);
END$$

CREATE TRIGGER bit_roles_ai AFTER INSERT ON roles FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('roles', 'CREAR', NEW.id_rol, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_rol', NEW.id_rol, 'nombre', NEW.nombre, 'slug', NEW.slug, 'descripcion', NEW.descripcion, 'nivel_jerarquico', NEW.nivel_jerarquico, 'plataforma_acceso', NEW.plataforma_acceso, 'activo', NEW.activo));
END$$

CREATE TRIGGER bit_roles_au AFTER UPDATE ON roles FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_rol <=> BINARY NEW.id_rol) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.slug <=> BINARY NEW.slug) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.nivel_jerarquico <=> BINARY NEW.nivel_jerarquico) OR NOT (BINARY OLD.plataforma_acceso <=> BINARY NEW.plataforma_acceso) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('roles', 'CAMBIAR', NEW.id_rol, @iskali_usuario_id, USER(), JSON_OBJECT('id_rol', OLD.id_rol, 'nombre', OLD.nombre, 'slug', OLD.slug, 'descripcion', OLD.descripcion, 'nivel_jerarquico', OLD.nivel_jerarquico, 'plataforma_acceso', OLD.plataforma_acceso, 'activo', OLD.activo), JSON_OBJECT('id_rol', NEW.id_rol, 'nombre', NEW.nombre, 'slug', NEW.slug, 'descripcion', NEW.descripcion, 'nivel_jerarquico', NEW.nivel_jerarquico, 'plataforma_acceso', NEW.plataforma_acceso, 'activo', NEW.activo));
  END IF;
END$$

CREATE TRIGGER bit_roles_ad AFTER DELETE ON roles FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('roles', 'BORRAR', OLD.id_rol, @iskali_usuario_id, USER(), JSON_OBJECT('id_rol', OLD.id_rol, 'nombre', OLD.nombre, 'slug', OLD.slug, 'descripcion', OLD.descripcion, 'nivel_jerarquico', OLD.nivel_jerarquico, 'plataforma_acceso', OLD.plataforma_acceso, 'activo', OLD.activo), NULL);
END$$

CREATE TRIGGER bit_rol_permiso_ai AFTER INSERT ON rol_permiso FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('rol_permiso', 'CREAR', CONCAT_WS('-', NEW.id_rol, NEW.id_permiso), @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_rol', NEW.id_rol, 'id_permiso', NEW.id_permiso));
END$$

CREATE TRIGGER bit_rol_permiso_au AFTER UPDATE ON rol_permiso FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_rol <=> BINARY NEW.id_rol) OR NOT (BINARY OLD.id_permiso <=> BINARY NEW.id_permiso) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('rol_permiso', 'CAMBIAR', CONCAT_WS('-', NEW.id_rol, NEW.id_permiso), @iskali_usuario_id, USER(), JSON_OBJECT('id_rol', OLD.id_rol, 'id_permiso', OLD.id_permiso), JSON_OBJECT('id_rol', NEW.id_rol, 'id_permiso', NEW.id_permiso));
  END IF;
END$$

CREATE TRIGGER bit_rol_permiso_ad AFTER DELETE ON rol_permiso FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('rol_permiso', 'BORRAR', CONCAT_WS('-', OLD.id_rol, OLD.id_permiso), @iskali_usuario_id, USER(), JSON_OBJECT('id_rol', OLD.id_rol, 'id_permiso', OLD.id_permiso), NULL);
END$$

CREATE TRIGGER bit_voluntarios_ai AFTER INSERT ON voluntarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('voluntarios', 'CREAR', NEW.id_voluntario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_voluntario', NEW.id_voluntario, 'id_usuario', NEW.id_usuario, 'telefono_contacto', NEW.telefono_contacto, 'fecha_nacimiento', NEW.fecha_nacimiento, 'zona_asignada', NEW.zona_asignada, 'disponibilidad', NEW.disponibilidad, 'activo', NEW.activo, 'fecha_ingreso', NEW.fecha_ingreso, 'notas', NEW.notas, 'tutor_nombre', NEW.tutor_nombre, 'tutor_telefono', NEW.tutor_telefono));
END$$

CREATE TRIGGER bit_voluntarios_au AFTER UPDATE ON voluntarios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_voluntario <=> BINARY NEW.id_voluntario) OR NOT (BINARY OLD.id_usuario <=> BINARY NEW.id_usuario) OR NOT (BINARY OLD.telefono_contacto <=> BINARY NEW.telefono_contacto) OR NOT (BINARY OLD.fecha_nacimiento <=> BINARY NEW.fecha_nacimiento) OR NOT (BINARY OLD.zona_asignada <=> BINARY NEW.zona_asignada) OR NOT (BINARY OLD.disponibilidad <=> BINARY NEW.disponibilidad) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) OR NOT (BINARY OLD.fecha_ingreso <=> BINARY NEW.fecha_ingreso) OR NOT (BINARY OLD.notas <=> BINARY NEW.notas) OR NOT (BINARY OLD.tutor_nombre <=> BINARY NEW.tutor_nombre) OR NOT (BINARY OLD.tutor_telefono <=> BINARY NEW.tutor_telefono) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('voluntarios', 'CAMBIAR', NEW.id_voluntario, @iskali_usuario_id, USER(), JSON_OBJECT('id_voluntario', OLD.id_voluntario, 'id_usuario', OLD.id_usuario, 'telefono_contacto', OLD.telefono_contacto, 'fecha_nacimiento', OLD.fecha_nacimiento, 'zona_asignada', OLD.zona_asignada, 'disponibilidad', OLD.disponibilidad, 'activo', OLD.activo, 'fecha_ingreso', OLD.fecha_ingreso, 'notas', OLD.notas, 'tutor_nombre', OLD.tutor_nombre, 'tutor_telefono', OLD.tutor_telefono), JSON_OBJECT('id_voluntario', NEW.id_voluntario, 'id_usuario', NEW.id_usuario, 'telefono_contacto', NEW.telefono_contacto, 'fecha_nacimiento', NEW.fecha_nacimiento, 'zona_asignada', NEW.zona_asignada, 'disponibilidad', NEW.disponibilidad, 'activo', NEW.activo, 'fecha_ingreso', NEW.fecha_ingreso, 'notas', NEW.notas, 'tutor_nombre', NEW.tutor_nombre, 'tutor_telefono', NEW.tutor_telefono));
  END IF;
END$$

CREATE TRIGGER bit_voluntarios_ad AFTER DELETE ON voluntarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('voluntarios', 'BORRAR', OLD.id_voluntario, @iskali_usuario_id, USER(), JSON_OBJECT('id_voluntario', OLD.id_voluntario, 'id_usuario', OLD.id_usuario, 'telefono_contacto', OLD.telefono_contacto, 'fecha_nacimiento', OLD.fecha_nacimiento, 'zona_asignada', OLD.zona_asignada, 'disponibilidad', OLD.disponibilidad, 'activo', OLD.activo, 'fecha_ingreso', OLD.fecha_ingreso, 'notas', OLD.notas, 'tutor_nombre', OLD.tutor_nombre, 'tutor_telefono', OLD.tutor_telefono), NULL);
END$$

CREATE TRIGGER bit_permisos_tutor_ai AFTER INSERT ON permisos_tutor FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('permisos_tutor', 'CREAR', NEW.id_permiso_tutor, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_permiso_tutor', NEW.id_permiso_tutor, 'id_voluntario', NEW.id_voluntario, 'archivo_ruta', NEW.archivo_ruta, 'estado', NEW.estado, 'motivo_rechazo', NEW.motivo_rechazo, 'subido_en', NEW.subido_en, 'id_usuario_revisor', NEW.id_usuario_revisor, 'revisado_en', NEW.revisado_en));
END$$

CREATE TRIGGER bit_permisos_tutor_au AFTER UPDATE ON permisos_tutor FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_permiso_tutor <=> BINARY NEW.id_permiso_tutor) OR NOT (BINARY OLD.id_voluntario <=> BINARY NEW.id_voluntario) OR NOT (BINARY OLD.archivo_ruta <=> BINARY NEW.archivo_ruta) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.motivo_rechazo <=> BINARY NEW.motivo_rechazo) OR NOT (BINARY OLD.subido_en <=> BINARY NEW.subido_en) OR NOT (BINARY OLD.id_usuario_revisor <=> BINARY NEW.id_usuario_revisor) OR NOT (BINARY OLD.revisado_en <=> BINARY NEW.revisado_en) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('permisos_tutor', 'CAMBIAR', NEW.id_permiso_tutor, @iskali_usuario_id, USER(), JSON_OBJECT('id_permiso_tutor', OLD.id_permiso_tutor, 'id_voluntario', OLD.id_voluntario, 'archivo_ruta', OLD.archivo_ruta, 'estado', OLD.estado, 'motivo_rechazo', OLD.motivo_rechazo, 'subido_en', OLD.subido_en, 'id_usuario_revisor', OLD.id_usuario_revisor, 'revisado_en', OLD.revisado_en), JSON_OBJECT('id_permiso_tutor', NEW.id_permiso_tutor, 'id_voluntario', NEW.id_voluntario, 'archivo_ruta', NEW.archivo_ruta, 'estado', NEW.estado, 'motivo_rechazo', NEW.motivo_rechazo, 'subido_en', NEW.subido_en, 'id_usuario_revisor', NEW.id_usuario_revisor, 'revisado_en', NEW.revisado_en));
  END IF;
END$$

CREATE TRIGGER bit_permisos_tutor_ad AFTER DELETE ON permisos_tutor FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('permisos_tutor', 'BORRAR', OLD.id_permiso_tutor, @iskali_usuario_id, USER(), JSON_OBJECT('id_permiso_tutor', OLD.id_permiso_tutor, 'id_voluntario', OLD.id_voluntario, 'archivo_ruta', OLD.archivo_ruta, 'estado', OLD.estado, 'motivo_rechazo', OLD.motivo_rechazo, 'subido_en', OLD.subido_en, 'id_usuario_revisor', OLD.id_usuario_revisor, 'revisado_en', OLD.revisado_en), NULL);
END$$

CREATE TRIGGER bit_donadores_ai AFTER INSERT ON donadores FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores', 'CREAR', NEW.id_donador, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donador', NEW.id_donador, 'id_usuario', NEW.id_usuario, 'tipo_donante', NEW.tipo_donante, 'puntos_acumulados', NEW.puntos_acumulados, 'email', NEW.email, 'telefono', NEW.telefono, 'activo', NEW.activo, 'nombre_cambiado_en', NEW.nombre_cambiado_en));
END$$

CREATE TRIGGER bit_donadores_au AFTER UPDATE ON donadores FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donador <=> BINARY NEW.id_donador) OR NOT (BINARY OLD.id_usuario <=> BINARY NEW.id_usuario) OR NOT (BINARY OLD.tipo_donante <=> BINARY NEW.tipo_donante) OR NOT (BINARY OLD.puntos_acumulados <=> BINARY NEW.puntos_acumulados) OR NOT (BINARY OLD.email <=> BINARY NEW.email) OR NOT (BINARY OLD.telefono <=> BINARY NEW.telefono) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) OR NOT (BINARY OLD.nombre_cambiado_en <=> BINARY NEW.nombre_cambiado_en) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores', 'CAMBIAR', NEW.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'id_usuario', OLD.id_usuario, 'tipo_donante', OLD.tipo_donante, 'puntos_acumulados', OLD.puntos_acumulados, 'email', OLD.email, 'telefono', OLD.telefono, 'activo', OLD.activo, 'nombre_cambiado_en', OLD.nombre_cambiado_en), JSON_OBJECT('id_donador', NEW.id_donador, 'id_usuario', NEW.id_usuario, 'tipo_donante', NEW.tipo_donante, 'puntos_acumulados', NEW.puntos_acumulados, 'email', NEW.email, 'telefono', NEW.telefono, 'activo', NEW.activo, 'nombre_cambiado_en', NEW.nombre_cambiado_en));
  END IF;
END$$

CREATE TRIGGER bit_donadores_ad AFTER DELETE ON donadores FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores', 'BORRAR', OLD.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'id_usuario', OLD.id_usuario, 'tipo_donante', OLD.tipo_donante, 'puntos_acumulados', OLD.puntos_acumulados, 'email', OLD.email, 'telefono', OLD.telefono, 'activo', OLD.activo, 'nombre_cambiado_en', OLD.nombre_cambiado_en), NULL);
END$$

CREATE TRIGGER bit_donadores_fisicos_ai AFTER INSERT ON donadores_fisicos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_fisicos', 'CREAR', NEW.id_donador, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donador', NEW.id_donador, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'curp', NEW.curp, 'fecha_nacimiento', NEW.fecha_nacimiento));
END$$

CREATE TRIGGER bit_donadores_fisicos_au AFTER UPDATE ON donadores_fisicos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donador <=> BINARY NEW.id_donador) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.apellido <=> BINARY NEW.apellido) OR NOT (BINARY OLD.curp <=> BINARY NEW.curp) OR NOT (BINARY OLD.fecha_nacimiento <=> BINARY NEW.fecha_nacimiento) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_fisicos', 'CAMBIAR', NEW.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'curp', OLD.curp, 'fecha_nacimiento', OLD.fecha_nacimiento), JSON_OBJECT('id_donador', NEW.id_donador, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'curp', NEW.curp, 'fecha_nacimiento', NEW.fecha_nacimiento));
  END IF;
END$$

CREATE TRIGGER bit_donadores_fisicos_ad AFTER DELETE ON donadores_fisicos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_fisicos', 'BORRAR', OLD.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'curp', OLD.curp, 'fecha_nacimiento', OLD.fecha_nacimiento), NULL);
END$$

CREATE TRIGGER bit_donadores_morales_ai AFTER INSERT ON donadores_morales FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_morales', 'CREAR', NEW.id_donador, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donador', NEW.id_donador, 'razon_social', NEW.razon_social, 'rfc', NEW.rfc, 'representante_legal', NEW.representante_legal, 'giro_comercial', NEW.giro_comercial));
END$$

CREATE TRIGGER bit_donadores_morales_au AFTER UPDATE ON donadores_morales FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donador <=> BINARY NEW.id_donador) OR NOT (BINARY OLD.razon_social <=> BINARY NEW.razon_social) OR NOT (BINARY OLD.rfc <=> BINARY NEW.rfc) OR NOT (BINARY OLD.representante_legal <=> BINARY NEW.representante_legal) OR NOT (BINARY OLD.giro_comercial <=> BINARY NEW.giro_comercial) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_morales', 'CAMBIAR', NEW.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'razon_social', OLD.razon_social, 'rfc', OLD.rfc, 'representante_legal', OLD.representante_legal, 'giro_comercial', OLD.giro_comercial), JSON_OBJECT('id_donador', NEW.id_donador, 'razon_social', NEW.razon_social, 'rfc', NEW.rfc, 'representante_legal', NEW.representante_legal, 'giro_comercial', NEW.giro_comercial));
  END IF;
END$$

CREATE TRIGGER bit_donadores_morales_ad AFTER DELETE ON donadores_morales FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_morales', 'BORRAR', OLD.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'razon_social', OLD.razon_social, 'rfc', OLD.rfc, 'representante_legal', OLD.representante_legal, 'giro_comercial', OLD.giro_comercial), NULL);
END$$

CREATE TRIGGER bit_donadores_grupos_ai AFTER INSERT ON donadores_grupos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_grupos', 'CREAR', NEW.id_donador, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donador', NEW.id_donador, 'nombre_grupo', NEW.nombre_grupo, 'representante', NEW.representante));
END$$

CREATE TRIGGER bit_donadores_grupos_au AFTER UPDATE ON donadores_grupos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donador <=> BINARY NEW.id_donador) OR NOT (BINARY OLD.nombre_grupo <=> BINARY NEW.nombre_grupo) OR NOT (BINARY OLD.representante <=> BINARY NEW.representante) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_grupos', 'CAMBIAR', NEW.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'nombre_grupo', OLD.nombre_grupo, 'representante', OLD.representante), JSON_OBJECT('id_donador', NEW.id_donador, 'nombre_grupo', NEW.nombre_grupo, 'representante', NEW.representante));
  END IF;
END$$

CREATE TRIGGER bit_donadores_grupos_ad AFTER DELETE ON donadores_grupos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donadores_grupos', 'BORRAR', OLD.id_donador, @iskali_usuario_id, USER(), JSON_OBJECT('id_donador', OLD.id_donador, 'nombre_grupo', OLD.nombre_grupo, 'representante', OLD.representante), NULL);
END$$

CREATE TRIGGER bit_beneficiarios_ai AFTER INSERT ON beneficiarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios', 'CREAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'tipo_persona', NEW.tipo_persona, 'id_comunidad', NEW.id_comunidad, 'direccion', NEW.direccion, 'telefono', NEW.telefono, 'estado', NEW.estado, 'notas', NEW.notas, 'id_usuario_registrador', NEW.id_usuario_registrador));
END$$

CREATE TRIGGER bit_beneficiarios_au AFTER UPDATE ON beneficiarios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_beneficiario <=> BINARY NEW.id_beneficiario) OR NOT (BINARY OLD.tipo_persona <=> BINARY NEW.tipo_persona) OR NOT (BINARY OLD.id_comunidad <=> BINARY NEW.id_comunidad) OR NOT (BINARY OLD.direccion <=> BINARY NEW.direccion) OR NOT (BINARY OLD.telefono <=> BINARY NEW.telefono) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.notas <=> BINARY NEW.notas) OR NOT (BINARY OLD.id_usuario_registrador <=> BINARY NEW.id_usuario_registrador) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios', 'CAMBIAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'tipo_persona', OLD.tipo_persona, 'id_comunidad', OLD.id_comunidad, 'direccion', OLD.direccion, 'telefono', OLD.telefono, 'estado', OLD.estado, 'notas', OLD.notas, 'id_usuario_registrador', OLD.id_usuario_registrador), JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'tipo_persona', NEW.tipo_persona, 'id_comunidad', NEW.id_comunidad, 'direccion', NEW.direccion, 'telefono', NEW.telefono, 'estado', NEW.estado, 'notas', NEW.notas, 'id_usuario_registrador', NEW.id_usuario_registrador));
  END IF;
END$$

CREATE TRIGGER bit_beneficiarios_ad AFTER DELETE ON beneficiarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios', 'BORRAR', OLD.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'tipo_persona', OLD.tipo_persona, 'id_comunidad', OLD.id_comunidad, 'direccion', OLD.direccion, 'telefono', OLD.telefono, 'estado', OLD.estado, 'notas', OLD.notas, 'id_usuario_registrador', OLD.id_usuario_registrador), NULL);
END$$

CREATE TRIGGER bit_beneficiarios_fisicos_ai AFTER INSERT ON beneficiarios_fisicos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_fisicos', 'CREAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'curp', NEW.curp, 'fecha_nacimiento', NEW.fecha_nacimiento));
END$$

CREATE TRIGGER bit_beneficiarios_fisicos_au AFTER UPDATE ON beneficiarios_fisicos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_beneficiario <=> BINARY NEW.id_beneficiario) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.apellido <=> BINARY NEW.apellido) OR NOT (BINARY OLD.curp <=> BINARY NEW.curp) OR NOT (BINARY OLD.fecha_nacimiento <=> BINARY NEW.fecha_nacimiento) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_fisicos', 'CAMBIAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'curp', OLD.curp, 'fecha_nacimiento', OLD.fecha_nacimiento), JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'nombre', NEW.nombre, 'apellido', NEW.apellido, 'curp', NEW.curp, 'fecha_nacimiento', NEW.fecha_nacimiento));
  END IF;
END$$

CREATE TRIGGER bit_beneficiarios_fisicos_ad AFTER DELETE ON beneficiarios_fisicos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_fisicos', 'BORRAR', OLD.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'nombre', OLD.nombre, 'apellido', OLD.apellido, 'curp', OLD.curp, 'fecha_nacimiento', OLD.fecha_nacimiento), NULL);
END$$

CREATE TRIGGER bit_beneficiarios_morales_ai AFTER INSERT ON beneficiarios_morales FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_morales', 'CREAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'razon_social', NEW.razon_social, 'rfc', NEW.rfc));
END$$

CREATE TRIGGER bit_beneficiarios_morales_au AFTER UPDATE ON beneficiarios_morales FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_beneficiario <=> BINARY NEW.id_beneficiario) OR NOT (BINARY OLD.razon_social <=> BINARY NEW.razon_social) OR NOT (BINARY OLD.rfc <=> BINARY NEW.rfc) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_morales', 'CAMBIAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'razon_social', OLD.razon_social, 'rfc', OLD.rfc), JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'razon_social', NEW.razon_social, 'rfc', NEW.rfc));
  END IF;
END$$

CREATE TRIGGER bit_beneficiarios_morales_ad AFTER DELETE ON beneficiarios_morales FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_morales', 'BORRAR', OLD.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'razon_social', OLD.razon_social, 'rfc', OLD.rfc), NULL);
END$$

CREATE TRIGGER bit_beneficiarios_grupos_ai AFTER INSERT ON beneficiarios_grupos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_grupos', 'CREAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'nombre_grupo', NEW.nombre_grupo, 'representante', NEW.representante));
END$$

CREATE TRIGGER bit_beneficiarios_grupos_au AFTER UPDATE ON beneficiarios_grupos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_beneficiario <=> BINARY NEW.id_beneficiario) OR NOT (BINARY OLD.nombre_grupo <=> BINARY NEW.nombre_grupo) OR NOT (BINARY OLD.representante <=> BINARY NEW.representante) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_grupos', 'CAMBIAR', NEW.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'nombre_grupo', OLD.nombre_grupo, 'representante', OLD.representante), JSON_OBJECT('id_beneficiario', NEW.id_beneficiario, 'nombre_grupo', NEW.nombre_grupo, 'representante', NEW.representante));
  END IF;
END$$

CREATE TRIGGER bit_beneficiarios_grupos_ad AFTER DELETE ON beneficiarios_grupos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('beneficiarios_grupos', 'BORRAR', OLD.id_beneficiario, @iskali_usuario_id, USER(), JSON_OBJECT('id_beneficiario', OLD.id_beneficiario, 'nombre_grupo', OLD.nombre_grupo, 'representante', OLD.representante), NULL);
END$$

CREATE TRIGGER bit_donaciones_ai AFTER INSERT ON donaciones FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones', 'CREAR', NEW.id_donacion, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donacion', NEW.id_donacion, 'id_donador', NEW.id_donador, 'id_campana', NEW.id_campana, 'id_usuario_registrador', NEW.id_usuario_registrador, 'fecha_recepcion', NEW.fecha_recepcion, 'estado', NEW.estado, 'evidencia_url', NEW.evidencia_url, 'id_punto', NEW.id_punto, 'motivo_rechazo', NEW.motivo_rechazo));
END$$

CREATE TRIGGER bit_donaciones_au AFTER UPDATE ON donaciones FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donacion <=> BINARY NEW.id_donacion) OR NOT (BINARY OLD.id_donador <=> BINARY NEW.id_donador) OR NOT (BINARY OLD.id_campana <=> BINARY NEW.id_campana) OR NOT (BINARY OLD.id_usuario_registrador <=> BINARY NEW.id_usuario_registrador) OR NOT (BINARY OLD.fecha_recepcion <=> BINARY NEW.fecha_recepcion) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.evidencia_url <=> BINARY NEW.evidencia_url) OR NOT (BINARY OLD.id_punto <=> BINARY NEW.id_punto) OR NOT (BINARY OLD.motivo_rechazo <=> BINARY NEW.motivo_rechazo) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones', 'CAMBIAR', NEW.id_donacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_donacion', OLD.id_donacion, 'id_donador', OLD.id_donador, 'id_campana', OLD.id_campana, 'id_usuario_registrador', OLD.id_usuario_registrador, 'fecha_recepcion', OLD.fecha_recepcion, 'estado', OLD.estado, 'evidencia_url', OLD.evidencia_url, 'id_punto', OLD.id_punto, 'motivo_rechazo', OLD.motivo_rechazo), JSON_OBJECT('id_donacion', NEW.id_donacion, 'id_donador', NEW.id_donador, 'id_campana', NEW.id_campana, 'id_usuario_registrador', NEW.id_usuario_registrador, 'fecha_recepcion', NEW.fecha_recepcion, 'estado', NEW.estado, 'evidencia_url', NEW.evidencia_url, 'id_punto', NEW.id_punto, 'motivo_rechazo', NEW.motivo_rechazo));
  END IF;
END$$

CREATE TRIGGER bit_donaciones_ad AFTER DELETE ON donaciones FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones', 'BORRAR', OLD.id_donacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_donacion', OLD.id_donacion, 'id_donador', OLD.id_donador, 'id_campana', OLD.id_campana, 'id_usuario_registrador', OLD.id_usuario_registrador, 'fecha_recepcion', OLD.fecha_recepcion, 'estado', OLD.estado, 'evidencia_url', OLD.evidencia_url, 'id_punto', OLD.id_punto, 'motivo_rechazo', OLD.motivo_rechazo), NULL);
END$$

CREATE TRIGGER bit_donaciones_especie_ai AFTER INSERT ON donaciones_especie FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones_especie', 'CREAR', NEW.id_donacion, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_donacion', NEW.id_donacion, 'id_tipo_bien', NEW.id_tipo_bien, 'descripcion', NEW.descripcion, 'cantidad', NEW.cantidad, 'caduca', NEW.caduca));
END$$

CREATE TRIGGER bit_donaciones_especie_au AFTER UPDATE ON donaciones_especie FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_donacion <=> BINARY NEW.id_donacion) OR NOT (BINARY OLD.id_tipo_bien <=> BINARY NEW.id_tipo_bien) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.cantidad <=> BINARY NEW.cantidad) OR NOT (BINARY OLD.caduca <=> BINARY NEW.caduca) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones_especie', 'CAMBIAR', NEW.id_donacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_donacion', OLD.id_donacion, 'id_tipo_bien', OLD.id_tipo_bien, 'descripcion', OLD.descripcion, 'cantidad', OLD.cantidad, 'caduca', OLD.caduca), JSON_OBJECT('id_donacion', NEW.id_donacion, 'id_tipo_bien', NEW.id_tipo_bien, 'descripcion', NEW.descripcion, 'cantidad', NEW.cantidad, 'caduca', NEW.caduca));
  END IF;
END$$

CREATE TRIGGER bit_donaciones_especie_ad AFTER DELETE ON donaciones_especie FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('donaciones_especie', 'BORRAR', OLD.id_donacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_donacion', OLD.id_donacion, 'id_tipo_bien', OLD.id_tipo_bien, 'descripcion', OLD.descripcion, 'cantidad', OLD.cantidad, 'caduca', OLD.caduca), NULL);
END$$

CREATE TRIGGER bit_entregas_ai AFTER INSERT ON entregas FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('entregas', 'CREAR', NEW.id_entrega, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_entrega', NEW.id_entrega, 'id_donacion', NEW.id_donacion, 'id_beneficiario', NEW.id_beneficiario, 'id_usuario_responsable', NEW.id_usuario_responsable, 'cantidad_entregada', NEW.cantidad_entregada, 'fecha_entrega', NEW.fecha_entrega, 'estado', NEW.estado, 'observaciones', NEW.observaciones));
END$$

CREATE TRIGGER bit_entregas_au AFTER UPDATE ON entregas FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_entrega <=> BINARY NEW.id_entrega) OR NOT (BINARY OLD.id_donacion <=> BINARY NEW.id_donacion) OR NOT (BINARY OLD.id_beneficiario <=> BINARY NEW.id_beneficiario) OR NOT (BINARY OLD.id_usuario_responsable <=> BINARY NEW.id_usuario_responsable) OR NOT (BINARY OLD.cantidad_entregada <=> BINARY NEW.cantidad_entregada) OR NOT (BINARY OLD.fecha_entrega <=> BINARY NEW.fecha_entrega) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.observaciones <=> BINARY NEW.observaciones) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('entregas', 'CAMBIAR', NEW.id_entrega, @iskali_usuario_id, USER(), JSON_OBJECT('id_entrega', OLD.id_entrega, 'id_donacion', OLD.id_donacion, 'id_beneficiario', OLD.id_beneficiario, 'id_usuario_responsable', OLD.id_usuario_responsable, 'cantidad_entregada', OLD.cantidad_entregada, 'fecha_entrega', OLD.fecha_entrega, 'estado', OLD.estado, 'observaciones', OLD.observaciones), JSON_OBJECT('id_entrega', NEW.id_entrega, 'id_donacion', NEW.id_donacion, 'id_beneficiario', NEW.id_beneficiario, 'id_usuario_responsable', NEW.id_usuario_responsable, 'cantidad_entregada', NEW.cantidad_entregada, 'fecha_entrega', NEW.fecha_entrega, 'estado', NEW.estado, 'observaciones', NEW.observaciones));
  END IF;
END$$

CREATE TRIGGER bit_entregas_ad AFTER DELETE ON entregas FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('entregas', 'BORRAR', OLD.id_entrega, @iskali_usuario_id, USER(), JSON_OBJECT('id_entrega', OLD.id_entrega, 'id_donacion', OLD.id_donacion, 'id_beneficiario', OLD.id_beneficiario, 'id_usuario_responsable', OLD.id_usuario_responsable, 'cantidad_entregada', OLD.cantidad_entregada, 'fecha_entrega', OLD.fecha_entrega, 'estado', OLD.estado, 'observaciones', OLD.observaciones), NULL);
END$$

CREATE TRIGGER bit_inventario_ai AFTER INSERT ON inventario FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('inventario', 'CREAR', NEW.id_inventario, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_inventario', NEW.id_inventario, 'id_tipo_bien', NEW.id_tipo_bien, 'cantidad_total_recibida', NEW.cantidad_total_recibida, 'cantidad_total_entregada', NEW.cantidad_total_entregada, 'id_usuario_actualizador', NEW.id_usuario_actualizador));
END$$

CREATE TRIGGER bit_inventario_au AFTER UPDATE ON inventario FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_inventario <=> BINARY NEW.id_inventario) OR NOT (BINARY OLD.id_tipo_bien <=> BINARY NEW.id_tipo_bien) OR NOT (BINARY OLD.cantidad_total_recibida <=> BINARY NEW.cantidad_total_recibida) OR NOT (BINARY OLD.cantidad_total_entregada <=> BINARY NEW.cantidad_total_entregada) OR NOT (BINARY OLD.id_usuario_actualizador <=> BINARY NEW.id_usuario_actualizador) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('inventario', 'CAMBIAR', NEW.id_inventario, @iskali_usuario_id, USER(), JSON_OBJECT('id_inventario', OLD.id_inventario, 'id_tipo_bien', OLD.id_tipo_bien, 'cantidad_total_recibida', OLD.cantidad_total_recibida, 'cantidad_total_entregada', OLD.cantidad_total_entregada, 'id_usuario_actualizador', OLD.id_usuario_actualizador), JSON_OBJECT('id_inventario', NEW.id_inventario, 'id_tipo_bien', NEW.id_tipo_bien, 'cantidad_total_recibida', NEW.cantidad_total_recibida, 'cantidad_total_entregada', NEW.cantidad_total_entregada, 'id_usuario_actualizador', NEW.id_usuario_actualizador));
  END IF;
END$$

CREATE TRIGGER bit_inventario_ad AFTER DELETE ON inventario FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('inventario', 'BORRAR', OLD.id_inventario, @iskali_usuario_id, USER(), JSON_OBJECT('id_inventario', OLD.id_inventario, 'id_tipo_bien', OLD.id_tipo_bien, 'cantidad_total_recibida', OLD.cantidad_total_recibida, 'cantidad_total_entregada', OLD.cantidad_total_entregada, 'id_usuario_actualizador', OLD.id_usuario_actualizador), NULL);
END$$

CREATE TRIGGER bit_campanas_ai AFTER INSERT ON campanas FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campanas', 'CREAR', NEW.id_campana, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_campana', NEW.id_campana, 'id_usuario_creador', NEW.id_usuario_creador, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'tipo_meta', NEW.tipo_meta, 'meta_cantidad', NEW.meta_cantidad, 'fecha_inicio', NEW.fecha_inicio, 'fecha_cierre', NEW.fecha_cierre, 'estado', NEW.estado, 'imagen_url', NEW.imagen_url));
END$$

CREATE TRIGGER bit_campanas_au AFTER UPDATE ON campanas FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_campana <=> BINARY NEW.id_campana) OR NOT (BINARY OLD.id_usuario_creador <=> BINARY NEW.id_usuario_creador) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.tipo_meta <=> BINARY NEW.tipo_meta) OR NOT (BINARY OLD.meta_cantidad <=> BINARY NEW.meta_cantidad) OR NOT (BINARY OLD.fecha_inicio <=> BINARY NEW.fecha_inicio) OR NOT (BINARY OLD.fecha_cierre <=> BINARY NEW.fecha_cierre) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.imagen_url <=> BINARY NEW.imagen_url) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campanas', 'CAMBIAR', NEW.id_campana, @iskali_usuario_id, USER(), JSON_OBJECT('id_campana', OLD.id_campana, 'id_usuario_creador', OLD.id_usuario_creador, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'tipo_meta', OLD.tipo_meta, 'meta_cantidad', OLD.meta_cantidad, 'fecha_inicio', OLD.fecha_inicio, 'fecha_cierre', OLD.fecha_cierre, 'estado', OLD.estado, 'imagen_url', OLD.imagen_url), JSON_OBJECT('id_campana', NEW.id_campana, 'id_usuario_creador', NEW.id_usuario_creador, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'tipo_meta', NEW.tipo_meta, 'meta_cantidad', NEW.meta_cantidad, 'fecha_inicio', NEW.fecha_inicio, 'fecha_cierre', NEW.fecha_cierre, 'estado', NEW.estado, 'imagen_url', NEW.imagen_url));
  END IF;
END$$

CREATE TRIGGER bit_campanas_ad AFTER DELETE ON campanas FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campanas', 'BORRAR', OLD.id_campana, @iskali_usuario_id, USER(), JSON_OBJECT('id_campana', OLD.id_campana, 'id_usuario_creador', OLD.id_usuario_creador, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'tipo_meta', OLD.tipo_meta, 'meta_cantidad', OLD.meta_cantidad, 'fecha_inicio', OLD.fecha_inicio, 'fecha_cierre', OLD.fecha_cierre, 'estado', OLD.estado, 'imagen_url', OLD.imagen_url), NULL);
END$$

CREATE TRIGGER bit_actividades_ai AFTER INSERT ON actividades FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('actividades', 'CREAR', NEW.id_actividad, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_actividad', NEW.id_actividad, 'titulo', NEW.titulo, 'descripcion', NEW.descripcion, 'fecha_inicio', NEW.fecha_inicio, 'fecha_fin', NEW.fecha_fin, 'zona', NEW.zona, 'estado', NEW.estado, 'publicar_en_web', NEW.publicar_en_web, 'puntos', NEW.puntos, 'id_responsable', NEW.id_responsable, 'creado_en', NEW.creado_en, 'tipo', NEW.tipo, 'lugar', NEW.lugar, 'cupo', NEW.cupo, 'que_llevar', NEW.que_llevar));
END$$

CREATE TRIGGER bit_actividades_au AFTER UPDATE ON actividades FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_actividad <=> BINARY NEW.id_actividad) OR NOT (BINARY OLD.titulo <=> BINARY NEW.titulo) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.fecha_inicio <=> BINARY NEW.fecha_inicio) OR NOT (BINARY OLD.fecha_fin <=> BINARY NEW.fecha_fin) OR NOT (BINARY OLD.zona <=> BINARY NEW.zona) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.publicar_en_web <=> BINARY NEW.publicar_en_web) OR NOT (BINARY OLD.puntos <=> BINARY NEW.puntos) OR NOT (BINARY OLD.id_responsable <=> BINARY NEW.id_responsable) OR NOT (BINARY OLD.creado_en <=> BINARY NEW.creado_en) OR NOT (BINARY OLD.tipo <=> BINARY NEW.tipo) OR NOT (BINARY OLD.lugar <=> BINARY NEW.lugar) OR NOT (BINARY OLD.cupo <=> BINARY NEW.cupo) OR NOT (BINARY OLD.que_llevar <=> BINARY NEW.que_llevar) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('actividades', 'CAMBIAR', NEW.id_actividad, @iskali_usuario_id, USER(), JSON_OBJECT('id_actividad', OLD.id_actividad, 'titulo', OLD.titulo, 'descripcion', OLD.descripcion, 'fecha_inicio', OLD.fecha_inicio, 'fecha_fin', OLD.fecha_fin, 'zona', OLD.zona, 'estado', OLD.estado, 'publicar_en_web', OLD.publicar_en_web, 'puntos', OLD.puntos, 'id_responsable', OLD.id_responsable, 'creado_en', OLD.creado_en, 'tipo', OLD.tipo, 'lugar', OLD.lugar, 'cupo', OLD.cupo, 'que_llevar', OLD.que_llevar), JSON_OBJECT('id_actividad', NEW.id_actividad, 'titulo', NEW.titulo, 'descripcion', NEW.descripcion, 'fecha_inicio', NEW.fecha_inicio, 'fecha_fin', NEW.fecha_fin, 'zona', NEW.zona, 'estado', NEW.estado, 'publicar_en_web', NEW.publicar_en_web, 'puntos', NEW.puntos, 'id_responsable', NEW.id_responsable, 'creado_en', NEW.creado_en, 'tipo', NEW.tipo, 'lugar', NEW.lugar, 'cupo', NEW.cupo, 'que_llevar', NEW.que_llevar));
  END IF;
END$$

CREATE TRIGGER bit_actividades_ad AFTER DELETE ON actividades FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('actividades', 'BORRAR', OLD.id_actividad, @iskali_usuario_id, USER(), JSON_OBJECT('id_actividad', OLD.id_actividad, 'titulo', OLD.titulo, 'descripcion', OLD.descripcion, 'fecha_inicio', OLD.fecha_inicio, 'fecha_fin', OLD.fecha_fin, 'zona', OLD.zona, 'estado', OLD.estado, 'publicar_en_web', OLD.publicar_en_web, 'puntos', OLD.puntos, 'id_responsable', OLD.id_responsable, 'creado_en', OLD.creado_en, 'tipo', OLD.tipo, 'lugar', OLD.lugar, 'cupo', OLD.cupo, 'que_llevar', OLD.que_llevar), NULL);
END$$

CREATE TRIGGER bit_asistencia_voluntarios_ai AFTER INSERT ON asistencia_voluntarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('asistencia_voluntarios', 'CREAR', NEW.id_asistencia, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_asistencia', NEW.id_asistencia, 'id_voluntario', NEW.id_voluntario, 'id_actividad', NEW.id_actividad, 'fecha_hora', NEW.fecha_hora, 'metodo', NEW.metodo, 'presente', NEW.presente, 'observaciones', NEW.observaciones));
END$$

CREATE TRIGGER bit_asistencia_voluntarios_au AFTER UPDATE ON asistencia_voluntarios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_asistencia <=> BINARY NEW.id_asistencia) OR NOT (BINARY OLD.id_voluntario <=> BINARY NEW.id_voluntario) OR NOT (BINARY OLD.id_actividad <=> BINARY NEW.id_actividad) OR NOT (BINARY OLD.fecha_hora <=> BINARY NEW.fecha_hora) OR NOT (BINARY OLD.metodo <=> BINARY NEW.metodo) OR NOT (BINARY OLD.presente <=> BINARY NEW.presente) OR NOT (BINARY OLD.observaciones <=> BINARY NEW.observaciones) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('asistencia_voluntarios', 'CAMBIAR', NEW.id_asistencia, @iskali_usuario_id, USER(), JSON_OBJECT('id_asistencia', OLD.id_asistencia, 'id_voluntario', OLD.id_voluntario, 'id_actividad', OLD.id_actividad, 'fecha_hora', OLD.fecha_hora, 'metodo', OLD.metodo, 'presente', OLD.presente, 'observaciones', OLD.observaciones), JSON_OBJECT('id_asistencia', NEW.id_asistencia, 'id_voluntario', NEW.id_voluntario, 'id_actividad', NEW.id_actividad, 'fecha_hora', NEW.fecha_hora, 'metodo', NEW.metodo, 'presente', NEW.presente, 'observaciones', NEW.observaciones));
  END IF;
END$$

CREATE TRIGGER bit_asistencia_voluntarios_ad AFTER DELETE ON asistencia_voluntarios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('asistencia_voluntarios', 'BORRAR', OLD.id_asistencia, @iskali_usuario_id, USER(), JSON_OBJECT('id_asistencia', OLD.id_asistencia, 'id_voluntario', OLD.id_voluntario, 'id_actividad', OLD.id_actividad, 'fecha_hora', OLD.fecha_hora, 'metodo', OLD.metodo, 'presente', OLD.presente, 'observaciones', OLD.observaciones), NULL);
END$$

CREATE TRIGGER bit_cat_premios_ai AFTER INSERT ON cat_premios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cat_premios', 'CREAR', NEW.id_premio, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_premio', NEW.id_premio, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'costo_puntos', NEW.costo_puntos, 'stock', NEW.stock, 'imagen_url', NEW.imagen_url, 'activo', NEW.activo));
END$$

CREATE TRIGGER bit_cat_premios_au AFTER UPDATE ON cat_premios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_premio <=> BINARY NEW.id_premio) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.costo_puntos <=> BINARY NEW.costo_puntos) OR NOT (BINARY OLD.stock <=> BINARY NEW.stock) OR NOT (BINARY OLD.imagen_url <=> BINARY NEW.imagen_url) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cat_premios', 'CAMBIAR', NEW.id_premio, @iskali_usuario_id, USER(), JSON_OBJECT('id_premio', OLD.id_premio, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'costo_puntos', OLD.costo_puntos, 'stock', OLD.stock, 'imagen_url', OLD.imagen_url, 'activo', OLD.activo), JSON_OBJECT('id_premio', NEW.id_premio, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'costo_puntos', NEW.costo_puntos, 'stock', NEW.stock, 'imagen_url', NEW.imagen_url, 'activo', NEW.activo));
  END IF;
END$$

CREATE TRIGGER bit_cat_premios_ad AFTER DELETE ON cat_premios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cat_premios', 'BORRAR', OLD.id_premio, @iskali_usuario_id, USER(), JSON_OBJECT('id_premio', OLD.id_premio, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'costo_puntos', OLD.costo_puntos, 'stock', OLD.stock, 'imagen_url', OLD.imagen_url, 'activo', OLD.activo), NULL);
END$$

CREATE TRIGGER bit_canjes_premios_ai AFTER INSERT ON canjes_premios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('canjes_premios', 'CREAR', NEW.id_canje, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_canje', NEW.id_canje, 'id_voluntario', NEW.id_voluntario, 'id_premio', NEW.id_premio, 'puntos_usados', NEW.puntos_usados, 'estado', NEW.estado, 'fecha_solicitud', NEW.fecha_solicitud, 'fecha_entrega', NEW.fecha_entrega, 'id_usuario_registra', NEW.id_usuario_registra, 'observaciones', NEW.observaciones));
END$$

CREATE TRIGGER bit_canjes_premios_au AFTER UPDATE ON canjes_premios FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_canje <=> BINARY NEW.id_canje) OR NOT (BINARY OLD.id_voluntario <=> BINARY NEW.id_voluntario) OR NOT (BINARY OLD.id_premio <=> BINARY NEW.id_premio) OR NOT (BINARY OLD.puntos_usados <=> BINARY NEW.puntos_usados) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.fecha_solicitud <=> BINARY NEW.fecha_solicitud) OR NOT (BINARY OLD.fecha_entrega <=> BINARY NEW.fecha_entrega) OR NOT (BINARY OLD.id_usuario_registra <=> BINARY NEW.id_usuario_registra) OR NOT (BINARY OLD.observaciones <=> BINARY NEW.observaciones) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('canjes_premios', 'CAMBIAR', NEW.id_canje, @iskali_usuario_id, USER(), JSON_OBJECT('id_canje', OLD.id_canje, 'id_voluntario', OLD.id_voluntario, 'id_premio', OLD.id_premio, 'puntos_usados', OLD.puntos_usados, 'estado', OLD.estado, 'fecha_solicitud', OLD.fecha_solicitud, 'fecha_entrega', OLD.fecha_entrega, 'id_usuario_registra', OLD.id_usuario_registra, 'observaciones', OLD.observaciones), JSON_OBJECT('id_canje', NEW.id_canje, 'id_voluntario', NEW.id_voluntario, 'id_premio', NEW.id_premio, 'puntos_usados', NEW.puntos_usados, 'estado', NEW.estado, 'fecha_solicitud', NEW.fecha_solicitud, 'fecha_entrega', NEW.fecha_entrega, 'id_usuario_registra', NEW.id_usuario_registra, 'observaciones', NEW.observaciones));
  END IF;
END$$

CREATE TRIGGER bit_canjes_premios_ad AFTER DELETE ON canjes_premios FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('canjes_premios', 'BORRAR', OLD.id_canje, @iskali_usuario_id, USER(), JSON_OBJECT('id_canje', OLD.id_canje, 'id_voluntario', OLD.id_voluntario, 'id_premio', OLD.id_premio, 'puntos_usados', OLD.puntos_usados, 'estado', OLD.estado, 'fecha_solicitud', OLD.fecha_solicitud, 'fecha_entrega', OLD.fecha_entrega, 'id_usuario_registra', OLD.id_usuario_registra, 'observaciones', OLD.observaciones), NULL);
END$$

CREATE TRIGGER bit_penalizaciones_asistencia_ai AFTER INSERT ON penalizaciones_asistencia FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('penalizaciones_asistencia', 'CREAR', NEW.id_penalizacion, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_penalizacion', NEW.id_penalizacion, 'id_voluntario', NEW.id_voluntario, 'id_actividad', NEW.id_actividad, 'tipo', NEW.tipo, 'puntos_descontados', NEW.puntos_descontados, 'motivo', NEW.motivo, 'id_usuario_registra', NEW.id_usuario_registra, 'fecha', NEW.fecha, 'anulada', NEW.anulada));
END$$

CREATE TRIGGER bit_penalizaciones_asistencia_au AFTER UPDATE ON penalizaciones_asistencia FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_penalizacion <=> BINARY NEW.id_penalizacion) OR NOT (BINARY OLD.id_voluntario <=> BINARY NEW.id_voluntario) OR NOT (BINARY OLD.id_actividad <=> BINARY NEW.id_actividad) OR NOT (BINARY OLD.tipo <=> BINARY NEW.tipo) OR NOT (BINARY OLD.puntos_descontados <=> BINARY NEW.puntos_descontados) OR NOT (BINARY OLD.motivo <=> BINARY NEW.motivo) OR NOT (BINARY OLD.id_usuario_registra <=> BINARY NEW.id_usuario_registra) OR NOT (BINARY OLD.fecha <=> BINARY NEW.fecha) OR NOT (BINARY OLD.anulada <=> BINARY NEW.anulada) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('penalizaciones_asistencia', 'CAMBIAR', NEW.id_penalizacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_penalizacion', OLD.id_penalizacion, 'id_voluntario', OLD.id_voluntario, 'id_actividad', OLD.id_actividad, 'tipo', OLD.tipo, 'puntos_descontados', OLD.puntos_descontados, 'motivo', OLD.motivo, 'id_usuario_registra', OLD.id_usuario_registra, 'fecha', OLD.fecha, 'anulada', OLD.anulada), JSON_OBJECT('id_penalizacion', NEW.id_penalizacion, 'id_voluntario', NEW.id_voluntario, 'id_actividad', NEW.id_actividad, 'tipo', NEW.tipo, 'puntos_descontados', NEW.puntos_descontados, 'motivo', NEW.motivo, 'id_usuario_registra', NEW.id_usuario_registra, 'fecha', NEW.fecha, 'anulada', NEW.anulada));
  END IF;
END$$

CREATE TRIGGER bit_penalizaciones_asistencia_ad AFTER DELETE ON penalizaciones_asistencia FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('penalizaciones_asistencia', 'BORRAR', OLD.id_penalizacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_penalizacion', OLD.id_penalizacion, 'id_voluntario', OLD.id_voluntario, 'id_actividad', OLD.id_actividad, 'tipo', OLD.tipo, 'puntos_descontados', OLD.puntos_descontados, 'motivo', OLD.motivo, 'id_usuario_registra', OLD.id_usuario_registra, 'fecha', OLD.fecha, 'anulada', OLD.anulada), NULL);
END$$

CREATE TRIGGER bit_campamentos_ai AFTER INSERT ON campamentos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campamentos', 'CREAR', NEW.id_campamento, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_campamento', NEW.id_campamento, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'fecha_inicio', NEW.fecha_inicio, 'fecha_fin', NEW.fecha_fin, 'zona', NEW.zona, 'cupo', NEW.cupo, 'umbral_puntos', NEW.umbral_puntos, 'estado', NEW.estado, 'id_usuario_creador', NEW.id_usuario_creador));
END$$

CREATE TRIGGER bit_campamentos_au AFTER UPDATE ON campamentos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_campamento <=> BINARY NEW.id_campamento) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.fecha_inicio <=> BINARY NEW.fecha_inicio) OR NOT (BINARY OLD.fecha_fin <=> BINARY NEW.fecha_fin) OR NOT (BINARY OLD.zona <=> BINARY NEW.zona) OR NOT (BINARY OLD.cupo <=> BINARY NEW.cupo) OR NOT (BINARY OLD.umbral_puntos <=> BINARY NEW.umbral_puntos) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.id_usuario_creador <=> BINARY NEW.id_usuario_creador) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campamentos', 'CAMBIAR', NEW.id_campamento, @iskali_usuario_id, USER(), JSON_OBJECT('id_campamento', OLD.id_campamento, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'fecha_inicio', OLD.fecha_inicio, 'fecha_fin', OLD.fecha_fin, 'zona', OLD.zona, 'cupo', OLD.cupo, 'umbral_puntos', OLD.umbral_puntos, 'estado', OLD.estado, 'id_usuario_creador', OLD.id_usuario_creador), JSON_OBJECT('id_campamento', NEW.id_campamento, 'nombre', NEW.nombre, 'descripcion', NEW.descripcion, 'fecha_inicio', NEW.fecha_inicio, 'fecha_fin', NEW.fecha_fin, 'zona', NEW.zona, 'cupo', NEW.cupo, 'umbral_puntos', NEW.umbral_puntos, 'estado', NEW.estado, 'id_usuario_creador', NEW.id_usuario_creador));
  END IF;
END$$

CREATE TRIGGER bit_campamentos_ad AFTER DELETE ON campamentos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('campamentos', 'BORRAR', OLD.id_campamento, @iskali_usuario_id, USER(), JSON_OBJECT('id_campamento', OLD.id_campamento, 'nombre', OLD.nombre, 'descripcion', OLD.descripcion, 'fecha_inicio', OLD.fecha_inicio, 'fecha_fin', OLD.fecha_fin, 'zona', OLD.zona, 'cupo', OLD.cupo, 'umbral_puntos', OLD.umbral_puntos, 'estado', OLD.estado, 'id_usuario_creador', OLD.id_usuario_creador), NULL);
END$$

CREATE TRIGGER bit_fotos_ai AFTER INSERT ON fotos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('fotos', 'CREAR', NEW.id_foto, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_foto', NEW.id_foto, 'titulo', NEW.titulo, 'id_entrega', NEW.id_entrega, 'id_actividad', NEW.id_actividad, 'archivo_ruta', NEW.archivo_ruta, 'id_usuario_sube', NEW.id_usuario_sube, 'subida_en', NEW.subida_en, 'estado', NEW.estado, 'id_usuario_revisor', NEW.id_usuario_revisor, 'revisado_en', NEW.revisado_en, 'sin_menores_confirmado', NEW.sin_menores_confirmado, 'publicar_en_web', NEW.publicar_en_web, 'titulo_web', NEW.titulo_web));
END$$

CREATE TRIGGER bit_fotos_au AFTER UPDATE ON fotos FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_foto <=> BINARY NEW.id_foto) OR NOT (BINARY OLD.titulo <=> BINARY NEW.titulo) OR NOT (BINARY OLD.id_entrega <=> BINARY NEW.id_entrega) OR NOT (BINARY OLD.id_actividad <=> BINARY NEW.id_actividad) OR NOT (BINARY OLD.archivo_ruta <=> BINARY NEW.archivo_ruta) OR NOT (BINARY OLD.id_usuario_sube <=> BINARY NEW.id_usuario_sube) OR NOT (BINARY OLD.subida_en <=> BINARY NEW.subida_en) OR NOT (BINARY OLD.estado <=> BINARY NEW.estado) OR NOT (BINARY OLD.id_usuario_revisor <=> BINARY NEW.id_usuario_revisor) OR NOT (BINARY OLD.revisado_en <=> BINARY NEW.revisado_en) OR NOT (BINARY OLD.sin_menores_confirmado <=> BINARY NEW.sin_menores_confirmado) OR NOT (BINARY OLD.publicar_en_web <=> BINARY NEW.publicar_en_web) OR NOT (BINARY OLD.titulo_web <=> BINARY NEW.titulo_web) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('fotos', 'CAMBIAR', NEW.id_foto, @iskali_usuario_id, USER(), JSON_OBJECT('id_foto', OLD.id_foto, 'titulo', OLD.titulo, 'id_entrega', OLD.id_entrega, 'id_actividad', OLD.id_actividad, 'archivo_ruta', OLD.archivo_ruta, 'id_usuario_sube', OLD.id_usuario_sube, 'subida_en', OLD.subida_en, 'estado', OLD.estado, 'id_usuario_revisor', OLD.id_usuario_revisor, 'revisado_en', OLD.revisado_en, 'sin_menores_confirmado', OLD.sin_menores_confirmado, 'publicar_en_web', OLD.publicar_en_web, 'titulo_web', OLD.titulo_web), JSON_OBJECT('id_foto', NEW.id_foto, 'titulo', NEW.titulo, 'id_entrega', NEW.id_entrega, 'id_actividad', NEW.id_actividad, 'archivo_ruta', NEW.archivo_ruta, 'id_usuario_sube', NEW.id_usuario_sube, 'subida_en', NEW.subida_en, 'estado', NEW.estado, 'id_usuario_revisor', NEW.id_usuario_revisor, 'revisado_en', NEW.revisado_en, 'sin_menores_confirmado', NEW.sin_menores_confirmado, 'publicar_en_web', NEW.publicar_en_web, 'titulo_web', NEW.titulo_web));
  END IF;
END$$

CREATE TRIGGER bit_fotos_ad AFTER DELETE ON fotos FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('fotos', 'BORRAR', OLD.id_foto, @iskali_usuario_id, USER(), JSON_OBJECT('id_foto', OLD.id_foto, 'titulo', OLD.titulo, 'id_entrega', OLD.id_entrega, 'id_actividad', OLD.id_actividad, 'archivo_ruta', OLD.archivo_ruta, 'id_usuario_sube', OLD.id_usuario_sube, 'subida_en', OLD.subida_en, 'estado', OLD.estado, 'id_usuario_revisor', OLD.id_usuario_revisor, 'revisado_en', OLD.revisado_en, 'sin_menores_confirmado', OLD.sin_menores_confirmado, 'publicar_en_web', OLD.publicar_en_web, 'titulo_web', OLD.titulo_web), NULL);
END$$

CREATE TRIGGER bit_cms_ajustes_ai AFTER INSERT ON cms_ajustes FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_ajustes', 'CREAR', NEW.clave, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('clave', NEW.clave, 'valor', NEW.valor, 'grupo', NEW.grupo));
END$$

CREATE TRIGGER bit_cms_ajustes_au AFTER UPDATE ON cms_ajustes FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.clave <=> BINARY NEW.clave) OR NOT (BINARY OLD.valor <=> BINARY NEW.valor) OR NOT (BINARY OLD.grupo <=> BINARY NEW.grupo) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_ajustes', 'CAMBIAR', NEW.clave, @iskali_usuario_id, USER(), JSON_OBJECT('clave', OLD.clave, 'valor', OLD.valor, 'grupo', OLD.grupo), JSON_OBJECT('clave', NEW.clave, 'valor', NEW.valor, 'grupo', NEW.grupo));
  END IF;
END$$

CREATE TRIGGER bit_cms_ajustes_ad AFTER DELETE ON cms_ajustes FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_ajustes', 'BORRAR', OLD.clave, @iskali_usuario_id, USER(), JSON_OBJECT('clave', OLD.clave, 'valor', OLD.valor, 'grupo', OLD.grupo), NULL);
END$$

CREATE TRIGGER bit_cms_banners_ai AFTER INSERT ON cms_banners FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_banners', 'CREAR', NEW.id_banner, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_banner', NEW.id_banner, 'titulo', NEW.titulo, 'texto', NEW.texto, 'imagen', NEW.imagen, 'alt', NEW.alt, 'boton_texto', NEW.boton_texto, 'boton_url', NEW.boton_url, 'orden', NEW.orden, 'activo', NEW.activo, 'visible_desde', NEW.visible_desde, 'visible_hasta', NEW.visible_hasta, 'id_usuario', NEW.id_usuario));
END$$

CREATE TRIGGER bit_cms_banners_au AFTER UPDATE ON cms_banners FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_banner <=> BINARY NEW.id_banner) OR NOT (BINARY OLD.titulo <=> BINARY NEW.titulo) OR NOT (BINARY OLD.texto <=> BINARY NEW.texto) OR NOT (BINARY OLD.imagen <=> BINARY NEW.imagen) OR NOT (BINARY OLD.alt <=> BINARY NEW.alt) OR NOT (BINARY OLD.boton_texto <=> BINARY NEW.boton_texto) OR NOT (BINARY OLD.boton_url <=> BINARY NEW.boton_url) OR NOT (BINARY OLD.orden <=> BINARY NEW.orden) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) OR NOT (BINARY OLD.visible_desde <=> BINARY NEW.visible_desde) OR NOT (BINARY OLD.visible_hasta <=> BINARY NEW.visible_hasta) OR NOT (BINARY OLD.id_usuario <=> BINARY NEW.id_usuario) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_banners', 'CAMBIAR', NEW.id_banner, @iskali_usuario_id, USER(), JSON_OBJECT('id_banner', OLD.id_banner, 'titulo', OLD.titulo, 'texto', OLD.texto, 'imagen', OLD.imagen, 'alt', OLD.alt, 'boton_texto', OLD.boton_texto, 'boton_url', OLD.boton_url, 'orden', OLD.orden, 'activo', OLD.activo, 'visible_desde', OLD.visible_desde, 'visible_hasta', OLD.visible_hasta, 'id_usuario', OLD.id_usuario), JSON_OBJECT('id_banner', NEW.id_banner, 'titulo', NEW.titulo, 'texto', NEW.texto, 'imagen', NEW.imagen, 'alt', NEW.alt, 'boton_texto', NEW.boton_texto, 'boton_url', NEW.boton_url, 'orden', NEW.orden, 'activo', NEW.activo, 'visible_desde', NEW.visible_desde, 'visible_hasta', NEW.visible_hasta, 'id_usuario', NEW.id_usuario));
  END IF;
END$$

CREATE TRIGGER bit_cms_banners_ad AFTER DELETE ON cms_banners FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_banners', 'BORRAR', OLD.id_banner, @iskali_usuario_id, USER(), JSON_OBJECT('id_banner', OLD.id_banner, 'titulo', OLD.titulo, 'texto', OLD.texto, 'imagen', OLD.imagen, 'alt', OLD.alt, 'boton_texto', OLD.boton_texto, 'boton_url', OLD.boton_url, 'orden', OLD.orden, 'activo', OLD.activo, 'visible_desde', OLD.visible_desde, 'visible_hasta', OLD.visible_hasta, 'id_usuario', OLD.id_usuario), NULL);
END$$

CREATE TRIGGER bit_cms_publicaciones_ai AFTER INSERT ON cms_publicaciones FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_publicaciones', 'CREAR', NEW.id_publicacion, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_publicacion', NEW.id_publicacion, 'titulo', NEW.titulo, 'descripcion', NEW.descripcion, 'imagen', NEW.imagen, 'alt', NEW.alt, 'categoria', NEW.categoria, 'fecha_jornada', NEW.fecha_jornada, 'sin_menores_confirmado', NEW.sin_menores_confirmado, 'destacado', NEW.destacado, 'activo', NEW.activo, 'id_usuario', NEW.id_usuario));
END$$

CREATE TRIGGER bit_cms_publicaciones_au AFTER UPDATE ON cms_publicaciones FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_publicacion <=> BINARY NEW.id_publicacion) OR NOT (BINARY OLD.titulo <=> BINARY NEW.titulo) OR NOT (BINARY OLD.descripcion <=> BINARY NEW.descripcion) OR NOT (BINARY OLD.imagen <=> BINARY NEW.imagen) OR NOT (BINARY OLD.alt <=> BINARY NEW.alt) OR NOT (BINARY OLD.categoria <=> BINARY NEW.categoria) OR NOT (BINARY OLD.fecha_jornada <=> BINARY NEW.fecha_jornada) OR NOT (BINARY OLD.sin_menores_confirmado <=> BINARY NEW.sin_menores_confirmado) OR NOT (BINARY OLD.destacado <=> BINARY NEW.destacado) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) OR NOT (BINARY OLD.id_usuario <=> BINARY NEW.id_usuario) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_publicaciones', 'CAMBIAR', NEW.id_publicacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_publicacion', OLD.id_publicacion, 'titulo', OLD.titulo, 'descripcion', OLD.descripcion, 'imagen', OLD.imagen, 'alt', OLD.alt, 'categoria', OLD.categoria, 'fecha_jornada', OLD.fecha_jornada, 'sin_menores_confirmado', OLD.sin_menores_confirmado, 'destacado', OLD.destacado, 'activo', OLD.activo, 'id_usuario', OLD.id_usuario), JSON_OBJECT('id_publicacion', NEW.id_publicacion, 'titulo', NEW.titulo, 'descripcion', NEW.descripcion, 'imagen', NEW.imagen, 'alt', NEW.alt, 'categoria', NEW.categoria, 'fecha_jornada', NEW.fecha_jornada, 'sin_menores_confirmado', NEW.sin_menores_confirmado, 'destacado', NEW.destacado, 'activo', NEW.activo, 'id_usuario', NEW.id_usuario));
  END IF;
END$$

CREATE TRIGGER bit_cms_publicaciones_ad AFTER DELETE ON cms_publicaciones FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('cms_publicaciones', 'BORRAR', OLD.id_publicacion, @iskali_usuario_id, USER(), JSON_OBJECT('id_publicacion', OLD.id_publicacion, 'titulo', OLD.titulo, 'descripcion', OLD.descripcion, 'imagen', OLD.imagen, 'alt', OLD.alt, 'categoria', OLD.categoria, 'fecha_jornada', OLD.fecha_jornada, 'sin_menores_confirmado', OLD.sin_menores_confirmado, 'destacado', OLD.destacado, 'activo', OLD.activo, 'id_usuario', OLD.id_usuario), NULL);
END$$

CREATE TRIGGER bit_puntos_acopio_ai AFTER INSERT ON puntos_acopio FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('puntos_acopio', 'CREAR', NEW.id_punto, @iskali_usuario_id, USER(), NULL, JSON_OBJECT('id_punto', NEW.id_punto, 'sede', NEW.sede, 'nombre', NEW.nombre, 'direccion', NEW.direccion, 'referencia', NEW.referencia, 'telefono', NEW.telefono, 'horario', NEW.horario, 'insumos_prioritarios', NEW.insumos_prioritarios, 'maps_url', NEW.maps_url, 'orden', NEW.orden, 'activo', NEW.activo, 'tipo', NEW.tipo, 'colaborador', NEW.colaborador));
END$$

CREATE TRIGGER bit_puntos_acopio_au AFTER UPDATE ON puntos_acopio FOR EACH ROW
BEGIN
  IF NOT (BINARY OLD.id_punto <=> BINARY NEW.id_punto) OR NOT (BINARY OLD.sede <=> BINARY NEW.sede) OR NOT (BINARY OLD.nombre <=> BINARY NEW.nombre) OR NOT (BINARY OLD.direccion <=> BINARY NEW.direccion) OR NOT (BINARY OLD.referencia <=> BINARY NEW.referencia) OR NOT (BINARY OLD.telefono <=> BINARY NEW.telefono) OR NOT (BINARY OLD.horario <=> BINARY NEW.horario) OR NOT (BINARY OLD.insumos_prioritarios <=> BINARY NEW.insumos_prioritarios) OR NOT (BINARY OLD.maps_url <=> BINARY NEW.maps_url) OR NOT (BINARY OLD.orden <=> BINARY NEW.orden) OR NOT (BINARY OLD.activo <=> BINARY NEW.activo) OR NOT (BINARY OLD.tipo <=> BINARY NEW.tipo) OR NOT (BINARY OLD.colaborador <=> BINARY NEW.colaborador) THEN
    INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('puntos_acopio', 'CAMBIAR', NEW.id_punto, @iskali_usuario_id, USER(), JSON_OBJECT('id_punto', OLD.id_punto, 'sede', OLD.sede, 'nombre', OLD.nombre, 'direccion', OLD.direccion, 'referencia', OLD.referencia, 'telefono', OLD.telefono, 'horario', OLD.horario, 'insumos_prioritarios', OLD.insumos_prioritarios, 'maps_url', OLD.maps_url, 'orden', OLD.orden, 'activo', OLD.activo, 'tipo', OLD.tipo, 'colaborador', OLD.colaborador), JSON_OBJECT('id_punto', NEW.id_punto, 'sede', NEW.sede, 'nombre', NEW.nombre, 'direccion', NEW.direccion, 'referencia', NEW.referencia, 'telefono', NEW.telefono, 'horario', NEW.horario, 'insumos_prioritarios', NEW.insumos_prioritarios, 'maps_url', NEW.maps_url, 'orden', NEW.orden, 'activo', NEW.activo, 'tipo', NEW.tipo, 'colaborador', NEW.colaborador));
  END IF;
END$$

CREATE TRIGGER bit_puntos_acopio_ad AFTER DELETE ON puntos_acopio FOR EACH ROW
BEGIN
  INSERT INTO bitacora (tabla, accion, id_registro, id_usuario, usuario_bd, valores_anteriores, valores_nuevos)
    VALUES ('puntos_acopio', 'BORRAR', OLD.id_punto, @iskali_usuario_id, USER(), JSON_OBJECT('id_punto', OLD.id_punto, 'sede', OLD.sede, 'nombre', OLD.nombre, 'direccion', OLD.direccion, 'referencia', OLD.referencia, 'telefono', OLD.telefono, 'horario', OLD.horario, 'insumos_prioritarios', OLD.insumos_prioritarios, 'maps_url', OLD.maps_url, 'orden', OLD.orden, 'activo', OLD.activo, 'tipo', OLD.tipo, 'colaborador', OLD.colaborador), NULL);
END$$

DELIMITER ;

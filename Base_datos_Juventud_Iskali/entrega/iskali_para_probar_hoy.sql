-- BASE COMPLETA CON DATOS DE PRUEBA. Importar sobre una base VACIA.
-- =====================================================================
-- JUVENTUD ISKALI - 01. Estructura (MySQL 8.0 o superior)
-- Importar sobre una base de datos VACIA. No borra nada.
-- =====================================================================
SET NAMES utf8mb4;

CREATE TABLE migrations (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  migration VARCHAR(255) NOT NULL,
  batch INT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE sessions (
  id VARCHAR(255) NOT NULL PRIMARY KEY,
  user_id BIGINT UNSIGNED NULL,
  ip_address VARCHAR(45) NULL,
  user_agent TEXT NULL,
  payload LONGTEXT NOT NULL,
  last_activity INT NOT NULL,
  INDEX sessions_user_id_index (user_id),
  INDEX sessions_last_activity_index (last_activity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cache (
  `key` VARCHAR(255) NOT NULL PRIMARY KEY,
  value MEDIUMTEXT NOT NULL,
  expiration INT NOT NULL,
  INDEX cache_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cache_locks (
  `key` VARCHAR(255) NOT NULL PRIMARY KEY,
  owner VARCHAR(255) NOT NULL,
  expiration INT NOT NULL,
  INDEX cache_locks_expiration_index (expiration)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  queue VARCHAR(255) NOT NULL,
  payload LONGTEXT NOT NULL,
  attempts TINYINT UNSIGNED NOT NULL,
  reserved_at INT UNSIGNED NULL,
  available_at INT UNSIGNED NOT NULL,
  created_at INT UNSIGNED NOT NULL,
  INDEX jobs_queue_index (queue)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE job_batches (
  id VARCHAR(255) NOT NULL PRIMARY KEY,
  name VARCHAR(255) NOT NULL,
  total_jobs INT NOT NULL,
  pending_jobs INT NOT NULL,
  failed_jobs INT NOT NULL,
  failed_job_ids LONGTEXT NOT NULL,
  options MEDIUMTEXT NULL,
  cancelled_at INT NULL,
  created_at INT NOT NULL,
  finished_at INT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE failed_jobs (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  uuid VARCHAR(255) NOT NULL UNIQUE,
  `connection` TEXT NOT NULL,
  queue TEXT NOT NULL,
  payload LONGTEXT NOT NULL,
  exception LONGTEXT NOT NULL,
  failed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE roles (
  id_rol INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE,
  slug VARCHAR(50) NOT NULL UNIQUE,
  descripcion VARCHAR(255) NULL,
  nivel_jerarquico TINYINT UNSIGNED NOT NULL,
  plataforma_acceso ENUM('WEB','WEB_APP','APP_WEB') NOT NULL DEFAULT 'WEB',
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permisos (
  id_permiso INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(80) NOT NULL UNIQUE,
  modulo VARCHAR(50) NOT NULL,
  descripcion VARCHAR(255) NULL,
  INDEX idx_permisos_modulo (modulo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cat_premios (
  id_premio INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NULL,
  costo_puntos INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  imagen_url VARCHAR(255) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_premio_costo CHECK (costo_puntos > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE comunidades (
  id_comunidad INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  municipio VARCHAR(100) NOT NULL,
  estado VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_comunidad (nombre, municipio, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE niveles_gamificacion (
  id_nivel INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  puntos_minimos INT NOT NULL DEFAULT 0,
  puntos_maximos INT NULL,
  descripcion VARCHAR(255) NULL,
  imagen_url VARCHAR(255) NULL,
  UNIQUE KEY uq_nivel (nombre),
  UNIQUE KEY uq_nivel_min (puntos_minimos),
  CONSTRAINT chk_nivel_rango CHECK (puntos_minimos >= 0 AND (puntos_maximos IS NULL OR puntos_maximos >= puntos_minimos))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE insignias (
  id_insignia INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NULL,
  puntos_otorgados INT NOT NULL DEFAULT 0,
  imagen_url VARCHAR(255) NULL,
  activa TINYINT(1) NOT NULL DEFAULT 1,
  UNIQUE KEY uq_insignia (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos_referencia_notif (
  id_tipo_ref INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(50) NOT NULL,
  descripcion VARCHAR(255) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_ajustes (
  clave VARCHAR(60) NOT NULL PRIMARY KEY,
  valor TEXT NULL,
  grupo VARCHAR(30) NOT NULL DEFAULT 'general',
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_ejes (
  id_eje INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  clave VARCHAR(20) NOT NULL UNIQUE,
  nombre VARCHAR(60) NOT NULL,
  descripcion VARCHAR(200) NOT NULL,
  proyectos TEXT NULL,
  imagen VARCHAR(255) NULL,
  alt VARCHAR(150) NULL,
  orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_hitos (
  id_hito INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  anio SMALLINT UNSIGNED NOT NULL UNIQUE,
  titulo VARCHAR(80) NOT NULL,
  texto VARCHAR(400) NULL,
  imagen VARCHAR(255) NULL,
  alt VARCHAR(150) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_hitos_activo_anio (activo, anio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE puntos_acopio (
  id_punto INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  sede VARCHAR(20) NOT NULL COMMENT 'san_martin | tlaxcala',
  nombre VARCHAR(120) NOT NULL,
  direccion VARCHAR(255) NOT NULL,
  referencia VARCHAR(255) NULL,
  telefono VARCHAR(20) NULL,
  horario VARCHAR(255) NULL,
  insumos_prioritarios TEXT NULL,
  maps_url VARCHAR(255) NULL,
  orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  tipo VARCHAR(12) NOT NULL DEFAULT 'propio',
  colaborador VARCHAR(120) NULL,
  INDEX idx_acopio_sede (sede, activo),
  CONSTRAINT chk_acopio_sede CHECK (sede IN ('san_martin','tlaxcala')),
  CONSTRAINT chk_acopio_colaborador CHECK ((tipo = 'propio' AND colaborador IS NULL) OR (tipo = 'colaborador' AND colaborador IS NOT NULL))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_aliados (
  id_aliado INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  logo VARCHAR(255) NOT NULL,
  url VARCHAR(255) NULL,
  tipo VARCHAR(20) NOT NULL DEFAULT 'aliado' COMMENT 'aliado | academico | benefactor',
  nivel VARCHAR(20) NULL COMMENT 'Bronce | Plata | Oro | Diamante',
  orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_aliados_activo (activo, orden),
  CONSTRAINT chk_aliado_tipo CHECK (tipo IN ('aliado','academico','benefactor')),
  CONSTRAINT chk_aliado_nivel CHECK (nivel IS NULL OR nivel IN ('Bronce','Plata','Oro','Diamante'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE personal_access_tokens (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tokenable_type VARCHAR(255) NOT NULL,
  tokenable_id BIGINT UNSIGNED NOT NULL,
  name TEXT NOT NULL,
  token VARCHAR(64) NOT NULL UNIQUE,
  abilities TEXT NULL,
  last_used_at TIMESTAMP NULL,
  expires_at TIMESTAMP NULL,
  created_at TIMESTAMP NULL,
  updated_at TIMESTAMP NULL,
  INDEX pat_tokenable (tokenable_type, tokenable_id),
  INDEX pat_expira (expires_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE categorias_bien (
  id_categoria INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(60) NOT NULL,
  UNIQUE KEY uq_categoria (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bitacora (
  id_bitacora BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tabla VARCHAR(64) NOT NULL,
  accion VARCHAR(10) NOT NULL,
  id_registro VARCHAR(100) NOT NULL,
  id_usuario INT UNSIGNED NULL COMMENT 'Usuario del sistema; sin FK para conservar el historial',
  usuario_bd VARCHAR(100) NOT NULL,
  valores_anteriores JSON NULL,
  valores_nuevos JSON NULL,
  INDEX idx_bit_registro (tabla, id_registro),
  INDEX idx_bit_fecha (fecha),
  INDEX idx_bit_usuario (id_usuario, fecha),
  CONSTRAINT chk_bit_accion CHECK (accion IN ('CREAR','CAMBIAR','BORRAR'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE usuarios (
  id_usuario INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_rol INT UNSIGNED NOT NULL,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  contrasena_hash VARCHAR(255) NOT NULL,
  estatus ENUM('PENDIENTE','ACTIVO','INACTIVO','BLOQUEADO') NOT NULL DEFAULT 'PENDIENTE',
  sede VARCHAR(20) NULL COMMENT 'san_martin | tlaxcala | ambas (alcance del coordinador)',
  intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fecha_bloqueo_temporal DATETIME NULL,
  ultimo_acceso DATETIME NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  foto_url VARCHAR(255) NULL,
  email_verificado_en DATETIME NULL,
  acepto_privacidad_en DATETIME NULL,
  INDEX idx_usuarios_estatus (estatus),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol),
  INDEX idx_usuarios_rol_estatus (id_rol, estatus),
  CONSTRAINT chk_usuarios_sede CHECK (sede IS NULL OR sede IN ('san_martin','tlaxcala','ambas')),
  CONSTRAINT chk_usuarios_email CHECK (email LIKE '_%@_%.__%')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE rol_permiso (
  id_rol INT UNSIGNED NOT NULL,
  id_permiso INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_rol, id_permiso),
  CONSTRAINT fk_rp_rol FOREIGN KEY (id_rol) REFERENCES roles(id_rol) ON DELETE CASCADE,
  CONSTRAINT fk_rp_permiso FOREIGN KEY (id_permiso) REFERENCES permisos(id_permiso) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE tipos_bien (
  id_tipo_bien INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  unidad_medida VARCHAR(30) NOT NULL,
  descripcion VARCHAR(255) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  id_categoria INT UNSIGNED NULL,
  UNIQUE KEY uq_tipo_bien (nombre),
  CONSTRAINT fk_bien_categoria FOREIGN KEY (id_categoria) REFERENCES categorias_bien(id_categoria),
  CONSTRAINT chk_bien_unidad CHECK (unidad_medida IN ('pieza','par','kg','litro','caja','paquete','kit'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE historial_accesos (
  id_acceso INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NULL,
  tipo_accion VARCHAR(30) NOT NULL COMMENT 'login | logout | fallo_login | recuperacion',
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ip_address VARCHAR(45) NULL,
  user_agent VARCHAR(255) NULL,
  exitoso TINYINT(1) NOT NULL DEFAULT 1,
  INDEX idx_acc_usuario (id_usuario),
  CONSTRAINT fk_acc_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_acceso_tipo CHECK (tipo_accion IN ('login','logout','fallo_login','recuperacion','bloqueo'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE recuperacion_contrasena (
  id_recuperacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NOT NULL,
  token VARCHAR(255) NOT NULL,
  fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_expiracion DATETIME NOT NULL,
  usado TINYINT(1) NOT NULL DEFAULT 0,
  proposito VARCHAR(20) NOT NULL DEFAULT 'recuperar',
  intentos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  INDEX idx_rec_token (token),
  CONSTRAINT fk_rec_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
  CONSTRAINT chk_codigo_proposito CHECK (proposito IN ('recuperar','verificar_correo')),
  CONSTRAINT chk_codigo_intentos CHECK (intentos <= 5)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE voluntarios (
  id_voluntario INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NOT NULL UNIQUE,
  telefono_contacto VARCHAR(20) NULL,
  fecha_nacimiento DATE NULL,
  zona_asignada VARCHAR(20) NOT NULL DEFAULT 'ambas' COMMENT 'san_martin | tlaxcala | ambas | otra',
  disponibilidad VARCHAR(20) NOT NULL DEFAULT 'bajo_demanda',
  activo TINYINT(1) NOT NULL DEFAULT 1,
  fecha_ingreso DATE NULL,
  notas TEXT NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  tutor_nombre VARCHAR(150) NULL,
  tutor_telefono VARCHAR(20) NULL,
  CONSTRAINT fk_vol_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
  CONSTRAINT chk_voluntarios_zona_asignada CHECK (zona_asignada IN ('san_martin','tlaxcala','ambas','otra')),
  CONSTRAINT chk_voluntarios_disponibilidad CHECK (disponibilidad IN ('fines_semana','entre_semana','bajo_demanda'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE actividades (
  id_actividad INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(200) NOT NULL,
  descripcion TEXT NULL,
  fecha_inicio DATETIME NOT NULL,
  fecha_fin DATETIME NULL,
  zona VARCHAR(20) NOT NULL DEFAULT 'ambas' COMMENT 'san_martin | tlaxcala | ambas | otra',
  estado VARCHAR(20) NOT NULL DEFAULT 'planeada' COMMENT 'planeada | en_curso | completada | cancelada',
  publicar_en_web TINYINT(1) NOT NULL DEFAULT 0,
  puntos TINYINT UNSIGNED NOT NULL DEFAULT 5 COMMENT 'Puntos por asistir (5 a 20, RF014)',
  id_responsable INT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  tipo VARCHAR(50) NOT NULL DEFAULT 'Otro',
  lugar VARCHAR(200) NULL COMMENT 'Punto de encuentro',
  cupo SMALLINT UNSIGNED NOT NULL DEFAULT 24,
  que_llevar TEXT NULL,
  CONSTRAINT chk_actividades_puntos CHECK (puntos BETWEEN 5 AND 20),
  INDEX idx_act_zona (zona),
  INDEX idx_actividad_publicar_web_fecha (publicar_en_web, fecha_inicio),
  CONSTRAINT fk_act_responsable FOREIGN KEY (id_responsable) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_actividades_zona CHECK (zona IN ('san_martin','tlaxcala','ambas','otra')),
  CONSTRAINT chk_actividades_estado CHECK (estado IN ('planeada','en_curso','completada','cancelada')),
  CONSTRAINT chk_actividades_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE beneficiarios (
  id_beneficiario INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tipo_persona VARCHAR(20) NOT NULL COMMENT 'fisica | moral | grupo',
  id_comunidad INT UNSIGNED NULL,
  direccion VARCHAR(255) NULL,
  telefono VARCHAR(20) NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'activo' COMMENT 'activo | inactivo | en_espera',
  notas TEXT NULL,
  id_usuario_registrador INT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_ben_comunidad FOREIGN KEY (id_comunidad) REFERENCES comunidades(id_comunidad) ON DELETE SET NULL,
  CONSTRAINT fk_ben_registrador FOREIGN KEY (id_usuario_registrador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_ben_tipo CHECK (tipo_persona IN ('fisica','moral','grupo')),
  CONSTRAINT chk_ben_estado CHECK (estado IN ('activo','inactivo','en_espera')),
  INDEX idx_ben_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE inventario (
  id_inventario INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_tipo_bien INT UNSIGNED NOT NULL UNIQUE,
  cantidad_total_recibida DECIMAL(12,2) NOT NULL DEFAULT 0,
  cantidad_total_entregada DECIMAL(12,2) NOT NULL DEFAULT 0,
  cantidad_disponible DECIMAL(12,2) GENERATED ALWAYS AS (cantidad_total_recibida - cantidad_total_entregada) STORED,
  ultima_actualizacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  id_usuario_actualizador INT UNSIGNED NULL,
  CONSTRAINT fk_inv_bien FOREIGN KEY (id_tipo_bien) REFERENCES tipos_bien(id_tipo_bien),
  CONSTRAINT fk_inv_usuario FOREIGN KEY (id_usuario_actualizador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_inv_no_negativo CHECK (cantidad_total_recibida >= 0 AND cantidad_total_entregada >= 0 AND cantidad_total_entregada <= cantidad_total_recibida)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE campanas (
  id_campana INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario_creador INT UNSIGNED NULL,
  nombre VARCHAR(200) NOT NULL,
  descripcion TEXT NULL,
  tipo_meta VARCHAR(20) NOT NULL DEFAULT 'especie' COMMENT 'especie | servicio',
  meta_cantidad DECIMAL(12,2) NULL COMMENT 'Meta de acopio en especie (barra de avance, RF009B)',
  fecha_inicio DATE NULL,
  fecha_cierre DATE NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'activa' COMMENT 'activa | pausada | cerrada | cancelada',
  imagen_url VARCHAR(255) NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_camp_creador FOREIGN KEY (id_usuario_creador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_campana_estado CHECK (estado IN ('borrador','activa','pausada','cerrada','cancelada')),
  CONSTRAINT chk_campana_meta CHECK (tipo_meta IN ('especie','servicio')),
  CONSTRAINT chk_campana_fechas CHECK (fecha_cierre IS NULL OR fecha_inicio IS NULL OR fecha_cierre >= fecha_inicio),
  CONSTRAINT chk_campana_cantidad CHECK (meta_cantidad IS NULL OR meta_cantidad > 0),
  INDEX idx_campanas_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donadores (
  id_donador INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NULL UNIQUE COMMENT 'Cuenta del portal de donadores (rol donador)',
  tipo_donante VARCHAR(20) NOT NULL COMMENT 'persona | organizacion | grupo | anonimo',
  puntos_acumulados INT NOT NULL DEFAULT 0,
  email VARCHAR(150) NULL,
  telefono VARCHAR(20) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  nombre_cambiado_en DATETIME NULL COMMENT 'El donador solo puede cambiar su nombre una vez',
  CONSTRAINT fk_don_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  UNIQUE KEY uq_donador_email (email),
  CONSTRAINT chk_donador_tipo CHECK (tipo_donante IN ('persona','organizacion','grupo','anonimo')),
  CONSTRAINT chk_donador_puntos CHECK (puntos_acumulados >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE notificaciones (
  id_notificacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NULL,
  destinatario_email VARCHAR(150) NULL,
  tipo VARCHAR(30) NOT NULL DEFAULT 'sistema',
  canal VARCHAR(20) NOT NULL DEFAULT 'web' COMMENT 'web | email',
  asunto VARCHAR(200) NOT NULL,
  mensaje TEXT NOT NULL,
  enviado_email TINYINT(1) NOT NULL DEFAULT 0,
  leida TINYINT(1) NOT NULL DEFAULT 0,
  id_referencia INT UNSIGNED NULL,
  id_tipo_referencia INT UNSIGNED NULL,
  fecha_envio DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  nivel VARCHAR(10) NOT NULL DEFAULT 'media',
  enlace VARCHAR(60) NULL COMMENT 'Modulo al que lleva el aviso',
  INDEX idx_not_usuario (id_usuario, leida),
  CONSTRAINT fk_not_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
  CONSTRAINT fk_not_tipo_ref FOREIGN KEY (id_tipo_referencia) REFERENCES tipos_referencia_notif(id_tipo_ref) ON DELETE SET NULL,
  CONSTRAINT chk_notif_nivel CHECK (nivel IN ('alta','media','baja')),
  CONSTRAINT chk_notif_canal CHECK (canal IN ('web','email'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE respaldos (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tipo_operacion VARCHAR(20) NOT NULL COMMENT 'EXPORTACION | IMPORTACION',
  nombre_archivo VARCHAR(255) NOT NULL,
  formato VARCHAR(10) NOT NULL DEFAULT 'ZIP',
  nombre_bd VARCHAR(100) NOT NULL,
  tamanio_bytes BIGINT UNSIGNED NOT NULL DEFAULT 0,
  usuario_id INT UNSIGNED NULL,
  fechayhora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  observaciones VARCHAR(255) NULL,
  periodicidad VARCHAR(16) NOT NULL DEFAULT 'manual',
  estado VARCHAR(10) NOT NULL DEFAULT 'correcto',
  cifrado TINYINT(1) NOT NULL DEFAULT 0,
  sha256 CHAR(64) NULL,
  copia_externa TINYINT(1) NOT NULL DEFAULT 0,
  restauracion_probada_en DATETIME NULL,
  CONSTRAINT fk_resp_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_respaldo_periodo CHECK (periodicidad IN ('manual','semanal','mensual','anual','maestro','prerestauracion')),
  CONSTRAINT chk_respaldo_estado CHECK (estado IN ('correcto','error')),
  CONSTRAINT chk_respaldo_operacion CHECK (tipo_operacion IN ('EXPORTACION','IMPORTACION'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE campamentos (
  id_campamento INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  fecha_inicio DATE NOT NULL,
  fecha_fin DATE NULL,
  zona VARCHAR(20) NOT NULL DEFAULT 'ambas' COMMENT 'san_martin | tlaxcala | ambas',
  cupo INT UNSIGNED NULL,
  umbral_puntos SMALLINT UNSIGNED NOT NULL DEFAULT 100 COMMENT 'Puntos de Bolsa 2 requeridos (50 a 200)',
  estado VARCHAR(20) NOT NULL DEFAULT 'abierto' COMMENT 'abierto | cerrado | cancelado',
  id_usuario_creador INT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_campamentos_umbral CHECK (umbral_puntos BETWEEN 50 AND 200),
  INDEX idx_campamentos_estado (estado),
  CONSTRAINT fk_camp_usuario FOREIGN KEY (id_usuario_creador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_campamentos_zona CHECK (zona IN ('san_martin','tlaxcala','ambas')),
  CONSTRAINT chk_campamentos_estado CHECK (estado IN ('abierto','cerrado','cancelado')),
  CONSTRAINT chk_campamento_fechas CHECK (fecha_fin IS NULL OR fecha_fin >= fecha_inicio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_banners (
  id_banner INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  texto VARCHAR(300) NULL,
  imagen VARCHAR(255) NULL COMMENT 'ruta en disco public o img/archivo.ext de public/',
  alt VARCHAR(150) NULL,
  boton_texto VARCHAR(40) NULL,
  boton_url VARCHAR(255) NULL,
  orden SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  visible_desde DATE NULL,
  visible_hasta DATE NULL,
  id_usuario INT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_banners_activo (activo, orden),
  CONSTRAINT fk_banner_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_banner_fechas CHECK (visible_hasta IS NULL OR visible_desde IS NULL OR visible_hasta >= visible_desde)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE cms_publicaciones (
  id_publicacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  descripcion TEXT NULL,
  imagen VARCHAR(255) NOT NULL,
  alt VARCHAR(150) NULL,
  categoria VARCHAR(20) NOT NULL DEFAULT 'social' COMMENT 'social | ambiental',
  fecha_jornada DATE NULL,
  sin_menores_confirmado TINYINT(1) NOT NULL DEFAULT 0 COMMENT 'RN-PRIV-01: sin rostros de menores o con carta de tutores',
  destacado TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  id_usuario INT UNSIGNED NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_pub_activo (activo, fecha_jornada),
  CONSTRAINT fk_pub_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_pub_categoria CHECK (categoria IN ('social','ambiental')),
  CONSTRAINT chk_pub_menores CHECK (activo = 0 OR sin_menores_confirmado = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anuncios (
  id_anuncio INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  tipo VARCHAR(10) NOT NULL,
  mensaje VARCHAR(200) NOT NULL,
  sede VARCHAR(20) NOT NULL DEFAULT 'ambas',
  cierra DATE NOT NULL,
  como VARCHAR(10) NULL COMMENT 'Solo preguntas: opciones | libre | ambas',
  id_usuario_creador INT UNSIGNED NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_anuncio_tipo CHECK (tipo IN ('aviso','pregunta')),
  CONSTRAINT chk_anuncio_sede CHECK (sede IN ('san_martin','tlaxcala','ambas')),
  CONSTRAINT chk_anuncio_como CHECK ((tipo = 'aviso' AND como IS NULL) OR (tipo = 'pregunta' AND como IS NOT NULL AND como IN ('opciones','libre','ambas'))),
  CONSTRAINT fk_anu_creador FOREIGN KEY (id_usuario_creador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asistencia_voluntarios (
  id_asistencia INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  id_actividad INT UNSIGNED NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  metodo VARCHAR(10) NOT NULL DEFAULT 'manual' COMMENT 'qr | manual',
  presente TINYINT(1) NOT NULL DEFAULT 1,
  token_qr VARCHAR(100) NULL,
  observaciones VARCHAR(255) NULL,
  pin CHAR(6) NULL,
  token_expira_en DATETIME NULL,
  CONSTRAINT fk_asis_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_asis_actividad FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE CASCADE,
  UNIQUE KEY uq_asis_vol_act (id_voluntario, id_actividad),
  UNIQUE KEY uq_asis_pin (id_actividad, pin),
  UNIQUE KEY uq_asis_token (token_qr),
  CONSTRAINT chk_asis_metodo CHECK (metodo IN ('qr','manual','pin')),
  CONSTRAINT chk_asis_pin CHECK (pin IS NULL OR pin REGEXP '^[0-9]{6}$')
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE bolsa_voluntario (
  id_bolsa INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL UNIQUE,
  puntos_canjeables INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Bolsa 1: se canjea por premios',
  puntos_campamento INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'Bolsa 2: historico para campamentos (no baja con canjes)',
  faltas_injustificadas TINYINT UNSIGNED NOT NULL DEFAULT 0,
  campamento_bloqueado TINYINT(1) NOT NULL DEFAULT 0,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_bolsa_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE canjes_premios (
  id_canje INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  id_premio INT UNSIGNED NOT NULL,
  puntos_usados INT UNSIGNED NOT NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente | entregado | cancelado',
  fecha_solicitud DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_entrega DATETIME NULL,
  id_usuario_registra INT UNSIGNED NULL,
  observaciones VARCHAR(255) NULL,
  INDEX idx_canje_estado (estado),
  CONSTRAINT fk_canje_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario),
  CONSTRAINT fk_canje_premio FOREIGN KEY (id_premio) REFERENCES cat_premios(id_premio),
  CONSTRAINT fk_canje_usuario FOREIGN KEY (id_usuario_registra) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_canje_estado CHECK (estado IN ('pendiente','validado','entregado','cancelado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE beneficiarios_fisicos (
  id_beneficiario INT UNSIGNED NOT NULL PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  curp VARCHAR(18) NULL UNIQUE,
  fecha_nacimiento DATE NULL,
  CONSTRAINT fk_benf_ben FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios(id_beneficiario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE beneficiarios_morales (
  id_beneficiario INT UNSIGNED NOT NULL PRIMARY KEY,
  razon_social VARCHAR(200) NOT NULL,
  rfc VARCHAR(13) NULL UNIQUE,
  CONSTRAINT fk_benm_ben FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios(id_beneficiario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos_inventario (
  id_movimiento INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_inventario INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NULL,
  tipo_movimiento VARCHAR(20) NOT NULL COMMENT 'entrada | salida | ajuste',
  cantidad DECIMAL(12,2) NOT NULL,
  cantidad_anterior DECIMAL(12,2) NOT NULL DEFAULT 0,
  cantidad_posterior DECIMAL(12,2) NOT NULL DEFAULT 0,
  tipo_referencia VARCHAR(30) NULL COMMENT 'donacion | entrega | ajuste',
  id_referencia INT UNSIGNED NULL,
  motivo VARCHAR(255) NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_mov_inventario (id_inventario),
  CONSTRAINT fk_mov_inventario FOREIGN KEY (id_inventario) REFERENCES inventario(id_inventario),
  CONSTRAINT fk_mov_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_movi_tipo CHECK (tipo_movimiento IN ('entrada','salida','ajuste')),
  INDEX idx_mov_ref (tipo_referencia, id_referencia)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avances_campana (
  id_avance INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_campana INT UNSIGNED NOT NULL,
  id_usuario INT UNSIGNED NULL,
  descripcion TEXT NULL,
  cantidad_acopiada DECIMAL(12,2) NOT NULL DEFAULT 0,
  evidencia_url VARCHAR(255) NULL,
  fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_av_campana FOREIGN KEY (id_campana) REFERENCES campanas(id_campana) ON DELETE CASCADE,
  CONSTRAINT fk_av_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donadores_fisicos (
  id_donador INT UNSIGNED NOT NULL PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  apellido VARCHAR(100) NOT NULL,
  curp VARCHAR(18) NULL UNIQUE,
  fecha_nacimiento DATE NULL,
  CONSTRAINT fk_donf_don FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donadores_morales (
  id_donador INT UNSIGNED NOT NULL PRIMARY KEY,
  razon_social VARCHAR(200) NOT NULL,
  rfc VARCHAR(13) NULL UNIQUE,
  representante_legal VARCHAR(150) NULL,
  giro_comercial VARCHAR(150) NULL,
  CONSTRAINT fk_donm_don FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donadores_grupos (
  id_donador INT UNSIGNED NOT NULL PRIMARY KEY,
  nombre_grupo VARCHAR(150) NOT NULL,
  representante VARCHAR(150) NULL,
  CONSTRAINT fk_dong_don FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donador_insignias (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NOT NULL,
  id_insignia INT UNSIGNED NOT NULL,
  fecha_obtencion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario_asignador INT UNSIGNED NULL,
  UNIQUE KEY uq_don_ins (id_donador, id_insignia),
  CONSTRAINT fk_di_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE,
  CONSTRAINT fk_di_insignia FOREIGN KEY (id_insignia) REFERENCES insignias(id_insignia) ON DELETE CASCADE,
  CONSTRAINT fk_di_asignador FOREIGN KEY (id_usuario_asignador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donaciones (
  id_donacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NULL,
  id_campana INT UNSIGNED NULL,
  id_usuario_registrador INT UNSIGNED NULL,
  fecha_recepcion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado VARCHAR(20) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente | recibida | verificada | rechazada',
  evidencia_url VARCHAR(255) NULL,
  created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  id_punto INT UNSIGNED NOT NULL COMMENT 'Punto de acopio donde se recibio',
  motivo_rechazo VARCHAR(255) NULL,
  CONSTRAINT fk_dona_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE SET NULL,
  CONSTRAINT fk_dona_campana FOREIGN KEY (id_campana) REFERENCES campanas(id_campana) ON DELETE SET NULL,
  CONSTRAINT fk_dona_registrador FOREIGN KEY (id_usuario_registrador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  INDEX idx_dona_estado_fecha (estado, fecha_recepcion),
  CONSTRAINT fk_dona_punto FOREIGN KEY (id_punto) REFERENCES puntos_acopio(id_punto),
  CONSTRAINT chk_donacion_estado CHECK (estado IN ('pendiente','recibida','verificada','rechazada'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE reconocimientos (
  id_reconocimiento INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NULL,
  id_usuario INT UNSIGNED NULL,
  id_campana INT UNSIGNED NULL,
  tipo VARCHAR(50) NOT NULL,
  descripcion VARCHAR(255) NULL,
  folio VARCHAR(30) NULL UNIQUE COMMENT 'Folio oficial del diploma PDF (RF011A)',
  archivo_pdf_url VARCHAR(255) NULL,
  fecha_emision DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario_emisor INT UNSIGNED NULL,
  otorgado_por VARCHAR(150) NULL,
  nivel VARCHAR(20) NULL COMMENT 'Foto historica al emitir',
  total_aportaciones INT UNSIGNED NOT NULL DEFAULT 0,
  total_beneficiarios INT UNSIGNED NOT NULL DEFAULT 0,
  periodo VARCHAR(20) NULL,
  receptor_nombre VARCHAR(150) NULL COMMENT 'Solo para quien no tiene registro (ej. colaborador)',
  CONSTRAINT fk_recon_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE SET NULL,
  CONSTRAINT fk_recon_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_recon_campana FOREIGN KEY (id_campana) REFERENCES campanas(id_campana) ON DELETE SET NULL,
  CONSTRAINT fk_recon_emisor FOREIGN KEY (id_usuario_emisor) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE penalizaciones_asistencia (
  id_penalizacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  id_actividad INT UNSIGNED NOT NULL,
  tipo VARCHAR(30) NOT NULL COMMENT 'retardo | inasistencia_injustificada',
  puntos_descontados INT UNSIGNED NOT NULL DEFAULT 0,
  motivo VARCHAR(255) NULL,
  id_usuario_registra INT UNSIGNED NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  anulada TINYINT(1) NOT NULL DEFAULT 0,
  UNIQUE KEY uq_pen_vol_act (id_voluntario, id_actividad),
  CONSTRAINT fk_pen_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_pen_actividad FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE CASCADE,
  CONSTRAINT fk_pen_usuario FOREIGN KEY (id_usuario_registra) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_pen_tipo CHECK (tipo IN ('retardo','inasistencia_injustificada'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE actividad_inscripciones (
  id_inscripcion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_actividad INT UNSIGNED NOT NULL,
  id_voluntario INT UNSIGNED NOT NULL,
  estado VARCHAR(15) NOT NULL DEFAULT 'inscrito' COMMENT 'inscrito | cancelado',
  fecha_inscripcion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_insc_act_vol (id_actividad, id_voluntario),
  INDEX idx_insc_vol (id_voluntario, estado),
  CONSTRAINT fk_insc_actividad FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE CASCADE,
  CONSTRAINT fk_insc_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT chk_insc_estado CHECK (estado IN ('inscrito','cancelado'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE beneficiarios_grupos (
  id_beneficiario INT UNSIGNED NOT NULL PRIMARY KEY,
  nombre_grupo VARCHAR(150) NOT NULL,
  representante VARCHAR(150) NULL,
  CONSTRAINT fk_beng_ben FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios(id_beneficiario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE invitaciones (
  id_invitacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NOT NULL,
  token_hash CHAR(64) NOT NULL,
  enviado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expira_en DATETIME NOT NULL,
  usado_en DATETIME NULL,
  id_usuario_emisor INT UNSIGNED NULL,
  UNIQUE KEY uq_invitacion_token (token_hash),
  CONSTRAINT chk_invitacion_fechas CHECK (expira_en > enviado_en),
  CONSTRAINT fk_inv_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE,
  CONSTRAINT fk_inv_emisor FOREIGN KEY (id_usuario_emisor) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE permisos_tutor (
  id_permiso_tutor INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  archivo_ruta VARCHAR(255) NOT NULL COMMENT 'PDF en almacenamiento privado (max 4 MB)',
  estado VARCHAR(12) NOT NULL DEFAULT 'enviado',
  motivo_rechazo VARCHAR(255) NULL,
  subido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario_revisor INT UNSIGNED NULL,
  revisado_en DATETIME NULL,
  CONSTRAINT chk_permiso_estado CHECK (estado IN ('enviado','aprobado','rechazado')),
  CONSTRAINT chk_permiso_motivo CHECK (estado <> 'rechazado' OR motivo_rechazo IS NOT NULL),
  CONSTRAINT fk_perm_vol FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_perm_revisor FOREIGN KEY (id_usuario_revisor) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE avisos_donacion (
  id_aviso INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NOT NULL,
  id_categoria INT UNSIGNED NOT NULL,
  id_punto INT UNSIGNED NOT NULL,
  cantidad_aproximada VARCHAR(60) NOT NULL,
  fecha_estimada DATE NOT NULL,
  detalle VARCHAR(255) NULL,
  estado VARCHAR(12) NOT NULL DEFAULT 'pendiente',
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT chk_aviso_estado CHECK (estado IN ('pendiente','cancelado','recibido')),
  CONSTRAINT fk_avd_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE,
  CONSTRAINT fk_avd_categoria FOREIGN KEY (id_categoria) REFERENCES categorias_bien(id_categoria),
  CONSTRAINT fk_avd_punto FOREIGN KEY (id_punto) REFERENCES puntos_acopio(id_punto)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anuncio_opciones (
  id_opcion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_anuncio INT UNSIGNED NOT NULL,
  texto VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_opcion_texto (id_anuncio, texto),
  UNIQUE KEY uq_opcion_anuncio (id_anuncio, id_opcion),
  CONSTRAINT fk_opc_anuncio FOREIGN KEY (id_anuncio) REFERENCES anuncios(id_anuncio) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anuncio_respuestas (
  id_anuncio INT UNSIGNED NOT NULL,
  id_voluntario INT UNSIGNED NOT NULL,
  texto_libre VARCHAR(80) NULL,
  respondido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id_anuncio, id_voluntario),
  CONSTRAINT fk_res_anuncio FOREIGN KEY (id_anuncio) REFERENCES anuncios(id_anuncio) ON DELETE CASCADE,
  CONSTRAINT fk_res_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anuncio_lecturas (
  id_anuncio INT UNSIGNED NOT NULL,
  id_voluntario INT UNSIGNED NOT NULL,
  leido_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id_anuncio, id_voluntario),
  CONSTRAINT fk_lec_anuncio FOREIGN KEY (id_anuncio) REFERENCES anuncios(id_anuncio) ON DELETE CASCADE,
  CONSTRAINT fk_lec_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE movimientos_puntos (
  id_movimiento_puntos INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  tipo VARCHAR(20) NOT NULL COMMENT 'asistencia | canje | penalizacion | ajuste',
  puntos_canjeables INT NOT NULL DEFAULT 0 COMMENT 'Cambio en Bolsa 1 (puede ser negativo)',
  puntos_campamento INT NOT NULL DEFAULT 0 COMMENT 'Cambio en Bolsa 2 (puede ser negativo)',
  id_actividad INT UNSIGNED NULL,
  id_canje INT UNSIGNED NULL,
  motivo VARCHAR(255) NULL,
  id_usuario INT UNSIGNED NULL,
  fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_mov_actividad (id_voluntario, id_actividad, tipo),
  INDEX idx_mov_voluntario (id_voluntario, fecha),
  CONSTRAINT fk_movp_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_movp_actividad FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad) ON DELETE SET NULL,
  CONSTRAINT fk_movp_canje FOREIGN KEY (id_canje) REFERENCES canjes_premios(id_canje) ON DELETE SET NULL,
  CONSTRAINT fk_movp_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_movp_tipo CHECK (tipo IN ('asistencia','canje','penalizacion','ajuste'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE donaciones_especie (
  id_donacion INT UNSIGNED NOT NULL PRIMARY KEY,
  id_tipo_bien INT UNSIGNED NOT NULL,
  descripcion VARCHAR(255) NULL,
  cantidad DECIMAL(12,2) NOT NULL,
  caduca DATE NULL,
  CONSTRAINT fk_de_donacion FOREIGN KEY (id_donacion) REFERENCES donaciones(id_donacion) ON DELETE CASCADE,
  CONSTRAINT fk_de_bien FOREIGN KEY (id_tipo_bien) REFERENCES tipos_bien(id_tipo_bien),
  CONSTRAINT chk_especie_cantidad CHECK (cantidad > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE entregas (
  id_entrega INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donacion INT UNSIGNED NOT NULL,
  id_beneficiario INT UNSIGNED NOT NULL,
  id_usuario_responsable INT UNSIGNED NULL,
  cantidad_entregada DECIMAL(12,2) NOT NULL,
  fecha_entrega DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado VARCHAR(20) NOT NULL DEFAULT 'programada' COMMENT 'programada | en_proceso | completada | cancelada',
  observaciones TEXT NULL,
  CONSTRAINT fk_ent_donacion FOREIGN KEY (id_donacion) REFERENCES donaciones(id_donacion),
  CONSTRAINT fk_ent_beneficiario FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios(id_beneficiario),
  CONSTRAINT fk_ent_responsable FOREIGN KEY (id_usuario_responsable) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_entrega_estado CHECK (estado IN ('programada','en_proceso','completada','cancelada')),
  CONSTRAINT chk_entrega_cantidad CHECK (cantidad_entregada > 0),
  INDEX idx_entregas_estado_fecha (estado, fecha_entrega)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE anuncio_respuesta_opciones (
  id_anuncio INT UNSIGNED NOT NULL,
  id_voluntario INT UNSIGNED NOT NULL,
  id_opcion INT UNSIGNED NOT NULL,
  PRIMARY KEY (id_anuncio, id_voluntario, id_opcion),
  CONSTRAINT fk_resop_respuesta FOREIGN KEY (id_anuncio, id_voluntario) REFERENCES anuncio_respuestas(id_anuncio, id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_resop_opcion FOREIGN KEY (id_anuncio, id_opcion) REFERENCES anuncio_opciones(id_anuncio, id_opcion) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE asignaciones_voluntario (
  id_asignacion INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_voluntario INT UNSIGNED NOT NULL,
  id_entrega INT UNSIGNED NOT NULL,
  id_usuario_asignador INT UNSIGNED NULL,
  fecha_asignacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_compromiso DATETIME NULL,
  estado VARCHAR(20) NOT NULL DEFAULT 'asignada' COMMENT 'asignada | aceptada | rechazada | completada | cancelada',
  observaciones_voluntario TEXT NULL,
  fecha_actualizacion DATETIME NULL,
  CONSTRAINT fk_asig_voluntario FOREIGN KEY (id_voluntario) REFERENCES voluntarios(id_voluntario) ON DELETE CASCADE,
  CONSTRAINT fk_asig_entrega FOREIGN KEY (id_entrega) REFERENCES entregas(id_entrega) ON DELETE CASCADE,
  CONSTRAINT fk_asig_asignador FOREIGN KEY (id_usuario_asignador) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT chk_asig_estado CHECK (estado IN ('asignada','aceptada','rechazada','completada','cancelada'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE fotos (
  id_foto INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  titulo VARCHAR(150) NOT NULL,
  id_entrega INT UNSIGNED NULL,
  id_actividad INT UNSIGNED NULL,
  archivo_ruta VARCHAR(255) NOT NULL,
  id_usuario_sube INT UNSIGNED NULL,
  subida_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado VARCHAR(12) NOT NULL DEFAULT 'por_revisar',
  id_usuario_revisor INT UNSIGNED NULL,
  revisado_en DATETIME NULL,
  sin_menores_confirmado TINYINT(1) NOT NULL DEFAULT 0,
  publicar_en_web TINYINT(1) NOT NULL DEFAULT 0,
  titulo_web VARCHAR(100) NULL,
  CONSTRAINT chk_foto_origen CHECK ((id_entrega IS NULL) <> (id_actividad IS NULL)),
  CONSTRAINT chk_foto_estado CHECK (estado IN ('por_revisar','aprobada','rechazada')),
  CONSTRAINT chk_foto_web CHECK (publicar_en_web = 0 OR (estado = 'aprobada' AND sin_menores_confirmado = 1 AND titulo_web IS NOT NULL)),
  CONSTRAINT fk_foto_entrega FOREIGN KEY (id_entrega) REFERENCES entregas(id_entrega),
  CONSTRAINT fk_foto_actividad FOREIGN KEY (id_actividad) REFERENCES actividades(id_actividad),
  CONSTRAINT fk_foto_sube FOREIGN KEY (id_usuario_sube) REFERENCES usuarios(id_usuario) ON DELETE SET NULL,
  CONSTRAINT fk_foto_revisor FOREIGN KEY (id_usuario_revisor) REFERENCES usuarios(id_usuario) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE agradecimientos (
  id_agradecimiento INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_donador INT UNSIGNED NOT NULL,
  id_foto INT UNSIGNED NULL,
  motivo VARCHAR(200) NOT NULL,
  creado_en DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  leido_en DATETIME NULL,
  UNIQUE KEY uq_agradecimiento (id_donador, id_foto),
  CONSTRAINT fk_agr_donador FOREIGN KEY (id_donador) REFERENCES donadores(id_donador) ON DELETE CASCADE,
  CONSTRAINT fk_agr_foto FOREIGN KEY (id_foto) REFERENCES fotos(id_foto) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
-- =====================================================================
-- JUVENTUD ISKALI - 02. Datos base (necesarios tambien en produccion)
-- Roles, permisos, catalogos y textos del sitio web.
-- =====================================================================
SET NAMES utf8mb4;
INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_19_000000_add_cantidad_disponible_to_inventario_table',1),(5,'2026_12_02_120000_add_mobile_fields_to_actividades_table',1),(6,'2026_12_02_142633_create_personal_access_tokens_table',1),(7,'2026_12_10_010000_add_dashboard_performance_indexes',1),(8,'2026_12_17_152145_ajustar_cms_para_landing_final',1);
INSERT INTO `roles` (`id_rol`, `nombre`, `slug`, `descripcion`, `nivel_jerarquico`, `plataforma_acceso`, `activo`) VALUES (1,'SuperAdmin / Sistemas','superadmin','Control tecnico: usuarios, RBAC, respaldos y bitacora',1,'WEB',1),(2,'Directiva (Presidenta/Vicepresidenta)','directiva','Aprobacion de voluntarios, CMS, reportes y supervision en campo',2,'WEB_APP',1),(3,'Tesoreria / Almacen','tesoreria','Donaciones en especie, inventario, beneficiarios, entregas y donadores',3,'WEB',1),(4,'Coordinador Operativo','coordinador','Planning, pase de lista QR/PIN y evidencias en campo',4,'WEB_APP',1),(5,'Voluntario / Practicante','voluntario','Credencial QR, Doble Bolsa de puntos y actividades',5,'APP_WEB',1),(6,'Donador / Mecenas','donador','Portal de mecenazgo: historial en especie y diplomas',6,'WEB',1);
INSERT INTO `permisos` (`id_permiso`, `slug`, `modulo`, `descripcion`) VALUES (1,'users.view','Usuarios','Ver listado de usuarios'),(2,'users.view_zone','Usuarios','Ver voluntarios de su sede asignada'),(3,'users.create','Usuarios','Crear nuevos usuarios'),(4,'users.approve','Usuarios','Aprobar registros de voluntarios (PENDIENTE -> ACTIVO)'),(5,'users.block','Usuarios','Bloquear, desbloquear o desactivar usuarios'),(6,'roles.manage','Sistema','Administrar roles y permisos (RBAC)'),(7,'donations.create','Donaciones','Registrar entradas de donaciones en especie'),(8,'donations.view_own','Donaciones','Consultar el historial de sus propias aportaciones'),(9,'donors.manage','Donadores','Gestionar el padron de donadores fisicos y morales'),(10,'certificates.download','Donadores','Descargar sus propios diplomas PDF con folio'),(11,'inventory.view','Inventario','Consultar existencias de alimentos, ropa, medicinas y utiles'),(12,'inventory.adjust','Inventario','Registrar ajustes de stock (mermas, caducidades, reingresos)'),(13,'beneficiaries.manage','Beneficiarios','Gestion del padron de beneficiarios (CURP/ID)'),(14,'deliveries.create','Entregas','Registrar salida de apoyos con descuento de stock'),(15,'deliveries.view','Entregas','Consultar apoyos asignados y adjuntar evidencia'),(16,'campaigns.manage','Campanas','Gestionar campanas de acopio en especie'),(17,'events.create','Planning','Crear actividades en Planning (5 a 20 pts)'),(18,'events.edit','Planning','Modificar o cancelar jornadas programadas'),(19,'events.subscribe','Voluntarios','Inscribirse a convocatorias regionales'),(20,'attendance.scan','PaseLista','Escanear QR o ingresar PIN de 6 digitos'),(21,'evidence.upload','Evidencias','Subir fotografias de jornadas en modo offline/online'),(22,'qr.generate','Voluntarios','Generar credencial digital dinamica QR'),(23,'points.view','Voluntarios','Consultar saldo en Doble Bolsa de Puntos'),(24,'points.redeem','Voluntarios','Solicitar canje de productos del catalogo merch'),(25,'penalties.manage','Gamificacion','Aplicar penalizaciones y ajustes de puntos'),(26,'rewards.manage','Gamificacion','Administrar catalogo de premios y aprobar canjes'),(27,'notifications.send','Notificaciones','Enviar notificaciones y avisos'),(28,'cms.manage','CMS','Administrar la Landing Page'),(29,'reports.generate','Reportes','Generar reportes consolidados en PDF'),(30,'backups.manage','Sistema','Gestionar respaldos y politica RN-BD-02'),(31,'audit.view','Sistema','Consultar la bitacora de seguridad'),(32,'dashboard.view','Dashboard','Ver el panel principal del sistema web'),(33,'camps.manage','Campamentos','Crear campamentos y consultar voluntarios que califican'),(34,'rewards.deliver','Gamificacion','Marcar premios como entregados (almacen de merch)'),(35,'volunteers.manage','Voluntariado','Registrar y editar voluntarios');
INSERT INTO `niveles_gamificacion` (`id_nivel`, `nombre`, `puntos_minimos`, `puntos_maximos`, `descripcion`, `imagen_url`) VALUES (1,'Bronce',0,99,'Nivel inicial de mecenazgo',NULL),(2,'Plata',100,499,'Aportaciones constantes',NULL),(3,'Oro',500,999,'Aportaciones destacadas',NULL),(4,'Diamante',1000,NULL,'Maximo nivel de mecenazgo',NULL);
INSERT INTO `insignias` (`id_insignia`, `nombre`, `descripcion`, `puntos_otorgados`, `imagen_url`, `activa`) VALUES (1,'Primera donacion','Registro de su primera aportacion en especie',20,NULL,1),(2,'Aliado constante','Tres aportaciones verificadas',50,NULL,1);
INSERT INTO `tipos_referencia_notif` (`id_tipo_ref`, `nombre`, `descripcion`) VALUES (1,'donadores','Avisos ligados a donadores'),(2,'beneficiarios','Avisos ligados a beneficiarios'),(3,'campanas','Avisos ligados a campanas');
INSERT INTO `cms_ajustes` (`clave`, `valor`, `grupo`, `updated_at`) VALUES ('aviso_privacidad','Aviso de privacidad por redactar. Define aqui como el colectivo trata los datos personales conforme a la LFPDPPP.','legal','2026-12-27 03:43:32'),('contacto_correo','','contacto','2026-12-27 03:43:32'),('contacto_direccion','','contacto','2026-12-27 03:43:32'),('contacto_horario','Lunes a viernes de 9:00 a 18:00 h','contacto','2026-12-27 03:43:32'),('contacto_whatsapp','','contacto','2026-12-27 03:43:32'),('efectos_activo','1','decoracion','2026-12-27 03:43:32'),('efectos_estacion','auto','decoracion','2026-12-27 03:43:32'),('hero_texto','Colectivo juvenil de servicio y cuidado del ambiente en San Martin Texmelucan y Tlaxcala.','portada','2026-12-27 03:43:32'),('mostrar_cifras','1','general','2026-12-27 03:43:32'),('nosotros_texto','Desarrollamos actividades de servicio a favor de la sociedad y de proteccion ambiental, en San Martin Texmelucan y Tlaxcala.','nosotros','2026-12-27 03:43:32'),('red_facebook','','contacto','2026-12-27 03:43:32'),('red_instagram','https://www.instagram.com/juventud_iskali','contacto','2026-12-27 03:43:32'),('red_tiktok','','contacto','2026-12-27 03:43:32'),('sitio_descripcion','Jovenes que acompanan sin invadir ni juzgar, cuidan el medio ambiente y llevan apoyo en especie a familias de San Martin Texmelucan y Tlaxcala.','general','2026-12-27 03:43:32'),('sitio_titulo','Colectivo Juventud Iskali','general','2026-12-27 03:43:32'),('whatsapp_mensaje','Hola, quiero mas informacion sobre Juventud Iskali','contacto','2026-12-27 03:43:32');
INSERT INTO `cms_ejes` (`id_eje`, `clave`, `nombre`, `descripcion`, `proyectos`, `imagen`, `alt`, `orden`, `activo`, `created_at`, `updated_at`) VALUES (1,'equidad','Equidad y grupos vulnerados','Acompañamos a personas y familias en situación vulnerable, con respeto y sin juzgar.','Un juguete, una sonrisa\nManos amigas (donación de ropa)\nRopa a centros de rehabilitación\nAsesoramiento y enlace con albergue\nVisitas a hospitales\nAcompañamiento a adultos mayores\nDonación de despensas y kits','img/landing/imagen-prueba.jpg','Imagen representativa de Juventud Iskali',1,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,'ambiente','Medio ambiente','Cuidamos el entorno con acciones concretas y educación ambiental.','Una tapita, un granito de arena\nReforestaciones\nLimpieza de calles\nTaller de huertos y reciclaje\nRecolecta de colillas\nFeria ecológica\nTrueque de libros\nRe-Vístete\nSueños sostenibles','img/landing/imagen-prueba.jpg','Imagen representativa de Juventud Iskali',2,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(3,'inclusion','Inclusión','Abrimos espacios donde todas las personas participan: lengua de señas, braille y arte.','Concierto inclusivo\nCafé para todos\nTalleres de braille y LSM\nNotas que levantan\nMurales conscientes','img/landing/imagen-prueba.jpg','Imagen representativa de Juventud Iskali',3,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(4,'formacion','Formación juvenil','Formamos jóvenes líderes que se escuchan, se cuidan y actúan.','Hablemos de salud mental\nPláticas «Carta al planeta»\nFormación de liderazgo\nEspacios para la expresión juvenil\nDinámicas de integración y aprendizaje','img/landing/imagen-prueba.jpg','Imagen representativa de Juventud Iskali',4,1,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `cms_hitos` (`id_hito`, `anio`, `titulo`, `texto`, `imagen`, `alt`, `activo`, `created_at`, `updated_at`) VALUES (1,2021,'Actividades de 2021','Texto por completar desde el panel de Sitio web.',NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,2022,'Actividades de 2022','Texto por completar desde el panel de Sitio web.',NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(3,2023,'Actividades de 2023','Texto por completar desde el panel de Sitio web.',NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(4,2024,'Actividades de 2024','Texto por completar desde el panel de Sitio web.',NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(5,2025,'Actividades de 2025','Texto por completar desde el panel de Sitio web.',NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `puntos_acopio` (`id_punto`, `sede`, `nombre`, `direccion`, `referencia`, `telefono`, `horario`, `insumos_prioritarios`, `maps_url`, `orden`, `activo`, `created_at`, `updated_at`, `tipo`, `colaborador`) VALUES (1,'san_martin','Punto de acopio San Martin Texmelucan','Direccion por completar','Referencia por completar',NULL,'Horario por confirmar','Arroz, frijol, aceite, leche en polvo',NULL,1,1,'2026-12-27 03:43:32','2026-12-27 03:43:32','propio',NULL),(2,'tlaxcala','Punto de acopio Tlaxcala','Direccion por completar','Referencia por completar',NULL,'Horario por confirmar','Ropa limpia, utiles escolares',NULL,2,1,'2026-12-27 03:43:32','2026-12-27 03:43:32','propio',NULL);
INSERT INTO `cms_aliados` (`id_aliado`, `nombre`, `logo`, `url`, `tipo`, `nivel`, `orden`, `activo`, `created_at`, `updated_at`) VALUES (1,'Creativa Colectiva','img/Colaborador1_CreativaColectiva.jpeg',NULL,'aliado',NULL,1,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,'Alebrijes','img/Colaborador2_Alebrijes.jpeg',NULL,'aliado',NULL,2,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(3,'De Regil','img/Colaborador3_deRegil.jpeg',NULL,'aliado',NULL,3,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(4,'Brilliant English','img/Colaborador4_brillantEnglish.jpeg',NULL,'aliado',NULL,4,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(5,'DIVM','img/Colaborador5_DIVM.jpeg',NULL,'aliado',NULL,5,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(6,'Fit Body','img/Colaborador6_fitBody.jpeg',NULL,'aliado',NULL,6,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(7,'Pizzas Nico','img/Colaborador7_PizzasNico.jpeg',NULL,'aliado',NULL,7,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(8,'Venta D Productos','img/Colaborador8_VentaDProductos.jpeg',NULL,'aliado',NULL,8,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(9,'Juventud 2000','img/Colaborador9_juventud2000.jpeg',NULL,'aliado',NULL,9,1,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(10,'Papeleria Nery','img/Colaborador10_papeleriaNery.jpeg',NULL,'aliado',NULL,10,1,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `categorias_bien` (`id_categoria`, `nombre`) VALUES (1,'Alimentos'),(4,'Ãštiles'),(3,'Medicamentos'),(2,'Ropa');
INSERT INTO `rol_permiso` (`id_rol`, `id_permiso`) VALUES (1,1),(2,1),(1,2),(4,2),(1,3),(1,4),(2,4),(1,5),(2,5),(1,6),(1,7),(3,7),(1,8),(6,8),(1,9),(3,9),(1,10),(6,10),(1,11),(2,11),(3,11),(4,11),(1,12),(3,12),(1,13),(3,13),(1,14),(3,14),(1,15),(2,15),(3,15),(4,15),(1,16),(2,16),(4,16),(1,17),(2,17),(4,17),(1,18),(2,18),(4,18),(1,19),(5,19),(1,20),(2,20),(4,20),(1,21),(2,21),(4,21),(1,22),(5,22),(1,23),(5,23),(1,24),(5,24),(1,25),(2,25),(4,25),(1,26),(2,26),(1,27),(2,27),(4,27),(1,28),(2,28),(1,29),(2,29),(3,29),(1,30),(1,31),(1,32),(2,32),(3,32),(4,32),(1,33),(2,33),(1,34),(2,34),(3,34),(1,35),(2,35);
INSERT INTO `tipos_bien` (`id_tipo_bien`, `nombre`, `unidad_medida`, `descripcion`, `activo`, `id_categoria`) VALUES (1,'Arroz','kg','Alimento no perecedero',1,1),(2,'Playeras','pieza','Ropa en buen estado',1,2),(3,'Zapatos','par','Calzado en buen estado',1,2),(4,'Medicamentos','caja','Medicamentos no caducados',1,3),(5,'Despensas','pieza','Despensas armadas',1,1),(6,'Utiles escolares','kit','Kits de material escolar',1,4);
INSERT INTO `cms_banners` (`id_banner`, `titulo`, `texto`, `imagen`, `alt`, `boton_texto`, `boton_url`, `orden`, `activo`, `visible_desde`, `visible_hasta`, `id_usuario`, `created_at`, `updated_at`) VALUES (1,'Convocatoria de voluntariado abierta','Registra tu cuenta y entra a la lista de espera de la siguiente convocatoria.',NULL,NULL,'Crear cuenta','/registro?tipo=voluntario',1,0,NULL,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `cms_publicaciones` (`id_publicacion`, `titulo`, `descripcion`, `imagen`, `alt`, `categoria`, `fecha_jornada`, `sin_menores_confirmado`, `destacado`, `activo`, `id_usuario`, `created_at`, `updated_at`) VALUES (1,'Reforestacion comunitaria','Jornada de reforestacion con voluntarios de San Martin Texmelucan.','img/actividades_2025.png','Voluntarios plantando arboles','ambiental','2025-10-12',1,1,1,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,'Entrega de despensas','Entrega de despensas a familias de Tlaxcala.','img/actividades_2024.png','Entrega de despensas','social','2024-12-14',1,0,1,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32');
-- =====================================================================
-- JUVENTUD ISKALI - 03. Datos de PRUEBA (no importar en produccion)
-- Todas las cuentas usan la contrasena: Iskali2026!
-- =====================================================================
SET NAMES utf8mb4;
INSERT INTO `cat_premios` (`id_premio`, `nombre`, `descripcion`, `costo_puntos`, `stock`, `imagen_url`, `activo`, `created_at`) VALUES (1,'Playera Iskali','Playera oficial del colectivo',20,29,NULL,1,'2026-12-27 03:43:32'),(2,'Termo Iskali','Termo con logotipo del colectivo',35,19,NULL,1,'2026-12-27 03:43:32');
INSERT INTO `comunidades` (`id_comunidad`, `nombre`, `municipio`, `estado`) VALUES (2,'Centro','Tlaxcala','Tlaxcala'),(1,'Santa Rosa de Viterbo','San Martin Texmelucan','Puebla');
INSERT INTO `usuarios` (`id_usuario`, `id_rol`, `nombre`, `apellido`, `email`, `contrasena_hash`, `estatus`, `sede`, `intentos_fallidos`, `fecha_bloqueo_temporal`, `ultimo_acceso`, `created_at`, `updated_at`, `foto_url`, `email_verificado_en`, `acepto_privacidad_en`) VALUES (1,1,'Sistemas','Uno','superadmin1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(2,1,'Sistemas','Dos','superadmin2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(3,2,'Presidenta','Prueba','directiva1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(4,2,'Vicepresidenta','Prueba','directiva2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(5,3,'Tesorera','Prueba','tesoreria1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(6,3,'Almacenista','Prueba','tesoreria2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(7,4,'Coordinador','Texmelucan','coordinador1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO','san_martin',0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(8,4,'Coordinadora','Tlaxcala','coordinador2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO','tlaxcala',0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(9,5,'Voluntario','Activo','voluntario1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(10,5,'Voluntaria','Pendiente','voluntario2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','PENDIENTE',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(11,6,'Donadora','Persona','donador1@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL),(12,6,'Donador','Persona','donador2@iskali.test','$2y$12$bFz4VZoxt.nT8PIvr4rm0e8RHro4o0TT7DTmJ8BTm8rAsh4EkSE5G','ACTIVO',NULL,0,NULL,NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL,NULL);
INSERT INTO `historial_accesos` (`id_acceso`, `id_usuario`, `tipo_accion`, `fecha_hora`, `ip_address`, `user_agent`, `exitoso`) VALUES (1,1,'login','2026-12-27 03:43:32','127.0.0.1','Mozilla/5.0 (prueba)',1),(2,10,'fallo_login','2026-12-27 03:43:32','127.0.0.1','Mozilla/5.0 (prueba)',0);
INSERT INTO `recuperacion_contrasena` (`id_recuperacion`, `id_usuario`, `token`, `fecha_solicitud`, `fecha_expiracion`, `usado`, `proposito`, `intentos`) VALUES (1,9,'token-prueba-activo-0001','2026-12-27 03:43:32','2026-12-26 08:29:26',0,'recuperar',0),(2,11,'token-prueba-usado-0002','2026-12-27 03:43:32','2026-12-26 08:29:26',1,'recuperar',0);
INSERT INTO `voluntarios` (`id_voluntario`, `id_usuario`, `telefono_contacto`, `fecha_nacimiento`, `zona_asignada`, `disponibilidad`, `activo`, `fecha_ingreso`, `notas`, `created_at`, `updated_at`, `tutor_nombre`, `tutor_telefono`) VALUES (1,9,'2481000001','2003-05-14','san_martin','fines_semana',1,'2026-09-01','Voluntario de prueba activo','2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL),(2,10,'2481000002','2004-11-20','tlaxcala','bajo_demanda',1,'2026-11-10','Voluntaria de prueba con registro pendiente','2026-12-27 03:43:32','2026-12-27 03:43:32',NULL,NULL);
INSERT INTO `actividades` (`id_actividad`, `titulo`, `descripcion`, `fecha_inicio`, `fecha_fin`, `zona`, `estado`, `publicar_en_web`, `puntos`, `id_responsable`, `creado_en`, `tipo`, `lugar`, `cupo`, `que_llevar`) VALUES (1,'Reforestacion comunitaria','Jornada de reforestacion en San Martin Texmelucan','2026-12-05 09:00:00','2026-12-05 14:00:00','san_martin','planeada',0,10,7,'2026-12-27 03:43:32','Otro',NULL,24,NULL),(2,'Donacion de despensas','Entrega de despensas en Tlaxcala','2026-12-12 10:00:00','2026-12-12 15:00:00','tlaxcala','planeada',0,15,8,'2026-12-27 03:43:32','Otro',NULL,24,NULL);
INSERT INTO `beneficiarios` (`id_beneficiario`, `tipo_persona`, `id_comunidad`, `direccion`, `telefono`, `estado`, `notas`, `id_usuario_registrador`, `created_at`, `updated_at`) VALUES (1,'fisica',1,'Calle Reforma 10','2481111111','activo','Prueba persona fisica 1',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,'fisica',2,'Av. Juarez 25','2461111111','activo','Prueba persona fisica 2',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(3,'moral',1,'Calle Hidalgo 5','2481222222','activo','Prueba organizacion 1',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(4,'moral',2,'Calle Morelos 18','2461222222','activo','Prueba organizacion 2',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(5,'fisica',1,'Calle Allende 7','2481444441','activo','Ejemplo dashboard',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(6,'fisica',2,'Calle Lerdo 12','2461444442','en_espera','Ejemplo dashboard',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(7,'fisica',1,'Calle Victoria 3','2481444443','en_espera','Ejemplo dashboard',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(8,'fisica',2,'Calle Zaragoza 9','2461444444','inactivo','Ejemplo dashboard',5,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(9,'moral',1,'Av. Mexico 100','2481444445','activo','Ejemplo dashboard',5,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `inventario` (`id_inventario`, `id_tipo_bien`, `cantidad_total_recibida`, `cantidad_total_entregada`, `ultima_actualizacion`, `id_usuario_actualizador`) VALUES (1,1,130.00,35.00,'2026-12-27 03:43:32',5),(2,5,120.00,60.00,'2026-12-27 03:43:32',5),(3,2,90.00,20.00,'2026-12-27 03:43:32',5),(4,3,25.00,0.00,'2026-12-27 03:43:32',5),(5,4,40.00,0.00,'2026-12-27 03:43:32',5),(6,6,0.00,0.00,'2026-12-27 03:43:32',5);
INSERT INTO `campanas` (`id_campana`, `id_usuario_creador`, `nombre`, `descripcion`, `tipo_meta`, `meta_cantidad`, `fecha_inicio`, `fecha_cierre`, `estado`, `imagen_url`, `created_at`, `updated_at`) VALUES (1,3,'Acopio de alimentos 2026','Campana de acopio de alimentos no perecederos','especie',500.00,'2026-11-01','2026-12-31','activa',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(2,7,'Re-Vistete','Campana de acopio de ropa y calzado','especie',200.00,'2026-11-01','2026-12-15','activa',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(3,3,'Medicina para todos','Acopio de medicamentos y material de primeros auxilios','especie',100.00,'2026-05-01','2026-12-31','activa',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32'),(4,7,'Utiles escolares 2026','Acopio de kits escolares para el ciclo','especie',80.00,'2026-08-15','2026-12-20','activa',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32');
INSERT INTO `donadores` (`id_donador`, `id_usuario`, `tipo_donante`, `puntos_acumulados`, `email`, `telefono`, `activo`, `created_at`, `updated_at`, `nombre_cambiado_en`) VALUES (1,11,'persona',50,'donador1@iskali.test','2481333331',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(2,12,'persona',150,'donador2@iskali.test','2481333332',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(3,NULL,'organizacion',600,'contacto@panaderia.test','2481333333',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(4,NULL,'organizacion',1200,'contacto@distribuidora.test','2481333334',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(5,NULL,'grupo',20,'grupo1@iskali.test','2481333335',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(6,NULL,'grupo',90,'grupo2@iskali.test','2481333336',1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL),(7,NULL,'anonimo',0,NULL,NULL,1,'2026-12-27 03:43:32','2026-12-27 03:43:32',NULL);
INSERT INTO `notificaciones` (`id_notificacion`, `id_usuario`, `destinatario_email`, `tipo`, `canal`, `asunto`, `mensaje`, `enviado_email`, `leida`, `id_referencia`, `id_tipo_referencia`, `fecha_envio`, `nivel`, `enlace`) VALUES (1,3,'directiva1@iskali.test','sistema','web','Nuevo registro de voluntario','Hay un registro de voluntario pendiente de aprobacion.',0,0,10,NULL,'2026-12-27 03:43:32','media',NULL),(2,11,'donador1@iskali.test','sistema','web','Donacion verificada','Tu donacion de arroz fue verificada. Gracias.',0,0,1,1,'2026-12-27 03:43:32','media',NULL);
INSERT INTO `respaldos` (`id`, `tipo_operacion`, `nombre_archivo`, `formato`, `nombre_bd`, `tamanio_bytes`, `usuario_id`, `fechayhora`, `observaciones`, `periodicidad`, `estado`, `cifrado`, `sha256`, `copia_externa`, `restauracion_probada_en`) VALUES (1,'EXPORTACION','respaldo_prueba_1.zip','ZIP','iskali',20480,1,'2026-12-27 03:43:32','Respaldo de prueba 1','manual','correcto',0,NULL,0,NULL),(2,'EXPORTACION','respaldo_prueba_2.zip','ZIP','iskali',21504,1,'2026-12-27 03:43:32','Respaldo de prueba 2','manual','correcto',0,NULL,0,NULL);
INSERT INTO `campamentos` (`id_campamento`, `nombre`, `descripcion`, `fecha_inicio`, `fecha_fin`, `zona`, `cupo`, `umbral_puntos`, `estado`, `id_usuario_creador`, `created_at`) VALUES (1,'Campamento formativo San Martin','Campamento de formacion y convivencia para voluntarios','2027-01-24','2027-01-26','san_martin',30,100,'abierto',3,'2026-12-27 03:43:32'),(2,'Convivencia formativa Tlaxcala','Convivencia de liderazgo y trabajo en equipo','2027-02-14','2027-02-15','tlaxcala',25,150,'abierto',3,'2026-12-27 03:43:32');
INSERT INTO `asistencia_voluntarios` (`id_asistencia`, `id_voluntario`, `id_actividad`, `fecha_hora`, `metodo`, `presente`, `token_qr`, `observaciones`, `pin`, `token_expira_en`) VALUES (1,1,1,'2026-12-27 03:43:32','qr',1,'QR-PRUEBA-0001','Llego puntual',NULL,NULL),(2,2,1,'2026-12-27 03:43:32','manual',1,NULL,'Registrada con PIN de 6 digitos',NULL,NULL);
INSERT INTO `bolsa_voluntario` (`id_bolsa`, `id_voluntario`, `puntos_canjeables`, `puntos_campamento`, `faltas_injustificadas`, `campamento_bloqueado`, `updated_at`) VALUES (1,1,0,115,1,0,'2026-12-27 03:43:32'),(2,2,8,8,0,0,'2026-12-27 03:43:32');
INSERT INTO `canjes_premios` (`id_canje`, `id_voluntario`, `id_premio`, `puntos_usados`, `estado`, `fecha_solicitud`, `fecha_entrega`, `id_usuario_registra`, `observaciones`) VALUES (1,1,1,20,'entregado','2026-12-27 03:43:32','2026-11-10 12:00:00',3,'Entrega en jornada'),(2,1,2,35,'pendiente','2026-12-27 03:43:32',NULL,3,'Pendiente de entrega');
INSERT INTO `beneficiarios_fisicos` (`id_beneficiario`, `nombre`, `apellido`, `curp`, `fecha_nacimiento`) VALUES (1,'Maria','Lopez Perez','LOPM850720MPLPRR05','1985-07-20'),(2,'Juan','Garcia Hernandez','GAHJ740315HTLRRN09','1974-03-15'),(5,'Lucia','Ramirez Soto','RASL831105MPLMTC02','1983-11-05'),(6,'Pedro','Cruz Mendoza','CUMP970214HTLRND06','1997-02-14'),(7,'Ana','Flores Vega','FOVA610830MPLLGN03','1961-08-30'),(8,'Jose','Mora Diaz','MODJ780422HTLRZS07','1978-04-22');
INSERT INTO `beneficiarios_morales` (`id_beneficiario`, `razon_social`, `rfc`) VALUES (3,'Casa Hogar Esperanza A.C.','CHE101010AB1'),(4,'Comedor Comunitario Tlaxcala A.C.','CCT151515XY2'),(9,'Albergue San Jose A.C.','ASJ080808QR5');
INSERT INTO `movimientos_inventario` (`id_movimiento`, `id_inventario`, `id_usuario`, `tipo_movimiento`, `cantidad`, `cantidad_anterior`, `cantidad_posterior`, `tipo_referencia`, `id_referencia`, `motivo`, `fecha`) VALUES (1,1,5,'entrada',50.00,0.00,50.00,'donacion',1,'Donacion verificada','2026-12-27 03:43:32'),(2,1,5,'entrada',80.00,50.00,130.00,'donacion',3,'Donacion verificada','2026-12-27 03:43:32'),(3,3,5,'entrada',30.00,0.00,30.00,'donacion',2,'Donacion verificada','2026-12-27 03:43:32'),(4,3,5,'entrada',60.00,30.00,90.00,'donacion',5,'Donacion verificada','2026-12-27 03:43:32'),(5,4,5,'entrada',25.00,0.00,25.00,'donacion',4,'Donacion verificada','2026-12-27 03:43:32'),(6,5,5,'entrada',40.00,0.00,40.00,'donacion',6,'Donacion verificada','2026-12-27 03:43:32'),(7,2,5,'entrada',120.00,0.00,120.00,'donacion',7,'Donacion verificada','2026-12-27 03:43:32'),(8,1,5,'salida',10.00,130.00,120.00,'entrega',1,'Entrega completada','2026-12-27 03:43:32'),(9,1,5,'salida',25.00,120.00,95.00,'entrega',3,'Entrega completada','2026-12-27 03:43:32'),(10,3,5,'salida',20.00,90.00,70.00,'entrega',4,'Entrega completada','2026-12-27 03:43:32'),(11,2,5,'salida',60.00,120.00,60.00,'entrega',5,'Entrega completada','2026-12-27 03:43:32');
INSERT INTO `avances_campana` (`id_avance`, `id_campana`, `id_usuario`, `descripcion`, `cantidad_acopiada`, `evidencia_url`, `fecha_registro`) VALUES (1,1,3,'Primer corte de acopio',50.00,NULL,'2026-12-27 03:43:32'),(2,2,7,'Primer corte de acopio',30.00,NULL,'2026-12-27 03:43:32');
INSERT INTO `donadores_fisicos` (`id_donador`, `nombre`, `apellido`, `curp`, `fecha_nacimiento`) VALUES (1,'Rosa','Sanchez Garcia','SAGR920505MPLNRS01','1992-05-05'),(2,'Mario','Torres Lopez','TOLM880930HPLRRR04','1988-09-30');
INSERT INTO `donadores_morales` (`id_donador`, `razon_social`, `rfc`, `representante_legal`, `giro_comercial`) VALUES (3,'Panaderia La Espiga S.A. de C.V.','PLE090909KL3','Carlos Mendez','Alimentos'),(4,'Distribuidora del Valle S.A. de C.V.','DDV121212MN4','Laura Ramirez','Abarrotes');
INSERT INTO `donadores_grupos` (`id_donador`, `nombre_grupo`, `representante`) VALUES (5,'Grupo Juvenil Parroquial','Ana Flores'),(6,'Colectivo Vecinal Centro','Pedro Cruz');
INSERT INTO `donador_insignias` (`id`, `id_donador`, `id_insignia`, `fecha_obtencion`, `id_usuario_asignador`) VALUES (1,1,1,'2026-12-27 03:43:32',3),(2,3,2,'2026-12-27 03:43:32',3);
INSERT INTO `donaciones` (`id_donacion`, `id_donador`, `id_campana`, `id_usuario_registrador`, `fecha_recepcion`, `estado`, `evidencia_url`, `created_at`, `updated_at`, `id_punto`, `motivo_rechazo`) VALUES (1,1,1,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(2,3,2,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(3,2,1,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(4,4,1,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(5,3,2,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(6,5,3,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(7,6,1,5,'2026-12-27 03:43:32','verificada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(8,1,4,5,'2026-12-27 03:43:32','recibida',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(9,2,2,5,'2026-12-27 03:43:32','recibida',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(10,4,3,5,'2026-12-27 03:43:32','recibida',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(11,3,1,5,'2026-12-27 03:43:32','pendiente',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL),(12,7,2,5,'2026-12-27 03:43:32','pendiente',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',2,NULL),(13,5,4,5,'2026-12-27 03:43:32','rechazada',NULL,'2026-12-27 03:43:32','2026-12-27 03:43:32',1,NULL);
INSERT INTO `reconocimientos` (`id_reconocimiento`, `id_donador`, `id_usuario`, `id_campana`, `tipo`, `descripcion`, `folio`, `archivo_pdf_url`, `fecha_emision`, `id_usuario_emisor`, `otorgado_por`, `nivel`, `total_aportaciones`, `total_beneficiarios`, `periodo`, `receptor_nombre`) VALUES (1,1,NULL,1,'diploma','Diploma de agradecimiento por tu donacion de alimentos','ISK-DON-2026-00003',NULL,'2026-12-27 03:43:32',3,'Directiva Juventud Iskali',NULL,0,0,NULL,NULL),(2,2,NULL,2,'diploma','Diploma de agradecimiento por tu apoyo con ropa','ISK-DON-2026-00004',NULL,'2026-12-27 03:43:32',3,'Directiva Juventud Iskali',NULL,0,0,NULL,NULL),(5,3,NULL,2,'diploma','Diploma de agradecimiento por donacion de ropa','ISK-2026-0001',NULL,'2026-12-27 03:43:32',3,'Directiva Juventud Iskali',NULL,0,0,NULL,NULL),(6,4,NULL,1,'diploma','Diploma de agradecimiento por apoyo constante','ISK-2026-0002',NULL,'2026-12-27 03:43:32',3,'Directiva Juventud Iskali',NULL,0,0,NULL,NULL);
INSERT INTO `penalizaciones_asistencia` (`id_penalizacion`, `id_voluntario`, `id_actividad`, `tipo`, `puntos_descontados`, `motivo`, `id_usuario_registra`, `fecha`, `anulada`) VALUES (1,2,1,'retardo',2,'Llego 30 minutos tarde',7,'2026-12-27 03:43:32',0),(2,1,2,'inasistencia_injustificada',5,'No asistio y no aviso',8,'2026-12-27 03:43:32',0);
INSERT INTO `actividad_inscripciones` (`id_inscripcion`, `id_actividad`, `id_voluntario`, `estado`, `fecha_inscripcion`) VALUES (1,1,1,'inscrito','2026-12-27 03:43:32'),(2,2,1,'inscrito','2026-12-27 03:43:32');
INSERT INTO `movimientos_puntos` (`id_movimiento_puntos`, `id_voluntario`, `tipo`, `puntos_canjeables`, `puntos_campamento`, `id_actividad`, `id_canje`, `motivo`, `id_usuario`, `fecha`) VALUES (1,1,'asistencia',10,10,1,NULL,'Asistencia a actividad',7,'2026-12-27 03:43:32'),(2,1,'ajuste',50,110,NULL,NULL,'Puntos de ejemplo',3,'2026-12-27 03:43:32'),(3,1,'canje',-20,0,NULL,1,'Canje: Playera Iskali',3,'2026-12-27 03:43:32'),(4,1,'canje',-35,0,NULL,2,'Canje: Termo Iskali',3,'2026-12-27 03:43:32'),(5,2,'asistencia',10,10,1,NULL,'Asistencia a actividad',7,'2026-12-27 03:43:32'),(6,2,'penalizacion',-2,-2,1,NULL,'Penalizacion: retardo',7,'2026-12-27 03:43:32'),(7,1,'penalizacion',-5,-5,2,NULL,'Penalizacion: inasistencia injustificada',8,'2026-12-27 03:43:32');
INSERT INTO `donaciones_especie` (`id_donacion`, `id_tipo_bien`, `descripcion`, `cantidad`, `caduca`) VALUES (1,1,'Arroz en bolsas de 1 kg',50.00,NULL),(2,2,'Playeras limpias tallas variadas',30.00,NULL),(3,1,'Arroz en bolsas de 1 kg',80.00,NULL),(4,3,'Zapatos escolares y casuales',25.00,NULL),(5,2,'Playeras tallas variadas',60.00,NULL),(6,4,'Analgesicos y material de curacion',40.00,NULL),(7,5,'Despensas basicas',120.00,NULL),(8,6,'Kits con cuadernos y colores',35.00,NULL),(9,2,'Playeras nuevas',45.00,NULL),(10,4,'Medicamentos de venta libre',20.00,NULL),(11,1,'Arroz',30.00,NULL),(12,3,'Zapatos de adulto',10.00,NULL),(13,6,'Kits incompletos',15.00,NULL);
INSERT INTO `entregas` (`id_entrega`, `id_donacion`, `id_beneficiario`, `id_usuario_responsable`, `cantidad_entregada`, `fecha_entrega`, `estado`, `observaciones`) VALUES (1,1,1,7,10.00,'2026-12-27 03:43:32','completada','Entrega de prueba completada'),(2,2,3,7,5.00,'2026-12-27 03:43:32','en_proceso','Entrega de prueba en proceso'),(3,3,2,7,25.00,'2026-12-27 03:43:32','completada','Ejemplo dashboard'),(4,5,5,7,20.00,'2026-12-27 03:43:32','completada','Ejemplo dashboard'),(5,7,9,8,60.00,'2026-12-27 03:43:32','completada','Ejemplo dashboard');
INSERT INTO `asignaciones_voluntario` (`id_asignacion`, `id_voluntario`, `id_entrega`, `id_usuario_asignador`, `fecha_asignacion`, `fecha_compromiso`, `estado`, `observaciones_voluntario`, `fecha_actualizacion`) VALUES (1,1,1,7,'2026-12-27 03:43:32','2026-11-20 10:00:00','completada',NULL,NULL),(2,1,2,7,'2026-12-27 03:43:32','2026-11-25 10:00:00','asignada',NULL,NULL);
-- Casos de prueba de los modulos nuevos (fechas relativas al dia en que se importa)
SET @h = (SELECT contrasena_hash FROM usuarios WHERE id_usuario = 1);
SET @hoy = CURDATE();

UPDATE usuarios SET email_verificado_en = NOW(), acepto_privacidad_en = NOW() WHERE estatus = 'ACTIVO';
UPDATE usuarios SET sede = 'ambas' WHERE id_usuario = 3;

-- Actividades: una ya realizada y dos proximas
UPDATE actividades SET estado = 'completada', lugar = 'Parque central', que_llevar = 'Guantes y gorra', tipo = 'Ambiental' WHERE id_actividad = 1;
UPDATE actividades SET fecha_inicio = TIMESTAMP(@hoy + INTERVAL 7 DAY, '10:00:00'), fecha_fin = TIMESTAMP(@hoy + INTERVAL 7 DAY, '13:00:00'), lugar = 'Bodega de acopio', tipo = 'Social' WHERE id_actividad = 2;
INSERT INTO actividades (id_actividad, titulo, descripcion, fecha_inicio, fecha_fin, zona, estado, puntos, id_responsable, lugar, tipo, publicar_en_web)
VALUES (3, 'Limpieza de barranca', 'Actividad de ejemplo', TIMESTAMP(@hoy + INTERVAL 14 DAY, '09:00:00'), TIMESTAMP(@hoy + INTERVAL 14 DAY, '12:00:00'), 'tlaxcala', 'planeada', 10, 8, 'Zocalo de Tlaxcala', 'Ambiental', 1);
INSERT INTO actividad_inscripciones (id_actividad, id_voluntario, estado) VALUES (3, 2, 'inscrito');

-- Voluntario menor de edad esperando que se revise el permiso de su tutor
INSERT INTO usuarios (id_usuario, id_rol, nombre, apellido, email, contrasena_hash, estatus, email_verificado_en, acepto_privacidad_en)
VALUES (13, 5, 'Menor', 'De Prueba', 'voluntario3@iskali.test', @h, 'PENDIENTE', NOW(), NOW());
INSERT INTO voluntarios (id_voluntario, id_usuario, telefono_contacto, fecha_nacimiento, zona_asignada, disponibilidad, fecha_ingreso, tutor_nombre, tutor_telefono)
VALUES (3, 13, '2480000003', @hoy - INTERVAL 16 YEAR, 'san_martin', 'fines_semana', @hoy, 'Tutor De Prueba', '2480000099');
INSERT INTO permisos_tutor (id_voluntario, archivo_ruta, estado) VALUES (3, 'permisos/ejemplo-permiso.pdf', 'enviado');

-- Beneficiario de tipo grupo
INSERT INTO beneficiarios (id_beneficiario, tipo_persona, id_comunidad, telefono, estado, id_usuario_registrador)
VALUES (100, 'grupo', 1, '2480000100', 'en_espera', 5);
INSERT INTO beneficiarios_grupos (id_beneficiario, nombre_grupo, representante) VALUES (100, 'Comedor comunitario de ejemplo', 'Representante De Prueba');

-- Punto de acopio de un colaborador
INSERT INTO puntos_acopio (id_punto, sede, tipo, colaborador, nombre, direccion, horario, orden)
VALUES (3, 'san_martin', 'colaborador', 'Papeleria de Ejemplo', 'Papeleria (colaborador)', 'Calle de ejemplo 12', 'Lunes a sabado 9:00 a 19:00', 3);

-- Campana en borrador, donacion anonima y donador invitado sin cuenta
INSERT INTO campanas (id_campana, id_usuario_creador, nombre, descripcion, meta_cantidad, fecha_inicio, fecha_cierre, estado)
VALUES (100, 3, 'Cobijas de invierno', 'Campana de ejemplo', 100, @hoy + INTERVAL 30 DAY, @hoy + INTERVAL 60 DAY, 'borrador');
INSERT INTO donaciones (id_donacion, id_donador, id_campana, id_usuario_registrador, fecha_recepcion, estado, id_punto)
VALUES (100, NULL, NULL, 5, NOW(), 'recibida', 3);
INSERT INTO donaciones_especie (id_donacion, id_tipo_bien, descripcion, cantidad, caduca) VALUES (100, 1, 'Donacion anonima de ejemplo', 5, @hoy + INTERVAL 180 DAY);
INSERT INTO donadores (id_donador, tipo_donante, email, activo) VALUES (100, 'persona', 'invitado@iskali.test', 1);
INSERT INTO donadores_fisicos (id_donador, nombre, apellido) VALUES (100, 'Invitacion', 'Pendiente');
INSERT INTO invitaciones (id_donador, token_hash, expira_en, id_usuario_emisor) VALUES (100, SHA2('token-de-prueba', 256), NOW() + INTERVAL 7 DAY, 5);
INSERT INTO avisos_donacion (id_donador, id_categoria, id_punto, cantidad_aproximada, fecha_estimada) VALUES (1, 1, 1, '20 kg', @hoy + INTERVAL 3 DAY);

-- Anuncios a voluntarios
INSERT INTO anuncios (id_anuncio, tipo, mensaje, sede, cierra, como, id_usuario_creador)
VALUES (1, 'pregunta', 'Que dia puedes ayudar a ordenar la bodega?', 'ambas', @hoy + INTERVAL 10 DAY, 'ambas', 3),
       (2, 'aviso', 'La reunion general sera en la bodega.', 'ambas', @hoy + INTERVAL 10 DAY, NULL, 3);
INSERT INTO anuncio_opciones (id_opcion, id_anuncio, texto) VALUES (1, 1, 'Sabado en la manana'), (2, 1, 'Domingo en la tarde');
INSERT INTO anuncio_respuestas (id_anuncio, id_voluntario, texto_libre) VALUES (1, 1, 'Tambien el viernes');
INSERT INTO anuncio_respuesta_opciones (id_anuncio, id_voluntario, id_opcion) VALUES (1, 1, 1), (1, 1, 2);
INSERT INTO anuncio_lecturas (id_anuncio, id_voluntario) VALUES (2, 1);

-- Foto de una entrega, aprobada, y su agradecimiento
INSERT INTO fotos (id_foto, titulo, id_entrega, archivo_ruta, id_usuario_sube, estado, id_usuario_revisor, revisado_en, sin_menores_confirmado)
VALUES (1, 'Entrega de arroz', 1, 'fotos/ejemplo-entrega.jpg', 7, 'aprobada', 3, NOW(), 1);
INSERT INTO fotos (id_foto, titulo, id_actividad, archivo_ruta, id_usuario_sube) VALUES (2, 'Jornada de reforestacion', 1, 'fotos/ejemplo-jornada.jpg', 8);
INSERT INTO agradecimientos (id_donador, id_foto, motivo) VALUES (1, 1, 'Arroz entregado gracias a tu donacion');
UPDATE notificaciones SET nivel = 'alta' WHERE id_notificacion = 1;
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
-- =====================================================================
-- COMPATIBILIDAD TEMPORAL con el codigo Laravel actual (commit 87a653b)
-- Ejecutar SOLO mientras el codigo no se adapte a la base nueva.
-- Devuelve columnas y tablas que el codigo todavia usa. Rompe la 3FN a
-- proposito y por tiempo limitado: al adaptar el codigo, no lo importe.
-- =====================================================================
SET NAMES utf8mb4;

ALTER TABLE donadores ADD COLUMN id_nivel INT UNSIGNED NULL;
ALTER TABLE beneficiarios_fisicos ADD COLUMN edad TINYINT UNSIGNED NULL;
ALTER TABLE avances_campana ADD COLUMN porcentaje_avance DECIMAL(5,2) NOT NULL DEFAULT 0;
ALTER TABLE entregas ADD COLUMN evidencia_url VARCHAR(255) NULL;
ALTER TABLE donaciones_especie ADD COLUMN unidad_medida VARCHAR(30) NOT NULL DEFAULT '';
-- el formulario actual no pide punto de acopio
ALTER TABLE donaciones MODIFY id_punto INT UNSIGNED NULL;

UPDATE donaciones_especie e JOIN tipos_bien t ON t.id_tipo_bien = e.id_tipo_bien SET e.unidad_medida = t.unidad_medida;
UPDATE donadores d SET d.id_nivel = (SELECT n.id_nivel FROM niveles_gamificacion n
  WHERE n.puntos_minimos <= d.puntos_acumulados ORDER BY n.puntos_minimos DESC LIMIT 1);

CREATE TRIGGER trg_compat_unidad_bi BEFORE INSERT ON donaciones_especie FOR EACH ROW
  SET NEW.unidad_medida = (SELECT unidad_medida FROM tipos_bien WHERE id_tipo_bien = NEW.id_tipo_bien);
CREATE TRIGGER trg_compat_unidad_bu BEFORE UPDATE ON donaciones_especie FOR EACH ROW
  SET NEW.unidad_medida = (SELECT unidad_medida FROM tipos_bien WHERE id_tipo_bien = NEW.id_tipo_bien);

CREATE TABLE tipos_apoyo (
  id_tipo_apoyo INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL,
  descripcion VARCHAR(255) NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE beneficiario_tipos_apoyo (
  id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  id_beneficiario INT UNSIGNED NOT NULL,
  id_tipo_apoyo INT UNSIGNED NOT NULL,
  fecha_asignacion DATE NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  notas VARCHAR(255) NULL,
  CONSTRAINT fk_bta_ben FOREIGN KEY (id_beneficiario) REFERENCES beneficiarios(id_beneficiario) ON DELETE CASCADE,
  CONSTRAINT fk_bta_tipo FOREIGN KEY (id_tipo_apoyo) REFERENCES tipos_apoyo(id_tipo_apoyo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO tipos_apoyo (nombre) VALUES ('Alimentario'), ('Vestido'), ('Salud'), ('Educativo');

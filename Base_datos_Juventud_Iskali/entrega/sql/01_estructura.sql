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

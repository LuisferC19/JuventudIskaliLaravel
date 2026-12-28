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

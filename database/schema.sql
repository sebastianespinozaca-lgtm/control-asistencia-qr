-- ============================================================
--  Control de Asistencia QR
--  Esquema de la base de datos MySQL
--  Ejecutar: mysql -u root < database/schema.sql
-- ============================================================

CREATE DATABASE IF NOT EXISTS control_asistencia
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE control_asistencia;

-- Asegura que los acentos del archivo se guarden correctamente.
SET NAMES utf8mb4;

-- ------------------------------------------------------------
-- Áreas de la empresa
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS areas (
  id     INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Horarios de trabajo
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS horarios (
  id                 INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre             VARCHAR(60) NOT NULL,
  hora_entrada       TIME NOT NULL,
  tolerancia_minutos SMALLINT UNSIGNED NOT NULL DEFAULT 10
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Trabajadores y su código QR
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS trabajadores (
  id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  dni        CHAR(8) NOT NULL UNIQUE,
  nombres    VARCHAR(100) NOT NULL,
  apellidos  VARCHAR(100) NOT NULL,
  area_id    INT UNSIGNED NULL,
  horario_id INT UNSIGNED NULL,
  codigo_qr  VARCHAR(64) NOT NULL UNIQUE,
  activo     TINYINT(1) NOT NULL DEFAULT 1,
  creado_en  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_trabajador_area
    FOREIGN KEY (area_id) REFERENCES areas (id)
    ON UPDATE CASCADE ON DELETE SET NULL,
  CONSTRAINT fk_trabajador_horario
    FOREIGN KEY (horario_id) REFERENCES horarios (id)
    ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Registros de ingreso
-- Un solo registro por trabajador y día.
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS registros_asistencia (
  id               BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  trabajador_id    INT UNSIGNED NOT NULL,
  fecha            DATE NOT NULL,
  hora_entrada     TIME NOT NULL,
  minutos_tardanza SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  puerta           VARCHAR(50) NOT NULL DEFAULT 'Principal',
  creado_en        TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY uq_asistencia_dia (trabajador_id, fecha),
  KEY idx_asistencia_fecha (fecha),
  CONSTRAINT fk_asistencia_trabajador
    FOREIGN KEY (trabajador_id) REFERENCES trabajadores (id)
    ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Usuarios del sistema web
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombres       VARCHAR(100) NOT NULL,
  email         VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol           ENUM('admin', 'rrhh', 'supervisor') NOT NULL DEFAULT 'supervisor',
  activo        TINYINT(1) NOT NULL DEFAULT 1,
  creado_en     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;

-- ------------------------------------------------------------
-- Vista para los reportes de asistencia
-- ------------------------------------------------------------
CREATE OR REPLACE VIEW vw_reporte_asistencia AS
SELECT
  r.id,
  r.fecha,
  t.dni,
  CONCAT(t.apellidos, ', ', t.nombres) AS trabajador,
  a.nombre                             AS area,
  r.hora_entrada,
  h.hora_entrada                       AS hora_oficial,
  h.tolerancia_minutos,
  r.minutos_tardanza,
  r.puerta
FROM registros_asistencia r
INNER JOIN trabajadores t ON t.id = r.trabajador_id
LEFT JOIN areas a         ON a.id = t.area_id
LEFT JOIN horarios h      ON h.id = t.horario_id;

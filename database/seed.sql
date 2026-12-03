-- ============================================================
--  Control de Asistencia QR
--  Datos de ejemplo
--  Ejecutar después de schema.sql.
--  Si necesitas volver a ejecutarlo, vacía primero las tablas.
-- ============================================================

USE control_asistencia;

-- Asegura que los acentos del archivo se guarden correctamente.
SET NAMES utf8mb4;

-- Áreas ------------------------------------------------------
INSERT INTO areas (id, nombre) VALUES
  (1, 'Sistemas'),
  (2, 'Recursos Humanos'),
  (3, 'Producción'),
  (4, 'Administración');

-- Horarios ---------------------------------------------------
INSERT INTO horarios (id, nombre, hora_entrada, tolerancia_minutos) VALUES
  (1, 'Oficina', '08:00:00', 10),
  (2, 'Turno mañana', '07:00:00', 5);

-- Trabajadores -----------------------------------------------
INSERT INTO trabajadores (id, dni, nombres, apellidos, area_id, horario_id, codigo_qr) VALUES
  (1, '45678912', 'Juan',   'Pérez Gómez',   1, 1, 'TRB-0001'),
  (2, '41234567', 'María',  'López Torres',  2, 1, 'TRB-0002'),
  (3, '78945612', 'Carlos', 'Ramírez Díaz',  3, 2, 'TRB-0003'),
  (4, '70123456', 'Ana',    'Flores Rojas',  4, 1, 'TRB-0004');

-- Usuarios del sistema web -----------------------------------
-- Contraseña de ejemplo para ambos: admin123
INSERT INTO usuarios (id, nombres, email, password_hash, rol) VALUES
  (1, 'Administrador', 'admin@empresa.pe',
   '$2y$10$9IbkGo82isI63fTM0ZZCR.T.heUeRPshawCR68BkdWsUhFCVh4EUK', 'admin'),
  (2, 'Recursos Humanos', 'rrhh@empresa.pe',
   '$2y$10$9IbkGo82isI63fTM0ZZCR.T.heUeRPshawCR68BkdWsUhFCVh4EUK', 'rrhh');

-- Registros de ejemplo para hoy ------------------------------
INSERT IGNORE INTO registros_asistencia
  (trabajador_id, fecha, hora_entrada, minutos_tardanza, puerta)
VALUES
  (1, CURDATE(), '07:58:00', 0,  'Principal'),
  (2, CURDATE(), '08:12:00', 2,  'Principal'),
  (3, CURDATE(), '07:20:00', 15, 'Secundaria');

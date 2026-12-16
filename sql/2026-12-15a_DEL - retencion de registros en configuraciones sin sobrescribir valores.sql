-- -----------------------------------------------------------------------------
-- Proyecto en Grupo DAW2 2026-27 - Equipo C (Proyecto_2026-27_C)
-- Aplicación: Control de Finanzas.
--
-- CLASE "DEL": completa los parámetros de configuraciones SIN cambiar los que
-- ya existen y borra el parámetro antiguo "dias_retencion_logs".
-- Aplicar sobre la BD de trabajo (NO hace falta reimportar la BD inicial).
--
-- Motivo (tarea T11c del Sprint 1):
--   * El script "2026-12-10a_INS" usaba ON DUPLICATE KEY UPDATE y pisaba los
--     valores que cada uno tuviera (por ejemplo max_intentos_login o
--     validar_nuevos_usuarios). NO hay que volver a importar ese script.
--   * El script inicial "2026-12-04a_BD" trae "dias_retencion_logs", pero el
--     código de C1 (models/Configuracion.php) usa "dias_retencion_registros".
--
-- Qué hace:
--   1) Crea "dias_retencion_registros" si no existe, con el valor que tuviera
--      "dias_retencion_logs" (o 90 si tampoco existe). Si ya existe, no se toca.
--   2) Crea el resto de parámetros solo si faltan (INSERT IGNORE). Los que ya
--      existen conservan su valor.
--   3) Borra "dias_retencion_logs", que ya no se usa en el código.
--
-- Se puede importar varias veces: la segunda vez no cambia nada.
-- -----------------------------------------------------------------------------

USE `daw2_2627_C_finanzas`;

-- 1) Retención de registros (log), aprovechando el valor antiguo si existe.
SET @dias_registros := COALESCE(
  (SELECT `valor` FROM `configuraciones` WHERE `variable` = 'dias_retencion_logs'),
  '90'
);

INSERT IGNORE INTO `configuraciones` (`variable`, `valor`, `descripcion`) VALUES
  ('dias_retencion_registros', @dias_registros, 'Días que se conservan los registros (log) antes de la limpieza.');

-- 2) Resto de parámetros: solo se crean si faltan.
INSERT IGNORE INTO `configuraciones` (`variable`, `valor`, `descripcion`) VALUES
  ('max_intentos_login',      '5',  'Accesos fallidos seguidos antes de bloquear al usuario (bloqueado = 1).'),
  ('validar_nuevos_usuarios', '1',  '1 = los nuevos registros quedan pendientes (confirmado = 0) hasta que un administrador los valide.'),
  ('paginacion',              '10', 'Filas por página en los listados.'),
  ('dias_retencion_avisos',   '30', 'Días que se conservan los avisos leídos antes de la limpieza.');

-- 3) Parámetro antiguo que ya no se usa.
DELETE FROM `configuraciones` WHERE `variable` = 'dias_retencion_logs';

-- -----------------------------------------------------------------------------
-- Proyecto en Grupo DAW2 2026-27 - Equipo C (Proyecto_2026-27_C)
-- Aplicación: Control de Finanzas.
--
-- CLASE "INS": parámetros iniciales de la tabla configuraciones (petición de C1).
-- Aplicar DESPUÉS de "2026-12-04a_BD" y "2026-12-04b_INS".
--
-- Los nombres coinciden con las constantes de models/Configuracion.php (C1).
-- Si la variable ya existe (el script a_BD ya trae algunas), se actualiza su
-- valor y su descripción, así que se puede importar varias veces sin error.
-- -----------------------------------------------------------------------------

USE `daw2_2627_C_finanzas`;

INSERT INTO `configuraciones` (`variable`, `valor`, `descripcion`) VALUES
  ('max_intentos_login',       '5',  'Accesos fallidos seguidos antes de bloquear al usuario (bloqueado = 1).'),
  ('validar_nuevos_usuarios',  '1',  '1 = los nuevos registros quedan pendientes (confirmado = 0) hasta que un administrador los valide.'),
  ('paginacion',               '10', 'Filas por página en los listados.'),
  ('dias_retencion_registros', '90', 'Días que se conservan los registros (log) antes de la limpieza.'),
  ('dias_retencion_avisos',    '30', 'Días que se conservan los avisos leídos antes de la limpieza.')
ON DUPLICATE KEY UPDATE
  `valor` = VALUES(`valor`),
  `descripcion` = VALUES(`descripcion`);

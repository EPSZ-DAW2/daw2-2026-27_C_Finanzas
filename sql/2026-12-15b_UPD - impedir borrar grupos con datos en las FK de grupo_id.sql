-- -----------------------------------------------------------------------------
-- Proyecto en Grupo DAW2 2026-27 - Equipo C (Proyecto_2026-27_C)
-- Aplicación: Control de Finanzas.
--
-- CLASE "UPD": cambia las claves foráneas de grupo_id de ON DELETE SET NULL a
-- ON DELETE RESTRICT. No borra ni modifica ningún dato.
-- Aplicar sobre la BD de trabajo (NO hace falta reimportar la BD inicial).
--
-- Motivo (tarea T11c del Sprint 1, coordinada con C1 - T01a):
--   Con SET NULL, al borrar un grupo sus cuentas, movimientos, presupuestos,
--   metas, vencimientos, avisos e informes se quedaban con grupo_id = NULL,
--   es decir, pasaban a parecer datos PERSONALES de quien los creó.
--   Con RESTRICT la base de datos no deja borrar un grupo que todavía tiene
--   datos (refuerza la comprobación que hace GrupoController::actionDelete()).
--
-- grupos_miembros se deja como estaba (CASCADE): las pertenencias sí se pueden
-- borrar junto con el grupo.
--
-- En cada tabla se quita la FK y se vuelve a crear con el mismo nombre
-- (en dos órdenes: MariaDB no deja hacer las dos cosas en la misma).
-- Se puede importar más de una vez: el resultado es el mismo.
-- -----------------------------------------------------------------------------

USE `daw2_2627_C_finanzas`;

ALTER TABLE `cuentas` DROP FOREIGN KEY `fk_cuentas_grupo`;
ALTER TABLE `cuentas` ADD CONSTRAINT `fk_cuentas_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `transacciones` DROP FOREIGN KEY `fk_trans_grupo`;
ALTER TABLE `transacciones` ADD CONSTRAINT `fk_trans_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `presupuestos` DROP FOREIGN KEY `fk_pres_grupo`;
ALTER TABLE `presupuestos` ADD CONSTRAINT `fk_pres_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `metas` DROP FOREIGN KEY `fk_metas_grupo`;
ALTER TABLE `metas` ADD CONSTRAINT `fk_metas_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `vencimientos` DROP FOREIGN KEY `fk_venc_grupo`;
ALTER TABLE `vencimientos` ADD CONSTRAINT `fk_venc_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `usuarios_avisos` DROP FOREIGN KEY `fk_avisos_grupo`;
ALTER TABLE `usuarios_avisos` ADD CONSTRAINT `fk_avisos_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

ALTER TABLE `informes` DROP FOREIGN KEY `fk_informes_grupo`;
ALTER TABLE `informes` ADD CONSTRAINT `fk_informes_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE;

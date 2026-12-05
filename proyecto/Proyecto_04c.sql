-- -----------------------------------------------------------------------------
-- Proyecto en Grupo DAW2 2026-27 - Equipo C (Proyecto_2026-27_C)
-- Desarrollo de Aplicaciones Web II.
-- Escuela Politécnica Superior de Zamora. Universidad de Salamanca.
--
-- Aplicación: Control de Finanzas (Gestión de Finanzas Personales y Compartidas).
--
-- Descripción Oficial del Proyecto:
--   Plataforma web integral, intuitiva, segura y dinámica para el control y
--   gestión de finanzas personales y compartidas. Permite organizar la economía
--   diaria, planificar presupuestos por categoría, registrar ingresos y gastos
--   con soporte de recibos digitales y realizar un seguimiento visual del flujo
--   de caja y objetivos de ahorro en tiempo real.
--
--   Soporta tanto el uso individual como la gestión colaborativa mediante
--   espacios compartidos con niveles de permisos (familias, pisos compartidos o
--   equipos de trabajo), incorporando un sistema automatizado de alertas de
--   vencimientos, avisos por proximidad a límites de presupuesto, generación de
--   informes periódicos de rendimiento financiero y una zona pública con
--   consejos de educación financiera y simulador de presupuestos.
--
-- Estructura de Datos (Base de Datos: daw2_2627_C_finanzas):
--   1. Módulo de Usuarios, Perfiles, Grupos Compartidos y Seguridad/Logs (C1).
--   2. Módulo Financiero: Categorías, Presupuestos, Transacciones y Recibos (C2).
--   3. Módulo de Cuentas/Carteras, Etiquetas y Educación Financiera (C3).
--   4. Módulo de Metas de Ahorro, Vencimientos, Avisos e Informes (C4).
--   5. Control de Acceso Basado en Roles (RBAC - yii\rbac\DbManager).
--
-- CLASE "BD": BORRA Y CREA LA BASE DE DATOS ENTERA (se pierden los datos).
-- Después aplicar: "2026-12-04b_INS - datos de prueba y roles RBAC.sql".
--
-- Configuración en "codigo/config/db_proyecto_C.php":
--   'dsn' => 'mysql:host=localhost;dbname=daw2_2627_C_finanzas',
--   'charset' => 'utf8mb4',
-- -----------------------------------------------------------------------------

SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0;
SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0;
SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='TRADITIONAL,ALLOW_INVALID_DATES';

-- -----------------------------------------------------
-- Schema daw2_2627_C_finanzas
-- -----------------------------------------------------
DROP SCHEMA IF EXISTS `daw2_2627_C_finanzas` ;
CREATE SCHEMA IF NOT EXISTS `daw2_2627_C_finanzas`
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci ;
USE `daw2_2627_C_finanzas` ;


-- =============================================================================
-- BLOQUE G1/W1 (C1 - Daniela e Inass): usuarios, grupos, configuración y log.
-- =============================================================================

-- -----------------------------------------------------
-- Table `usuarios`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `email` VARCHAR(255) NOT NULL COMMENT 'Correo electrónico y "login" del usuario.',
  `password` VARCHAR(255) NOT NULL COMMENT 'Contraseña cifrada con Yii::$app->security->generatePasswordHash() (nunca en claro).',
  `nick` VARCHAR(25) NOT NULL COMMENT 'Nombre corto público del usuario (único).',
  `nombre` VARCHAR(50) NOT NULL,
  `apellidos` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Apellidos del usuario o NULL si no los quiere informar.',
  `auth_key` VARCHAR(32) NULL DEFAULT NULL COMMENT 'Clave de autorización para "recordarme" (IdentityInterface::getAuthKey).',
  `access_token` VARCHAR(64) NULL DEFAULT NULL COMMENT 'Token de acceso (IdentityInterface::findIdentityByAccessToken) o NULL.',
  `fecha_registro` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de registro del usuario.',
  `confirmado` TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Indicador de registro confirmado/validado por un administrador: 0=No (pendiente), 1=Si.',
  `fecha_acceso` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora del último acceso válido o NULL si no ha accedido nunca.',
  `num_accesos` INT(9) NOT NULL DEFAULT '0' COMMENT 'Contador de accesos fallidos seguidos (0 si no tiene o tras acceso válido).',
  `bloqueado` TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Indicador de usuario bloqueado: 0=No, 1=Si (por intentos fallidos), 2=Si (por administrador).',
  `fecha_bloqueo` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora del bloqueo o NULL si no está bloqueado.',
  `notas_bloqueo` TEXT NULL DEFAULT NULL COMMENT 'Notas visibles sobre el motivo del bloqueo o NULL.',
  `fecha_baja_solicitada` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora en que el usuario pidió la baja desde "Mi Perfil" o NULL.',
  `notas_admin` TEXT NULL DEFAULT NULL COMMENT 'Notas adicionales para los administradores sobre el usuario o NULL.',
  PRIMARY KEY (`id`),
  UNIQUE INDEX `email_UNIQUE` (`email` ASC),
  UNIQUE INDEX `nick_UNIQUE` (`nick` ASC),
  UNIQUE INDEX `access_token_UNIQUE` (`access_token` ASC),
  CONSTRAINT `chk_usuarios_bloqueado` CHECK (`bloqueado` BETWEEN 0 AND 9))
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `grupos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `grupos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL COMMENT 'Nombre del espacio compartido (familia, piso, equipo...).',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Descripción del grupo o NULL si no es necesaria.',
  `divisa` CHAR(3) NOT NULL DEFAULT 'EUR' COMMENT 'Código ISO de divisa del grupo (ej: EUR, USD, GBP).',
  `gestor_usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario con rol "gestor" responsable del grupo.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  `notas_admin` TEXT NULL DEFAULT NULL COMMENT 'Notas para los administradores o NULL.',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_grupos_gestor` FOREIGN KEY (`gestor_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_grupos_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_grupos_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `grupos_miembros`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `grupos_miembros` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `grupo_id` INT(12) UNSIGNED NOT NULL COMMENT 'Grupo relacionado.',
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario miembro del grupo.',
  `clase_permiso_id` CHAR(1) NOT NULL DEFAULT 'C' COMMENT 'Código de permiso dentro del grupo: L=Lectura, C=Colaborador (añadir movimientos), G=Gestor de grupo.',
  `clase_estado_id` CHAR(1) NOT NULL DEFAULT 'I' COMMENT 'Código de estado del miembro: I=Invitado (pendiente), A=Activo, B=Baja.',
  `fecha_invitacion` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de la invitación al grupo.',
  `fecha_alta` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora en que aceptó la invitación o NULL si aún no.',
  `fecha_baja` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de baja del grupo o NULL si sigue en él.',
  PRIMARY KEY (`id`),
  UNIQUE INDEX `grupo_usuario_UNIQUE` (`grupo_id` ASC, `usuario_id` ASC),
  CONSTRAINT `chk_gm_permiso` CHECK (`clase_permiso_id` IN ('L','C','G')),
  CONSTRAINT `chk_gm_estado` CHECK (`clase_estado_id` IN ('I','A','B')),
  CONSTRAINT `fk_gm_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_gm_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `configuraciones`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `configuraciones` (
  `variable` VARCHAR(50) NOT NULL COMMENT 'Nombre del parámetro de configuración.',
  `valor` TEXT NULL DEFAULT NULL COMMENT 'Valor del parámetro (como texto) o NULL si no tiene.',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Explicación del parámetro para el administrador.',
  PRIMARY KEY (`variable`))
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `registros` (LOG del sistema)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `registros` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `fecha_registro` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora del registro.',
  `clase_log_id` CHAR(1) NOT NULL COMMENT 'Código de clase de log: E=Error, A=Aviso, I=Información, S=Seguridad, D=Depuración.',
  `modulo` VARCHAR(50) NULL DEFAULT 'app' COMMENT 'Módulo o sección de la aplicación que ha generado el mensaje.',
  `texto` TEXT NULL DEFAULT NULL COMMENT 'Texto con el mensaje de registro.',
  `usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario relacionado o NULL si es del sistema o de un invitado.',
  `ip` VARCHAR(45) NULL DEFAULT NULL COMMENT 'Dirección IP desde donde accede el usuario (IPv4 e IPv6).',
  `browser` TEXT NULL DEFAULT NULL COMMENT 'Texto con información del navegador utilizado.',
  PRIMARY KEY (`id`),
  INDEX `idx_registros_fecha` (`fecha_registro` ASC),
  INDEX `idx_registros_clase` (`clase_log_id` ASC),
  CONSTRAINT `chk_registros_clase` CHECK (`clase_log_id` IN ('E','A','I','S','D')),
  CONSTRAINT `fk_registros_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;


-- =============================================================================
-- BLOQUE G3/W3 (C3 - Inés y Diego): cuentas, etiquetas y consejos.
-- =============================================================================

-- -----------------------------------------------------
-- Table `cuentas`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `cuentas` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario dueño de la cuenta.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo con el que se comparte o NULL si es una cuenta personal.',
  `nombre` VARCHAR(100) NOT NULL COMMENT 'Nombre de la cuenta (ej: "Banco Principal").',
  `clase_cuenta_id` CHAR(1) NOT NULL DEFAULT 'B' COMMENT 'Código de clase de cuenta: E=Efectivo, B=Banco, T=Tarjeta, A=Ahorro, O=Otra.',
  `saldo_inicial` DECIMAL(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Saldo al crear la cuenta. Saldo actual = saldo_inicial + ingresos - gastos.',
  `activa` TINYINT(1) NOT NULL DEFAULT '1' COMMENT 'Indicador de cuenta activa: 0=No (oculta, se conservan movimientos), 1=Si.',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Descripción adicional o NULL.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_cuentas_clase` CHECK (`clase_cuenta_id` IN ('E','B','T','A','O')),
  CONSTRAINT `fk_cuentas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_cuentas_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cuentas_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cuentas_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `etiquetas`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `etiquetas` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(25) NOT NULL COMMENT 'Texto de la etiqueta (ej: viaje, regalo...).',
  `color` CHAR(7) NULL DEFAULT '#6c757d' COMMENT 'Color de etiqueta en formato #RRGGBB.',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Texto adicional que describe la etiqueta o NULL.',
  `revisada` TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Indicador de etiqueta aceptada por los administradores: 0=No, 1=Si.',
  PRIMARY KEY (`id`),
  UNIQUE INDEX `nombre_UNIQUE` (`nombre` ASC))
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `consejos` (artículos de educación financiera, parte pública)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `consejos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `titulo` VARCHAR(150) NOT NULL COMMENT 'Título corto del consejo.',
  `categoria` VARCHAR(50) NOT NULL DEFAULT 'Ahorro' COMMENT 'Temática del consejo (ej: Ahorro, Presupuestos, Inversión, Deudas).',
  `resumen` TEXT NULL DEFAULT NULL COMMENT 'Resumen breve para la portada o NULL.',
  `contenido` TEXT NOT NULL COMMENT 'Texto completo del consejo.',
  `visible` TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Indicador de consejo visible en el portal público: 0=Borrador, 1=Visible.',
  `fecha_publicacion` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de publicación o NULL.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario autor del consejo o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  INDEX `idx_consejos_visible` (`visible` ASC, `fecha_publicacion` ASC),
  CONSTRAINT `fk_consejos_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_consejos_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;


-- =============================================================================
-- BLOQUE G2/W2 (C2 - Mohamed Amine y Ayoub): categorías, presupuestos,
-- transacciones y recibos.
-- =============================================================================

-- -----------------------------------------------------
-- Table `categorias`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `categorias` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(50) NOT NULL COMMENT 'Nombre de la categoría.',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Texto adicional que describe la categoría o NULL.',
  `clase_movimiento_id` CHAR(1) NOT NULL DEFAULT 'G' COMMENT 'Código de clase de movimiento: I=Ingreso, G=Gasto.',
  `categoria_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Categoría padre para jerarquía (ej: Supermercado -> Alimentación) o NULL si es raíz.',
  `color` CHAR(7) NULL DEFAULT NULL COMMENT 'Color para las gráficas en formato #RRGGBB o NULL.',
  `icono` VARCHAR(25) NULL DEFAULT NULL COMMENT 'Nombre del icono disponible en la aplicación o NULL.',
  `activa` TINYINT(1) NOT NULL DEFAULT '1' COMMENT 'Indicador de categoría activa: 0=No (oculta), 1=Si.',
  `revisada` TINYINT(1) NOT NULL DEFAULT '1' COMMENT 'Indicador de categoría aceptada por los administradores: 0=No, 1=Si.',
  PRIMARY KEY (`id`),
  INDEX `idx_categorias_nombre` (`nombre` ASC),
  INDEX `idx_categorias_clase` (`clase_movimiento_id` ASC),
  CONSTRAINT `chk_categorias_clase` CHECK (`clase_movimiento_id` IN ('I','G')),
  CONSTRAINT `fk_categorias_padre` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `presupuestos`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `presupuestos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario dueño del presupuesto.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo del presupuesto compartido o NULL si es personal.',
  `categoria_id` INT(12) UNSIGNED NOT NULL COMMENT 'Categoría a la que se aplica el límite (incluye sus subcategorías).',
  `importe_limite` DECIMAL(12,2) NOT NULL COMMENT 'Límite de gasto para cada periodo. Lo gastado se calcula con SUM() de transacciones.',
  `clase_periodo_id` CHAR(1) NOT NULL DEFAULT 'M' COMMENT 'Código de periodo: S=Semanal, M=Mensual, A=Anual.',
  `porcentaje_aviso` TINYINT(3) UNSIGNED NOT NULL DEFAULT '80' COMMENT 'Porcentaje del límite a partir del cual se genera un aviso (1 a 100).',
  `fecha_inicio` DATE NOT NULL COMMENT 'Fecha desde la que se aplica el presupuesto.',
  `fecha_fin` DATE NULL DEFAULT NULL COMMENT 'Fecha hasta la que se aplica o NULL si no tiene fin.',
  `activo` TINYINT(1) NOT NULL DEFAULT '1' COMMENT 'Indicador de presupuesto activo: 0=No, 1=Si.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_pres_importe` CHECK (`importe_limite` > 0),
  CONSTRAINT `chk_pres_periodo` CHECK (`clase_periodo_id` IN ('S','M','A')),
  CONSTRAINT `chk_pres_aviso` CHECK (`porcentaje_aviso` BETWEEN 1 AND 100),
  CONSTRAINT `chk_pres_fechas` CHECK (`fecha_fin` IS NULL OR `fecha_fin` >= `fecha_inicio`),
  CONSTRAINT `fk_pres_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pres_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pres_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_pres_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_pres_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `transacciones` (ingresos y gastos: tabla central)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `transacciones` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario que registra el movimiento.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo del movimiento compartido o NULL si es personal.',
  `cuenta_id` INT(12) UNSIGNED NOT NULL COMMENT 'Cuenta de la que sale o a la que entra el dinero.',
  `categoria_id` INT(12) UNSIGNED NOT NULL COMMENT 'Categoría del movimiento.',
  `clase_movimiento_id` CHAR(1) NOT NULL COMMENT 'Código de clase de movimiento: I=Ingreso, G=Gasto.',
  `importe` DECIMAL(12,2) NOT NULL COMMENT 'Importe siempre positivo; la clase de movimiento da el signo.',
  `fecha` DATE NOT NULL COMMENT 'Fecha del movimiento.',
  `descripcion` VARCHAR(150) NOT NULL COMMENT 'Concepto corto del movimiento.',
  `notas` TEXT NULL DEFAULT NULL COMMENT 'Notas adicionales del usuario o NULL.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  INDEX `idx_trans_usuario_fecha` (`usuario_id` ASC, `fecha` ASC),
  INDEX `idx_trans_grupo_fecha` (`grupo_id` ASC, `fecha` ASC),
  INDEX `idx_trans_categoria_fecha` (`categoria_id` ASC, `fecha` ASC),
  CONSTRAINT `chk_trans_importe` CHECK (`importe` > 0),
  CONSTRAINT `chk_trans_clase` CHECK (`clase_movimiento_id` IN ('I','G')),
  CONSTRAINT `fk_trans_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_trans_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `transacciones_etiquetas` (N:M, la mantiene C3)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `transacciones_etiquetas` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaccion_id` INT(12) UNSIGNED NOT NULL COMMENT 'Transacción relacionada.',
  `etiqueta_id` INT(12) UNSIGNED NOT NULL COMMENT 'Etiqueta relacionada.',
  PRIMARY KEY (`id`),
  UNIQUE INDEX `transaccion_etiqueta_UNIQUE` (`transaccion_id` ASC, `etiqueta_id` ASC),
  CONSTRAINT `fk_te_transaccion` FOREIGN KEY (`transaccion_id`) REFERENCES `transacciones` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_te_etiqueta` FOREIGN KEY (`etiqueta_id`) REFERENCES `etiquetas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `transacciones_recibos` (imágenes/PDF de recibos escaneados)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `transacciones_recibos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `transaccion_id` INT(12) UNSIGNED NOT NULL COMMENT 'Transacción relacionada.',
  `nombre` VARCHAR(255) NOT NULL COMMENT 'Nombre identificativo del fichero interno en carpeta custodiada.',
  `nombre_original` VARCHAR(255) NOT NULL COMMENT 'Nombre del fichero tal y como lo subió el usuario.',
  `tipo_mime` VARCHAR(50) NOT NULL COMMENT 'Tipo de fichero: image/jpeg, image/png o application/pdf.',
  `tamanio` INT(12) UNSIGNED NOT NULL DEFAULT '0' COMMENT 'Tamaño del fichero en bytes.',
  `orden` INT(4) NOT NULL DEFAULT '0' COMMENT 'Orden de aparición dentro de los recibos de la transacción.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha subido el fichero o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de subida.',
  PRIMARY KEY (`id`),
  CONSTRAINT `fk_recibos_transaccion` FOREIGN KEY (`transaccion_id`) REFERENCES `transacciones` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_recibos_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;


-- =============================================================================
-- BLOQUE G4/W4 (C4 - Álvaro y Mohamed Sarsout): metas, vencimientos, avisos e
-- informes.
-- =============================================================================

-- -----------------------------------------------------
-- Table `metas` (metas / objetivos de ahorro)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `metas` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario dueño de la meta.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo de la meta compartida o NULL si es personal.',
  `cuenta_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Cuenta de ahorro donde se guarda el dinero o NULL.',
  `nombre` VARCHAR(100) NOT NULL COMMENT 'Nombre de la meta (ej: "Viaje a Europa").',
  `descripcion` TEXT NULL DEFAULT NULL COMMENT 'Descripción de la meta o NULL.',
  `importe_objetivo` DECIMAL(12,2) NOT NULL COMMENT 'Cantidad objetivo a ahorrar. Lo ahorrado se calcula con SUM() de metas_aportaciones.',
  `fecha_limite` DATE NULL DEFAULT NULL COMMENT 'Fecha límite para conseguir la meta o NULL.',
  `clase_estado_id` CHAR(1) NOT NULL DEFAULT 'P' COMMENT 'Código de estado de la meta: P=En progreso, C=Completada, X=Cancelada, V=Vencida.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_metas_importe` CHECK (`importe_objetivo` > 0),
  CONSTRAINT `chk_metas_estado` CHECK (`clase_estado_id` IN ('P','C','X','V')),
  CONSTRAINT `fk_metas_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_metas_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_metas_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_metas_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_metas_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `metas_aportaciones`
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `metas_aportaciones` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `meta_id` INT(12) UNSIGNED NOT NULL COMMENT 'Meta relacionada.',
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario que aporta (o retira) el dinero.',
  `importe` DECIMAL(12,2) NOT NULL COMMENT 'Cantidad aportada; negativa si se retira dinero (validar saldo >= 0 en modelo).',
  `fecha` DATE NOT NULL COMMENT 'Fecha de la aportación.',
  `notas` TEXT NULL DEFAULT NULL COMMENT 'Notas o NULL.',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_aport_importe` CHECK (`importe` <> 0),
  CONSTRAINT `fk_aport_meta` FOREIGN KEY (`meta_id`) REFERENCES `metas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_aport_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `vencimientos` (pagos próximos con fecha límite)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `vencimientos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario dueño del vencimiento.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo del pago compartido o NULL si es personal.',
  `categoria_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Categoría que tendrá el gasto al pagarlo o NULL.',
  `cuenta_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Cuenta desde la que se pagará o NULL.',
  `concepto` VARCHAR(100) NOT NULL COMMENT 'Concepto del pago (ej: "Factura de la luz").',
  `importe` DECIMAL(12,2) NULL DEFAULT NULL COMMENT 'Importe previsto o NULL si es variable.',
  `fecha_vencimiento` DATE NOT NULL COMMENT 'Fecha límite de pago.',
  `clase_periodicidad_id` CHAR(1) NOT NULL DEFAULT 'U' COMMENT 'Código de periodicidad: U=Único, M=Mensual, T=Trimestral, A=Anual.',
  `dias_aviso` TINYINT(3) UNSIGNED NOT NULL DEFAULT '3' COMMENT 'Días de antelación con los que se genera el aviso.',
  `pagado` TINYINT(1) NOT NULL DEFAULT '0' COMMENT 'Indicador de pago realizado: 0=No (pendiente), 1=Si.',
  `fecha_pago` DATE NULL DEFAULT NULL COMMENT 'Fecha en que se pagó o NULL si está pendiente.',
  `transaccion_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Gasto registrado al pagarlo o NULL si aún no se ha registrado.',
  `crea_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha creado el registro o NULL.',
  `crea_fecha` DATETIME NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del registro.',
  `modi_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que ha modificado el registro por última vez o NULL.',
  `modi_fecha` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de la última modificación o NULL.',
  PRIMARY KEY (`id`),
  INDEX `idx_venc_pendientes` (`pagado` ASC, `fecha_vencimiento` ASC),
  CONSTRAINT `chk_venc_periodicidad` CHECK (`clase_periodicidad_id` IN ('U','M','T','A')),
  CONSTRAINT `fk_venc_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_categoria` FOREIGN KEY (`categoria_id`) REFERENCES `categorias` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_cuenta` FOREIGN KEY (`cuenta_id`) REFERENCES `cuentas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_transaccion` FOREIGN KEY (`transaccion_id`) REFERENCES `transacciones` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_crea` FOREIGN KEY (`crea_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_venc_modi` FOREIGN KEY (`modi_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `usuarios_avisos` (alertas, notificaciones, consultas e incidencias)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `usuarios_avisos` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `fecha_aviso` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de creación del aviso.',
  `clase_aviso_id` CHAR(1) NOT NULL DEFAULT 'N' COMMENT 'Código de clase de aviso: V=Vencimiento, P=Límite de presupuesto, M=Meta, I=Incidencia, C=Consulta, N=Notificación genérica.',
  `titulo` VARCHAR(100) NULL DEFAULT NULL COMMENT 'Título corto del aviso o NULL.',
  `texto` TEXT NULL DEFAULT NULL COMMENT 'Texto con el mensaje del aviso.',
  `destino_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario destinatario o NULL si es para los administradores (consultas e incidencias).',
  `origen_usuario_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Usuario que lo envía o NULL si lo genera el sistema.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo relacionado o NULL.',
  `presupuesto_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Presupuesto relacionado o NULL.',
  `vencimiento_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Vencimiento relacionado o NULL.',
  `meta_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Meta relacionada o NULL.',
  `fecha_lectura` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora de lectura o NULL si no se ha leído.',
  `fecha_aceptado` DATETIME NULL DEFAULT NULL COMMENT 'Fecha y Hora en que un administrador acepta gestionar la consulta/incidencia o NULL.',
  PRIMARY KEY (`id`),
  INDEX `idx_avisos_destino` (`destino_usuario_id` ASC, `fecha_lectura` ASC),
  INDEX `idx_avisos_clase` (`clase_aviso_id` ASC),
  CONSTRAINT `chk_avisos_clase` CHECK (`clase_aviso_id` IN ('V','P','M','I','C','N')),
  CONSTRAINT `fk_avisos_destino` FOREIGN KEY (`destino_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_avisos_origen` FOREIGN KEY (`origen_usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_avisos_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_avisos_presupuesto` FOREIGN KEY (`presupuesto_id`) REFERENCES `presupuestos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_avisos_vencimiento` FOREIGN KEY (`vencimiento_id`) REFERENCES `vencimientos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_avisos_meta` FOREIGN KEY (`meta_id`) REFERENCES `metas` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

-- -----------------------------------------------------
-- Table `informes` (reportes automáticos generados: G4)
-- -----------------------------------------------------
CREATE TABLE IF NOT EXISTS `informes` (
  `id` INT(12) UNSIGNED NOT NULL AUTO_INCREMENT,
  `usuario_id` INT(12) UNSIGNED NOT NULL COMMENT 'Usuario dueño del informe.',
  `grupo_id` INT(12) UNSIGNED NULL DEFAULT NULL COMMENT 'Grupo del informe compartido o NULL si es personal.',
  `clase_periodo_id` CHAR(1) NOT NULL DEFAULT 'M' COMMENT 'Código de periodo: M=Mensual, T=Trimestral, A=Anual, P=Personalizado.',
  `fecha_desde` DATE NOT NULL COMMENT 'Primer día del periodo analizado.',
  `fecha_hasta` DATE NOT NULL COMMENT 'Último día del periodo analizado.',
  `total_ingresos` DECIMAL(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Suma de ingresos del periodo en el momento de generar el informe.',
  `total_gastos` DECIMAL(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Suma de gastos del periodo en el momento de generar el informe.',
  `balance_neto` DECIMAL(12,2) NOT NULL DEFAULT '0.00' COMMENT 'Diferencia total_ingresos - total_gastos en el momento del cierre.',
  `fichero` VARCHAR(255) NULL DEFAULT NULL COMMENT 'Nombre del fichero exportado (PDF/CSV) en carpeta custodiada o NULL.',
  `fecha_generacion` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha y Hora de generación del informe.',
  PRIMARY KEY (`id`),
  CONSTRAINT `chk_informes_periodo` CHECK (`clase_periodo_id` IN ('M','T','A','P')),
  CONSTRAINT `chk_informes_fechas` CHECK (`fecha_hasta` >= `fecha_desde`),
  CONSTRAINT `fk_informes_usuario` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_informes_grupo` FOREIGN KEY (`grupo_id`) REFERENCES `grupos` (`id`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;


-- =============================================================================
-- RBAC de Yii2 (yii\rbac\DbManager)
-- Activar en config/web.php: 'authManager' => ['class' => 'yii\rbac\DbManager'],
-- =============================================================================

CREATE TABLE IF NOT EXISTS `auth_rule` (
  `name` VARCHAR(64) NOT NULL,
  `data` BLOB,
  `created_at` INTEGER,
  `updated_at` INTEGER,
  PRIMARY KEY (`name`))
ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS `auth_item` (
  `name` VARCHAR(64) NOT NULL,
  `type` SMALLINT NOT NULL COMMENT '1=Rol, 2=Permiso.',
  `description` TEXT,
  `rule_name` VARCHAR(64),
  `data` BLOB,
  `created_at` INTEGER,
  `updated_at` INTEGER,
  PRIMARY KEY (`name`),
  KEY `type` (`type`),
  FOREIGN KEY (`rule_name`) REFERENCES `auth_rule` (`name`) ON DELETE SET NULL ON UPDATE CASCADE)
ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS `auth_item_child` (
  `parent` VARCHAR(64) NOT NULL,
  `child` VARCHAR(64) NOT NULL,
  PRIMARY KEY (`parent`, `child`),
  FOREIGN KEY (`parent`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE,
  FOREIGN KEY (`child`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE)
ENGINE = InnoDB;

CREATE TABLE IF NOT EXISTS `auth_assignment` (
  `item_name` VARCHAR(64) NOT NULL,
  `user_id` VARCHAR(64) NOT NULL COMMENT 'Valor de usuarios.id guardado como texto.',
  `created_at` INTEGER,
  PRIMARY KEY (`item_name`, `user_id`),
  KEY `auth_assignment_user_id_idx` (`user_id`),
  FOREIGN KEY (`item_name`) REFERENCES `auth_item` (`name`) ON DELETE CASCADE ON UPDATE CASCADE)
ENGINE = InnoDB;


-- =============================================================================
-- DATOS BASE MÍNIMOS (Categorías iniciales y Configuración global)
-- =============================================================================

INSERT INTO `categorias` (`id`, `categoria_id`, `nombre`, `clase_movimiento_id`, `color`, `icono`, `activa`, `revisada`) VALUES
  (1, NULL, 'Alimentación',    'G', '#F39C12', 'fa-utensils',      1, 1),
  (2, NULL, 'Transporte',      'G', '#3498DB', 'fa-car',           1, 1),
  (3, NULL, 'Entretenimiento', 'G', '#1ABC9C', 'fa-film',          1, 1),
  (4, NULL, 'Servicios',       'G', '#2ECC71', 'fa-bolt',          1, 1),
  (5, NULL, 'Otros gastos',    'G', '#9B59B6', 'fa-receipt',       1, 1),
  (6, NULL, 'Salario',         'I', '#27AE60', 'fa-money-bill',    1, 1),
  (7, NULL, 'Otros ingresos',  'I', '#16A085', 'fa-piggy-bank',    1, 1),
  (8, 1,    'Supermercado',    'G', '#F39C12', 'fa-shopping-cart', 1, 1),
  (9, 1,    'Restaurantes',    'G', '#F39C12', 'fa-hamburger',     1, 1);

INSERT INTO `configuraciones` (`variable`, `valor`, `descripcion`) VALUES
  ('paginacion',              '10', 'Número de filas por página en los listados.'),
  ('max_intentos_login',      '3',  'Intentos fallidos seguidos antes de bloquear el usuario.'),
  ('validar_nuevos_usuarios', '1',  '1=Las nuevas altas requieren confirmación de un admin; 0=Acceso directo.'),
  ('dias_retencion_avisos',   '30', 'Días de antigüedad para purgar avisos ya leídos.'),
  ('dias_retencion_logs',     '90', 'Días de antigüedad para purgar registros de log.');

SET SQL_MODE=@OLD_SQL_MODE;
SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS;
SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS;
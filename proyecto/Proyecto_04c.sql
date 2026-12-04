-- ---------------------------------------------------------------
-- Proyecto DAW2 2026-27 - Equipo C - Control de Finanzas
-- Esquema inicial de la BD (v2, adaptado al reparto de bloques)
-- C2+BD: Mohamed Amine A. / Ayoub N.
-- Cambiar "finanzas" por el codigo de proyecto que de el profesor.
--
-- Las tablas del RBAC de Yii2 (auth_rule, auth_item, auth_item_child,
-- auth_assignment) NO van aqui: se crean con la migracion oficial
--   yii migrate --migrationPath=@yii/rbac/migrations
-- ---------------------------------------------------------------

DROP DATABASE IF EXISTS daw2_2627_C_finanzas;
CREATE DATABASE daw2_2627_C_finanzas
  DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE daw2_2627_C_finanzas;

-- =============================================================
-- BLOQUE C1: usuarios, grupos, configuracion y logs
-- =============================================================
CREATE TABLE usuarios (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  email             VARCHAR(255) NOT NULL,
  password          VARCHAR(255) NOT NULL COMMENT 'hash de Yii security',
  nombre            VARCHAR(50)  NOT NULL,
  apellidos         VARCHAR(100) NULL,
  auth_key          VARCHAR(32)  NULL,
  access_token      VARCHAR(64)  NULL,
  activo            TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'lo valida un admin',
  bloqueado         TINYINT(1)   NOT NULL DEFAULT 0,
  intentos_fallidos TINYINT UNSIGNED NOT NULL DEFAULT 0,
  fecha_registro    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  ultimo_acceso     DATETIME     NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_email (email),
  UNIQUE KEY uq_usuarios_token (access_token)
) ENGINE=InnoDB;

CREATE TABLE grupos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre           VARCHAR(100) NOT NULL,
  descripcion      VARCHAR(255) NULL,
  gestor_id        INT UNSIGNED NOT NULL COMMENT 'usuario con rol gestor que lo crea',
  fecha_creacion   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_grupos_gestor FOREIGN KEY (gestor_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE grupo_miembros (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  grupo_id         INT UNSIGNED NOT NULL,
  usuario_id       INT UNSIGNED NOT NULL,
  permiso          ENUM('lectura','edicion') NOT NULL DEFAULT 'lectura',
  estado           ENUM('invitado','activo','baja') NOT NULL DEFAULT 'invitado',
  fecha_alta       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_miembro (grupo_id, usuario_id),
  CONSTRAINT fk_miembros_grupo   FOREIGN KEY (grupo_id)   REFERENCES grupos (id)   ON DELETE CASCADE,
  CONSTRAINT fk_miembros_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE configuraciones (
  clave            VARCHAR(50)  NOT NULL,
  valor            VARCHAR(255) NOT NULL,
  descripcion      VARCHAR(255) NULL,
  PRIMARY KEY (clave)
) ENGINE=InnoDB;

CREATE TABLE logs (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  clase            ENUM('error','aviso','info','seguridad') NOT NULL,
  usuario_id       INT UNSIGNED NULL,
  mensaje          TEXT         NOT NULL,
  ip               VARCHAR(45)  NULL,
  fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_logs_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- BLOQUE C3: cuentas, etiquetas y consejos
-- =============================================================
CREATE TABLE cuentas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NOT NULL,
  grupo_id         INT UNSIGNED NULL COMMENT 'NULL = cuenta personal',
  nombre           VARCHAR(100) NOT NULL,
  tipo             ENUM('efectivo','banco','tarjeta','ahorro') NOT NULL,
  saldo_inicial    DECIMAL(12,2) NOT NULL DEFAULT 0,
  activa           TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  CONSTRAINT fk_cuentas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
  CONSTRAINT fk_cuentas_grupo   FOREIGN KEY (grupo_id)   REFERENCES grupos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE etiquetas (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre           VARCHAR(50)  NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_etiquetas_nombre (nombre)
) ENGINE=InnoDB;

CREATE TABLE consejos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  titulo           VARCHAR(150) NOT NULL,
  contenido        TEXT         NOT NULL,
  autor_id         INT UNSIGNED NULL,
  publicado        TINYINT(1)   NOT NULL DEFAULT 0,
  fecha_publicacion DATETIME    NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_consejos_autor FOREIGN KEY (autor_id) REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- BLOQUE C2: categorias, presupuestos, transacciones y recibos
-- =============================================================
CREATE TABLE categorias (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  categoria_padre_id INT UNSIGNED NULL COMMENT 'ej: Supermercado -> Alimentacion',
  nombre           VARCHAR(50)  NOT NULL,
  tipo             ENUM('ingreso','gasto') NOT NULL,
  color            CHAR(7)      NULL,
  activa           TINYINT(1)   NOT NULL DEFAULT 1,
  PRIMARY KEY (id),
  UNIQUE KEY uq_categoria (categoria_padre_id, nombre),
  CONSTRAINT fk_categorias_padre FOREIGN KEY (categoria_padre_id) REFERENCES categorias (id)
) ENGINE=InnoDB;

CREATE TABLE presupuestos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NOT NULL COMMENT 'quien lo crea',
  grupo_id         INT UNSIGNED NULL COMMENT 'NULL = presupuesto personal',
  categoria_id     INT UNSIGNED NOT NULL,
  importe_limite   DECIMAL(12,2) NOT NULL,
  periodo          ENUM('semanal','mensual','anual') NOT NULL DEFAULT 'mensual',
  porcentaje_aviso TINYINT UNSIGNED NOT NULL DEFAULT 80,
  fecha_inicio     DATE         NOT NULL,
  fecha_fin        DATE         NULL,
  PRIMARY KEY (id),
  CONSTRAINT chk_pres_importe CHECK (importe_limite > 0),
  CONSTRAINT fk_pres_usuario   FOREIGN KEY (usuario_id)   REFERENCES usuarios (id),
  CONSTRAINT fk_pres_grupo     FOREIGN KEY (grupo_id)     REFERENCES grupos (id) ON DELETE CASCADE,
  CONSTRAINT fk_pres_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id)
) ENGINE=InnoDB;

CREATE TABLE transacciones (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NOT NULL COMMENT 'quien la registra',
  grupo_id         INT UNSIGNED NULL COMMENT 'NULL = movimiento personal',
  cuenta_id        INT UNSIGNED NOT NULL,
  categoria_id     INT UNSIGNED NOT NULL,
  tipo             ENUM('ingreso','gasto') NOT NULL,
  importe          DECIMAL(12,2) NOT NULL,
  fecha            DATE         NOT NULL,
  descripcion      VARCHAR(150) NOT NULL,
  notas            TEXT         NULL,
  fecha_creacion   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY idx_trans_usuario_fecha (usuario_id, fecha),
  CONSTRAINT chk_trans_importe CHECK (importe > 0),
  CONSTRAINT fk_trans_usuario   FOREIGN KEY (usuario_id)   REFERENCES usuarios (id),
  CONSTRAINT fk_trans_grupo     FOREIGN KEY (grupo_id)     REFERENCES grupos (id) ON DELETE CASCADE,
  CONSTRAINT fk_trans_cuenta    FOREIGN KEY (cuenta_id)    REFERENCES cuentas (id),
  CONSTRAINT fk_trans_categoria FOREIGN KEY (categoria_id) REFERENCES categorias (id)
) ENGINE=InnoDB;

-- etiquetas de cada transaccion (N:M, la usa C3)
CREATE TABLE transaccion_etiquetas (
  transaccion_id   INT UNSIGNED NOT NULL,
  etiqueta_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (transaccion_id, etiqueta_id),
  CONSTRAINT fk_te_transaccion FOREIGN KEY (transaccion_id) REFERENCES transacciones (id) ON DELETE CASCADE,
  CONSTRAINT fk_te_etiqueta    FOREIGN KEY (etiqueta_id)    REFERENCES etiquetas (id)     ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE recibos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  transaccion_id   INT UNSIGNED NOT NULL,
  ruta_archivo     VARCHAR(255) NOT NULL,
  nombre_original  VARCHAR(255) NOT NULL,
  tipo_mime        VARCHAR(50)  NOT NULL COMMENT 'image/jpeg, image/png, application/pdf',
  fecha_subida     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_recibos_transaccion FOREIGN KEY (transaccion_id) REFERENCES transacciones (id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =============================================================
-- BLOQUE C4: metas, vencimientos y avisos
-- =============================================================
CREATE TABLE metas_ahorro (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id       INT UNSIGNED NOT NULL,
  grupo_id         INT UNSIGNED NULL,
  nombre           VARCHAR(100) NOT NULL,
  importe_objetivo DECIMAL(12,2) NOT NULL,
  fecha_limite     DATE         NULL,
  estado           ENUM('en_progreso','completada','cancelada','vencida') NOT NULL DEFAULT 'en_progreso',
  fecha_creacion   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_metas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
  CONSTRAINT fk_metas_grupo   FOREIGN KEY (grupo_id)   REFERENCES grupos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE aportaciones_meta (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  meta_id          INT UNSIGNED NOT NULL,
  usuario_id       INT UNSIGNED NOT NULL,
  importe          DECIMAL(12,2) NOT NULL,
  fecha            DATE         NOT NULL,
  PRIMARY KEY (id),
  CONSTRAINT fk_aport_meta    FOREIGN KEY (meta_id)    REFERENCES metas_ahorro (id) ON DELETE CASCADE,
  CONSTRAINT fk_aport_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB;

CREATE TABLE vencimientos (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario_id        INT UNSIGNED NOT NULL,
  grupo_id          INT UNSIGNED NULL,
  concepto          VARCHAR(100) NOT NULL,
  importe           DECIMAL(12,2) NULL,
  fecha_vencimiento DATE         NOT NULL,
  dias_aviso        TINYINT UNSIGNED NOT NULL DEFAULT 3,
  pagado            TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  CONSTRAINT fk_venc_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
  CONSTRAINT fk_venc_grupo   FOREIGN KEY (grupo_id)   REFERENCES grupos (id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE avisos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  clase            ENUM('vencimiento','limite_presupuesto','meta','incidencia','consulta') NOT NULL,
  destinatario_id  INT UNSIGNED NULL COMMENT 'NULL = para los administradores',
  remitente_id     INT UNSIGNED NULL COMMENT 'NULL = lo genera el sistema',
  titulo           VARCHAR(100) NOT NULL,
  mensaje          TEXT         NOT NULL,
  leido            TINYINT(1)   NOT NULL DEFAULT 0,
  fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  CONSTRAINT fk_avisos_dest FOREIGN KEY (destinatario_id) REFERENCES usuarios (id) ON DELETE CASCADE,
  CONSTRAINT fk_avisos_rem  FOREIGN KEY (remitente_id)    REFERENCES usuarios (id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- =============================================================
-- Datos minimos de partida
-- =============================================================
INSERT INTO categorias (id, categoria_padre_id, nombre, tipo, color) VALUES
  (1, NULL, 'Alimentación',    'gasto',   '#F39C12'),
  (2, NULL, 'Transporte',      'gasto',   '#3498DB'),
  (3, NULL, 'Entretenimiento', 'gasto',   '#1ABC9C'),
  (4, NULL, 'Servicios',       'gasto',   '#2ECC71'),
  (5, NULL, 'Otros gastos',    'gasto',   '#9B59B6'),
  (6, NULL, 'Salario',         'ingreso', '#27AE60'),
  (7, NULL, 'Otros ingresos',  'ingreso', '#16A085'),
  (8, 1,    'Supermercado',    'gasto',   '#F39C12'),
  (9, 1,    'Restaurantes',    'gasto',   '#F39C12');

INSERT INTO configuraciones (clave, valor, descripcion) VALUES
  ('paginacion',         '10', 'Filas por pagina en los listados'),
  ('max_intentos_login', '5',  'Intentos fallidos antes de bloquear'),
  ('dias_retencion_avisos', '30', 'Dias para borrar avisos ya leidos');

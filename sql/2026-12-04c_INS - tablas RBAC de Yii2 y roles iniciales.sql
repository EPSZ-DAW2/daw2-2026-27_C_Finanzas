-- ---------------------------------------------------------------
-- Proyecto DAW2 2026-27 - Equipo C - Control de Finanzas
-- Tablas del RBAC de Yii2 (DbManager) y roles iniciales.
-- Aplicar DESPUES de los scripts "a_BD" y "b_INS".
--
-- La estructura es la misma que crea la migracion oficial de Yii2
-- (librerias/vendor/yiisoft/yii2/rbac/migrations/schema-mysql.sql),
-- asi no hace falta usar la consola "yii migrate".
-- Los permisos concretos de cada rol los define C1.
-- ---------------------------------------------------------------
USE daw2_2627_C_finanzas;

drop table if exists `auth_assignment`;
drop table if exists `auth_item_child`;
drop table if exists `auth_item`;
drop table if exists `auth_rule`;

create table `auth_rule`
(
   `name`                 varchar(64) not null,
   `data`                 blob,
   `created_at`           integer,
   `updated_at`           integer,
    primary key (`name`)
) engine InnoDB;

create table `auth_item`
(
   `name`                 varchar(64) not null,
   `type`                 smallint not null,
   `description`          text,
   `rule_name`            varchar(64),
   `data`                 blob,
   `created_at`           integer,
   `updated_at`           integer,
   primary key (`name`),
   foreign key (`rule_name`) references `auth_rule` (`name`) on delete set null on update cascade,
   key `type` (`type`)
) engine InnoDB;

create table `auth_item_child`
(
   `parent`               varchar(64) not null,
   `child`                varchar(64) not null,
   primary key (`parent`, `child`),
   foreign key (`parent`) references `auth_item` (`name`) on delete cascade on update cascade,
   foreign key (`child`) references `auth_item` (`name`) on delete cascade on update cascade
) engine InnoDB;

create table `auth_assignment`
(
   `item_name`            varchar(64) not null,
   `user_id`              varchar(64) not null,
   `created_at`           integer,
   primary key (`item_name`, `user_id`),
   foreign key (`item_name`) references `auth_item` (`name`) on delete cascade on update cascade,
   key `auth_assignment_user_id_idx` (`user_id`)
) engine InnoDB;

-- Roles (type = 1). El invitado (guest) no se guarda: en Yii2 es
-- cualquier usuario sin login ("?" en las reglas de acceso).
INSERT INTO auth_item (name, type, description, created_at, updated_at) VALUES
  ('normal',   1, 'Usuario registrado: sus finanzas personales',        UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('gestor',   1, 'Gestor de grupo / familia: grupos compartidos',      UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('admin',    1, 'Administrador del portal: usuarios, categorías...',  UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('sysadmin', 1, 'Administrador del sistema: acceso total',            UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Herencia: cada rol tiene también lo del rol de debajo
INSERT INTO auth_item_child (parent, child) VALUES
  ('gestor',   'normal'),
  ('admin',    'normal'),
  ('sysadmin', 'gestor'),
  ('sysadmin', 'admin');

-- Roles de los usuarios de prueba (user_id = usuarios.id)
INSERT INTO auth_assignment (item_name, user_id, created_at) VALUES
  ('sysadmin', '1', UNIX_TIMESTAMP()),
  ('admin',    '2', UNIX_TIMESTAMP()),
  ('gestor',   '3', UNIX_TIMESTAMP()),
  ('normal',   '4', UNIX_TIMESTAMP()),
  ('normal',   '5', UNIX_TIMESTAMP()),
  ('normal',   '6', UNIX_TIMESTAMP());

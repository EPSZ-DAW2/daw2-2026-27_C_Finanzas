-- -----------------------------------------------------------------------------
-- Proyecto en Grupo DAW2 2026-27 - Equipo C (Proyecto_2026-27_C)
-- Aplicación: Control de Finanzas.
--
-- CLASE "INS": datos de prueba iniciales y roles RBAC.
-- Aplicar DESPUÉS de "2026-12-04a_BD - estructura inicial control de finanzas.sql".
--
-- Usuarios de prueba (contraseña de todos: Clave1234, cifrada como
-- Yii::$app->security->generatePasswordHash()):
--   1 sysadmin@finanzas.test  -> rol sysadmin
--   2 admin@finanzas.test     -> rol admin
--   3 laura@finanzas.test     -> rol gestor (gestora del grupo "Familia García")
--   4 carlos@finanzas.test    -> rol normal (colaborador del grupo)
-- El invitado (guest) no se guarda: es cualquier visitante sin login.
-- -----------------------------------------------------------------------------

USE `daw2_2627_C_finanzas`;

-- =============================================================================
-- RBAC: roles y jerarquía (auth_item type 1 = Rol)
-- =============================================================================
INSERT INTO `auth_item` (`name`, `type`, `description`, `created_at`, `updated_at`) VALUES
  ('normal',   1, 'Usuario registrado: gestiona sus finanzas personales.',            UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('gestor',   1, 'Gestor de grupo / familia: crea grupos e invita miembros.',         UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('admin',    1, 'Administrador del portal: usuarios, categorías, consejos, avisos.', UNIX_TIMESTAMP(), UNIX_TIMESTAMP()),
  ('sysadmin', 1, 'Administrador del sistema: acceso total, RBAC, logs y copias.',     UNIX_TIMESTAMP(), UNIX_TIMESTAMP());

-- Cada rol hereda lo del rol inferior.
INSERT INTO `auth_item_child` (`parent`, `child`) VALUES
  ('gestor',   'normal'),
  ('admin',    'normal'),
  ('sysadmin', 'gestor'),
  ('sysadmin', 'admin');

-- =============================================================================
-- USUARIOS
-- =============================================================================
INSERT INTO `usuarios` (`id`, `email`, `password`, `nick`, `nombre`, `apellidos`, `auth_key`, `confirmado`, `fecha_acceso`) VALUES
  (1, 'sysadmin@finanzas.test', '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'sysadmin', 'Sysadmin', 'Prueba',       'key-sysadmin-0000000000000000001', 1, NULL),
  (2, 'admin@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'admin',    'Admin',    'Portal',       'key-admin-000000000000000000002',  1, NULL),
  (3, 'laura@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'laura',    'Laura',    'García Pérez', 'key-laura-000000000000000000003',  1, '2026-12-04 20:15:00'),
  (4, 'carlos@finanzas.test',   '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'carlos',   'Carlos',   'García Ruiz',  'key-carlos-00000000000000000004',  1, '2026-12-03 18:40:00');

-- Roles de cada usuario (user_id = usuarios.id como texto)
INSERT INTO `auth_assignment` (`item_name`, `user_id`, `created_at`) VALUES
  ('sysadmin', '1', UNIX_TIMESTAMP()),
  ('admin',    '2', UNIX_TIMESTAMP()),
  ('gestor',   '3', UNIX_TIMESTAMP()),
  ('normal',   '4', UNIX_TIMESTAMP());

-- =============================================================================
-- GRUPO COMPARTIDO (C1)
-- =============================================================================
INSERT INTO `grupos` (`id`, `nombre`, `descripcion`, `divisa`, `gestor_usuario_id`, `crea_usuario_id`) VALUES
  (1, 'Familia García', 'Gastos comunes de casa.', 'EUR', 3, 3);

-- Permisos: L=Lectura, C=Colaborador, G=Gestor · Estados: I=Invitado, A=Activo, B=Baja
INSERT INTO `grupos_miembros` (`grupo_id`, `usuario_id`, `clase_permiso_id`, `clase_estado_id`, `fecha_invitacion`, `fecha_alta`) VALUES
  (1, 3, 'G', 'A', '2026-11-01 10:00:00', '2026-11-01 10:00:00'),
  (1, 4, 'C', 'A', '2026-11-01 10:05:00', '2026-11-01 12:30:00');

-- =============================================================================
-- CUENTAS, ETIQUETAS Y CONSEJOS (C3)
-- Clases de cuenta: E=Efectivo, B=Banco, T=Tarjeta, A=Ahorro, O=Otra
-- =============================================================================
INSERT INTO `cuentas` (`id`, `usuario_id`, `grupo_id`, `nombre`, `clase_cuenta_id`, `saldo_inicial`, `crea_usuario_id`) VALUES
  (1, 3, NULL, 'Efectivo Laura',    'E',  150.00, 3),
  (2, 3, NULL, 'Banco Laura',       'B', 2500.00, 3),
  (3, 4, NULL, 'Tarjeta Carlos',    'T',    0.00, 4),
  (4, 3, 1,    'Cuenta común casa', 'B', 1200.00, 3),
  (5, 3, NULL, 'Ahorro Laura',      'A',    0.00, 3);

INSERT INTO `etiquetas` (`id`, `nombre`, `color`, `revisada`) VALUES
  (1, 'viaje',   '#0d6efd', 1),
  (2, 'regalo',  '#d63384', 1),
  (3, 'urgente', '#dc3545', 1),
  (4, 'trabajo', '#6c757d', 1);

INSERT INTO `consejos` (`titulo`, `categoria`, `resumen`, `contenido`, `visible`, `fecha_publicacion`, `crea_usuario_id`) VALUES
  ('La regla 50/30/20', 'Presupuestos', 'Una forma sencilla de repartir tus ingresos.',
   'Reparte tus ingresos netos: 50 % para necesidades, 30 % para deseos y 20 % para ahorro.', 1, '2026-11-20 10:00:00', 2),
  ('Crea un fondo de emergencia', 'Ahorro', 'Prepárate para los imprevistos.',
   'Intenta ahorrar el equivalente a tres meses de gastos para poder afrontar imprevistos.', 1, '2026-11-25 10:00:00', 2),
  ('Revisa tus suscripciones', 'Ahorro', NULL,
   'Borrador pendiente de publicar.', 0, NULL, 2);

-- =============================================================================
-- TRANSACCIONES, RECIBOS Y PRESUPUESTOS (C2)
-- Categorías base: 1 Alimentación, 2 Transporte, 3 Entretenimiento, 4 Servicios,
-- 5 Otros gastos, 6 Salario, 7 Otros ingresos, 8 Supermercado, 9 Restaurantes.
-- Clase de movimiento: I=Ingreso, G=Gasto.
-- =============================================================================
INSERT INTO `transacciones` (`id`, `usuario_id`, `grupo_id`, `cuenta_id`, `categoria_id`, `clase_movimiento_id`, `importe`, `fecha`, `descripcion`, `crea_usuario_id`) VALUES
  (1,  3, NULL, 2, 6, 'I', 1850.00, '2026-11-01', 'Nómina noviembre',      3),
  (2,  3, NULL, 2, 8, 'G',   62.40, '2026-11-03', 'Supermercado',          3),
  (3,  3, NULL, 1, 2, 'G',   20.00, '2026-11-05', 'Bono de autobús',       3),
  (4,  3, NULL, 2, 3, 'G',   15.99, '2026-11-07', 'Netflix',               3),
  (5,  3, NULL, 1, 9, 'G',   34.50, '2026-11-14', 'Cena con amigos',       3),
  (6,  3, NULL, 2, 8, 'G',   88.10, '2026-11-21', 'Supermercado',          3),
  (7,  4, NULL, 3, 2, 'G',   45.00, '2026-11-10', 'Gasolina',              4),
  (8,  4, NULL, 3, 7, 'I',  300.00, '2026-11-15', 'Trabajo por horas',     4),
  (9,  3, 1,    4, 4, 'G',   39.90, '2026-11-20', 'Internet de casa',      3),
  (10, 3, 1,    4, 4, 'G',   72.35, '2026-11-25', 'Factura de la luz',     3),
  (11, 4, 1,    4, 8, 'G',  120.75, '2026-11-28', 'Compra grande del mes', 4),
  (12, 3, NULL, 2, 6, 'I', 1850.00, '2026-12-01', 'Nómina diciembre',      3),
  (13, 3, NULL, 2, 3, 'G',   15.99, '2026-12-01', 'Netflix',               3),
  (14, 3, NULL, 2, 8, 'G',   54.20, '2026-12-02', 'Supermercado',          3),
  (15, 3, NULL, 1, 3, 'G',   18.50, '2026-12-03', 'Cine',                  3),
  (16, 4, NULL, 3, 3, 'G',   60.00, '2026-12-03', 'Entradas concierto',    4);

-- Etiquetas de las transacciones (N:M)
INSERT INTO `transacciones_etiquetas` (`transaccion_id`, `etiqueta_id`) VALUES
  (5, 2), (7, 4), (11, 3), (16, 2);

-- Recibos: "nombre" es el fichero interno guardado en la carpeta custodiada.
INSERT INTO `transacciones_recibos` (`transaccion_id`, `nombre`, `nombre_original`, `tipo_mime`, `tamanio`, `orden`, `crea_usuario_id`) VALUES
  (2,  'recibo_000002_1.jpg', 'ticket_super.jpg', 'image/jpeg',      184320, 1, 3),
  (10, 'recibo_000010_1.pdf', 'factura_luz.pdf',  'application/pdf',  96512, 1, 3);

-- Presupuestos. Periodo: S=Semanal, M=Mensual, A=Anual.
INSERT INTO `presupuestos` (`id`, `usuario_id`, `grupo_id`, `categoria_id`, `importe_limite`, `clase_periodo_id`, `porcentaje_aviso`, `fecha_inicio`, `crea_usuario_id`) VALUES
  (1, 3, NULL, 1, 300.00, 'M', 80, '2026-11-01', 3),
  (2, 3, NULL, 2,  60.00, 'M', 80, '2026-11-01', 3),
  (3, 3, NULL, 3,  40.00, 'M', 80, '2026-11-01', 3),
  (4, 3, 1,    4, 150.00, 'M', 80, '2026-11-01', 3),
  (5, 4, NULL, 3,  50.00, 'S', 80, '2026-12-01', 4);

-- =============================================================================
-- METAS, VENCIMIENTOS, AVISOS E INFORMES (C4)
-- Estado de meta: P=En progreso, C=Completada, X=Cancelada, V=Vencida.
-- Periodicidad: U=Único, M=Mensual, T=Trimestral, A=Anual.
-- =============================================================================
INSERT INTO `metas` (`id`, `usuario_id`, `grupo_id`, `cuenta_id`, `nombre`, `descripcion`, `importe_objetivo`, `fecha_limite`, `clase_estado_id`, `crea_usuario_id`) VALUES
  (1, 3, NULL, 5,    'Viaje a Europa',      'Viaje de verano.',        2000.00, '2026-12-31', 'P', 3),
  (2, 4, NULL, NULL, 'Comprar un portátil', NULL,                      1000.00, '2027-06-30', 'P', 4),
  (3, 3, 1,    4,    'Sofá nuevo',          'Para el salón de casa.',   600.00, '2027-03-31', 'P', 3);

INSERT INTO `metas_aportaciones` (`meta_id`, `usuario_id`, `importe`, `fecha`) VALUES
  (1, 3, 500.00, '2026-10-01'),
  (1, 3, 700.00, '2026-11-01'),
  (2, 4, 300.00, '2026-11-15'),
  (3, 3, 100.00, '2026-11-20'),
  (3, 4,  50.00, '2026-11-28');

INSERT INTO `vencimientos` (`id`, `usuario_id`, `grupo_id`, `categoria_id`, `cuenta_id`, `concepto`, `importe`, `fecha_vencimiento`, `clase_periodicidad_id`, `dias_aviso`, `pagado`, `fecha_pago`, `transaccion_id`, `crea_usuario_id`) VALUES
  (1, 3, NULL, 5, 2, 'Pago de tarjeta',   230.00, '2026-12-15', 'M', 3, 0, NULL,         NULL, 3),
  (2, 3, 1,    4, 4, 'Internet de casa',   39.90, '2026-12-20', 'M', 3, 0, NULL,         NULL, 3),
  (3, 4, NULL, 2, 3, 'Seguro del coche',  310.00, '2027-01-10', 'A', 7, 0, NULL,         NULL, 4),
  (4, 3, 1,    4, 4, 'Factura de la luz',  72.35, '2026-11-25', 'M', 3, 1, '2026-11-25', 10,   3);

-- Clase de aviso: V=Vencimiento, P=Presupuesto, M=Meta, I=Incidencia, C=Consulta, N=Notificación
INSERT INTO `usuarios_avisos` (`clase_aviso_id`, `titulo`, `texto`, `destino_usuario_id`, `origen_usuario_id`, `grupo_id`, `presupuesto_id`, `vencimiento_id`, `meta_id`, `fecha_lectura`) VALUES
  ('P', 'Te acercas a tu límite', 'Llevas el 86 % de tu presupuesto de Entretenimiento de diciembre (34,49 de 40,00 EUR).', 3, NULL, NULL, 3,    NULL, NULL, NULL),
  ('V', 'Pago próximo',           'El pago de tu tarjeta vence el 15 de diciembre.',                                        3, NULL, NULL, NULL, 1,    NULL, NULL),
  ('M', 'Meta en progreso',       'Has alcanzado el 60 % de tu meta "Viaje a Europa".',                                     3, NULL, NULL, NULL, NULL, 1,    '2026-12-02 09:00:00'),
  ('C', 'Duda con categorías',    '¿Puedo crear mis propias subcategorías?',                                                NULL, 4, NULL, NULL, NULL, NULL, NULL),
  ('I', 'Error al subir recibo',  'Al subir un PDF grande me sale un error.',                                               NULL, 4, NULL, NULL, NULL, NULL, NULL);

-- Informe de noviembre de Laura (movimientos personales):
-- ingresos 1850,00 - gastos 220,99 = balance 1629,01
INSERT INTO `informes` (`usuario_id`, `grupo_id`, `clase_periodo_id`, `fecha_desde`, `fecha_hasta`, `total_ingresos`, `total_gastos`, `balance_neto`, `fichero`) VALUES
  (3, NULL, 'M', '2026-11-01', '2026-11-30', 1850.00, 220.99, 1629.01, NULL);

-- =============================================================================
-- REGISTROS (LOG) de ejemplo (C1). Clases: E, A, I, S, D
-- =============================================================================
INSERT INTO `registros` (`clase_log_id`, `modulo`, `texto`, `usuario_id`, `ip`) VALUES
  ('I', 'login', 'Inicio de sesión correcto.',                         3,    '127.0.0.1'),
  ('S', 'login', 'Intento de acceso fallido para carlos@finanzas.test.', NULL, '127.0.0.1');

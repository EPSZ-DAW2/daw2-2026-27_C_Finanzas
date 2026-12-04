-- ---------------------------------------------------------------
-- Proyecto DAW2 2026-27 - Equipo C - Control de Finanzas
-- Datos de prueba iniciales para que todos puedan empezar.
-- Aplicar DESPUES de "2026-12-04a_BD - estructura inicial ...".
--
-- Todos los usuarios de prueba tienen la contraseña: Clave1234
-- (hash generado igual que Yii::$app->security->generatePasswordHash)
-- Los roles RBAC (sysadmin, admin, gestor, normal) los asigna C1
-- con auth_assignment cuando tenga creado el RBAC.
-- ---------------------------------------------------------------
USE daw2_2627_C_finanzas;

-- Usuarios: 1 sysadmin, 1 admin, 1 gestor, 2 normales, 1 pendiente
INSERT INTO usuarios (id, email, password, nombre, apellidos, auth_key, activo, bloqueado) VALUES
  (1, 'sysadmin@finanzas.test', '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Sysadmin', 'Prueba', 'key-sysadmin-0000000000000000001', 1, 0),
  (2, 'admin@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Admin',    'Portal', 'key-admin-000000000000000000002',  1, 0),
  (3, 'laura@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Laura',    'García', 'key-laura-000000000000000000003',  1, 0),
  (4, 'carlos@finanzas.test',   '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Carlos',   'García', 'key-carlos-00000000000000000004',  1, 0),
  (5, 'marta@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Marta',    'López',  'key-marta-000000000000000000005',  1, 0),
  (6, 'nuevo@finanzas.test',    '$2y$13$p/IgzYM3.dRXc9F3OdLdduL4jrQgoRLCNnTHVpQeEOLE0M8p0K9Sq', 'Usuario',  'Nuevo',  'key-nuevo-000000000000000000006',  0, 0);

-- Grupo compartido: Laura (gestora) y Carlos
INSERT INTO grupos (id, nombre, descripcion, gestor_id) VALUES
  (1, 'Familia García', 'Gastos de casa compartidos', 3);

INSERT INTO grupo_miembros (grupo_id, usuario_id, permiso, estado) VALUES
  (1, 3, 'edicion', 'activo'),
  (1, 4, 'lectura', 'activo');

-- Cuentas (C3)
INSERT INTO cuentas (id, usuario_id, grupo_id, nombre, tipo, saldo_inicial) VALUES
  (1, 3, NULL, 'Efectivo Laura',   'efectivo', 150.00),
  (2, 3, NULL, 'Banco Laura',      'banco',   2500.00),
  (3, 4, NULL, 'Tarjeta Carlos',   'tarjeta',    0.00),
  (4, 3, 1,    'Cuenta común casa','banco',   1200.00),
  (5, 5, NULL, 'Banco Marta',      'banco',    800.00);

INSERT INTO etiquetas (id, nombre) VALUES
  (1, 'viaje'), (2, 'regalo'), (3, 'urgente'), (4, 'trabajo');

INSERT INTO consejos (titulo, contenido, autor_id, publicado, fecha_publicacion) VALUES
  ('La regla 50/30/20', 'Reparte tus ingresos: 50 % necesidades, 30 % deseos y 20 % ahorro.', 2, 1, '2026-11-20 10:00:00'),
  ('Crea un fondo de emergencia', 'Intenta ahorrar el equivalente a 3 meses de gastos para imprevistos.', 2, 1, '2026-11-25 10:00:00'),
  ('Revisa tus suscripciones', 'Borrador pendiente de publicar.', 2, 0, NULL);

-- Transacciones (C2). Categorías de la estructura inicial:
-- 1 Alimentación, 2 Transporte, 3 Entretenimiento, 4 Servicios, 5 Otros gastos,
-- 6 Salario, 7 Otros ingresos, 8 Supermercado, 9 Restaurantes
INSERT INTO transacciones (id, usuario_id, grupo_id, cuenta_id, categoria_id, tipo, importe, fecha, descripcion) VALUES
  (1,  3, NULL, 2, 6, 'ingreso', 1850.00, '2026-11-01', 'Nómina noviembre'),
  (2,  3, NULL, 2, 8, 'gasto',     62.40, '2026-11-03', 'Supermercado'),
  (3,  3, NULL, 1, 2, 'gasto',     20.00, '2026-11-05', 'Bono de autobús'),
  (4,  3, NULL, 2, 3, 'gasto',     15.99, '2026-11-07', 'Netflix'),
  (5,  3, NULL, 1, 9, 'gasto',     34.50, '2026-11-14', 'Cena con amigos'),
  (6,  3, NULL, 2, 8, 'gasto',     88.10, '2026-11-21', 'Supermercado'),
  (7,  4, NULL, 3, 2, 'gasto',     45.00, '2026-11-10', 'Gasolina'),
  (8,  4, NULL, 3, 7, 'ingreso',  300.00, '2026-11-15', 'Trabajo por horas'),
  (9,  3, 1,    4, 4, 'gasto',     39.90, '2026-11-20', 'Internet de casa'),
  (10, 3, 1,    4, 4, 'gasto',     72.35, '2026-11-25', 'Factura de la luz'),
  (11, 4, 1,    4, 8, 'gasto',    120.75, '2026-11-28', 'Compra grande del mes'),
  (12, 3, NULL, 2, 6, 'ingreso', 1850.00, '2026-12-01', 'Nómina diciembre'),
  (13, 3, NULL, 2, 8, 'gasto',     54.20, '2026-12-02', 'Supermercado'),
  (14, 5, NULL, 5, 6, 'ingreso', 1200.00, '2026-12-01', 'Nómina diciembre'),
  (15, 5, NULL, 5, 3, 'gasto',     60.00, '2026-12-03', 'Entradas concierto'),
  (16, 3, NULL, 2, 3, 'gasto',     15.99, '2026-12-01', 'Netflix'),
  (17, 3, NULL, 1, 3, 'gasto',     18.50, '2026-12-03', 'Cine');

INSERT INTO transaccion_etiquetas (transaccion_id, etiqueta_id) VALUES
  (5, 2), (7, 4), (15, 2), (11, 3);

INSERT INTO recibos (transaccion_id, ruta_archivo, nombre_original, tipo_mime) VALUES
  (2,  'uploads/recibos/ejemplo-super.jpg', 'ticket_super.jpg', 'image/jpeg'),
  (10, 'uploads/recibos/ejemplo-luz.pdf',   'factura_luz.pdf',  'application/pdf');

-- Presupuestos (C2): personales de Laura y uno compartido del grupo
INSERT INTO presupuestos (usuario_id, grupo_id, categoria_id, importe_limite, periodo, porcentaje_aviso, fecha_inicio) VALUES
  (3, NULL, 1, 300.00, 'mensual', 80, '2026-11-01'),
  (3, NULL, 2,  60.00, 'mensual', 80, '2026-11-01'),
  (3, NULL, 3,  40.00, 'mensual', 90, '2026-11-01'),
  (3, 1,    4, 150.00, 'mensual', 80, '2026-11-01'),
  (5, NULL, 3,  50.00, 'semanal', 80, '2026-12-01');

-- Metas de ahorro y aportaciones (C4)
INSERT INTO metas_ahorro (id, usuario_id, grupo_id, nombre, importe_objetivo, fecha_limite, estado) VALUES
  (1, 3, NULL, 'Viaje a Europa',   2000.00, '2026-12-31', 'en_progreso'),
  (2, 4, NULL, 'Comprar un portátil', 1000.00, '2027-06-30', 'en_progreso'),
  (3, 3, 1,    'Sofá nuevo',        600.00, '2027-03-31', 'en_progreso');

INSERT INTO aportaciones_meta (meta_id, usuario_id, importe, fecha) VALUES
  (1, 3, 500.00, '2026-10-01'),
  (1, 3, 700.00, '2026-11-01'),
  (2, 4, 300.00, '2026-11-15'),
  (3, 3, 100.00, '2026-11-20'),
  (3, 4,  50.00, '2026-11-28');

-- Vencimientos (C4)
INSERT INTO vencimientos (usuario_id, grupo_id, concepto, importe, fecha_vencimiento, dias_aviso, pagado) VALUES
  (3, NULL, 'Pago de tarjeta',       230.00, '2026-12-15', 3, 0),
  (3, 1,    'Internet de casa',       39.90, '2026-12-20', 3, 0),
  (4, NULL, 'Seguro del coche',      310.00, '2027-01-10', 7, 0),
  (3, 1,    'Factura de la luz',      72.35, '2026-11-25', 3, 1);

-- Avisos (C4)
INSERT INTO avisos (clase, destinatario_id, remitente_id, titulo, mensaje, leido) VALUES
  ('limite_presupuesto', 3,    NULL, 'Te acercas a tu límite', 'Llevas el 86 % de tu presupuesto de Entretenimiento de diciembre.', 0),
  ('vencimiento',        3,    NULL, 'Pago próximo', 'El pago de tu tarjeta vence el 15 de diciembre.', 0),
  ('meta',               3,    NULL, 'Meta en progreso', 'Has alcanzado el 60 % de tu meta Viaje a Europa.', 1),
  ('consulta',           NULL, 5,    'Duda con categorías', '¿Puedo crear mis propias subcategorías?', 0),
  ('incidencia',         NULL, 4,    'Error al subir recibo', 'Al subir un PDF grande me sale un error.', 0);

INSERT INTO logs (clase, usuario_id, mensaje, ip) VALUES
  ('info',      3,    'Inicio de sesión correcto', '127.0.0.1'),
  ('seguridad', NULL, 'Intento de login fallido para carlos@finanzas.test', '127.0.0.1');

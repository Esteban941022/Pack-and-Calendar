-- =====================================================================
--  PACK AND CALENDAR - Datos iniciales y de prueba
--  Contraseña de todos los usuarios: PackCal2026*
-- =====================================================================
SET NAMES utf8mb4;
USE pack_and_calendar;

SET @h = '$2y$10$HTxEvyi.QCCybC/tTiJW0.xbkCt8CK6/n1wauQ3.yp95fRVWYv7rO';
INSERT INTO usuario (nombres, apellidos, correo, contrasena_hash, rol, telefono) VALUES
 ('Laura',  'Méndez Rojas',  'admin@packandservices.com',    @h, 'Administrador', '3001112233'),
 ('Andrés', 'Pinzón Vega',   'auxiliar@packandservices.com', @h, 'Auxiliar',      '3002223344'),
 ('Carlos', 'Ramírez Ortiz', 'tecnico@packandservices.com',  @h, 'Tecnico',       '3003334455'),
 ('Jhon',   'Suárez Díaz',   'tecnico2@packandservices.com', @h, 'Tecnico',       '3004445566');

INSERT INTO cliente (tipo_documento, num_documento, razon_social, nombre_contacto, telefono, correo, direccion, ciudad, estado, fecha_registro, id_usuario_registro) VALUES
 ('NIT', '900456123-1', 'Alimentos La Sabana S.A.S.', 'Marta Gómez',    '6017452310', 'compras@lasabana.com.co',          'Cra 68 # 13-45 Bodega 3',  'Bogotá',   'Activo',   '2026-10-05 09:00:00', 1),
 ('NIT', '901234567-8', 'Plásticos Andinos Ltda.',    'Jorge Castaño',  '6014128899', 'mantenimiento@plasticosandinos.co','Calle 17 # 69-20',         'Bogotá',   'Activo',   '2026-10-06 09:00:00', 1),
 ('NIT', '830112233-4', 'Empaques del Valle S.A.',    'Diana Lozano',   '6024856677', 'planta@empaquesvalle.com',         'Autopista Sur # 10-55',    'Cali',     'Activo',   '2026-10-07 09:00:00', 1),
 ('CC',  '79845612',    'Panadería El Trigal',        'Luis Herrera',   '3104567890', 'eltrigal@gmail.com',               'Calle 45 Sur # 23-10',     'Soacha',   'Activo',   '2026-10-08 09:00:00', 1),
 ('NIT', '900987654-3', 'Lácteos Santa Inés S.A.S.',  'Paola Ruiz',     '6018234455', 'operaciones@santaines.co',         'Km 3 vía Chía-Cajicá',     'Chía',     'Activo',   '2026-10-09 09:00:00', 1),
 ('NIT', '901555222-0', 'Textiles Medellín S.A.S.',   'Camilo Arango',  '6044443322', 'gerencia@texmed.co',               'Cra 50 # 30-12',           'Medellín', 'Inactivo', '2026-10-10 09:00:00', 1);
INSERT INTO auditoria_cliente (id_cliente, id_usuario, fecha, accion, valor_nuevo)
SELECT id_cliente, 1, fecha_registro, 'Creacion', CONCAT(tipo_documento, ' ', num_documento) FROM cliente;

INSERT INTO equipo (codigo, tipo, marca, modelo, num_serie, ubicacion, fecha_instalacion, estado, id_cliente, fecha_registro, id_usuario_registro) VALUES
 ('EQ-0000001', 'Empacadora vertical',   'Bosch',     'SVE 2510',      'BSV-25-77812',  'Planta 1 - línea de granos', '2026-03-12', 'Operativo',         1, '2026-03-10 08:00:00', 1),
 ('EQ-0000002', 'Selladora de bandejas', 'Multivac',  'T 300',         'MVT-300-1192',  'Planta 1 - cárnicos',        '2025-11-20', 'En mantenimiento',  1, '2026-03-10 08:10:00', 1),
 ('EQ-0000003', 'Banda transportadora',  'Interroll', 'CM-2000',       'INT-CM-55301',  'Bodega 3',                   '2025-06-01', 'Operativo',         1, '2026-03-10 08:20:00', 1),
 ('EQ-0000004', 'Inyectora de plástico', 'Engel',     'Victory 200',   'ENG-V200-0931', 'Nave A',                     '2024-09-15', 'Operativo',         2, '2026-04-02 10:00:00', 1),
 ('EQ-0000005', 'Termoformadora',        'Illig',     'RDM 70K',       'ILL-RDM-4410',  'Nave B',                     '2023-02-10', 'Fuera de servicio', 2, '2026-04-02 10:10:00', 1),
 ('EQ-0000006', 'Encartonadora',         'Krones',    'Variopac',      'KRO-VP-8820',   'Línea final',                '2026-05-15', 'Operativo',         3, '2026-05-14 09:00:00', 1),
 ('EQ-0000007', 'Pasteurizador',         'Tetra Pak', 'Pasteurizer D', 'TP-PD-33019',   'Sala de proceso',            '2025-08-01', 'Operativo',         5, '2026-06-01 09:00:00', 1),
 ('EQ-0000008', 'Dosificadora',          'Ilapak',    'Vegatronic 2000','ILA-VG-2000-7', 'Bodega Pack and Services',  NULL,         'Operativo',         NULL, '2026-11-02 11:00:00', 2);
INSERT INTO equipo_asociacion (id_equipo, id_cliente, fecha_inicio, motivo, id_usuario)
SELECT id_equipo, id_cliente, fecha_registro, 'Asociación inicial al registrar el equipo', 1 FROM equipo WHERE id_cliente IS NOT NULL;
INSERT INTO auditoria_equipo (id_equipo, id_usuario, fecha, accion, valor_nuevo)
SELECT id_equipo, id_usuario_registro, fecha_registro, 'Creacion', CONCAT(codigo, ' / ', num_serie) FROM equipo;

INSERT INTO servicio (codigo, tipo, prioridad, descripcion, fecha_solicitud, fecha_programada, estado, id_cliente, id_equipo, id_tecnico, fecha_inicio, fecha_fin, trabajo_realizado, id_usuario_registro) VALUES
 ('SRV-0000001', 'Instalación',              'Alta',  'Instalación y puesta en marcha de empacadora vertical', '2026-03-05 09:00:00', '2026-03-12', 'Finalizado', 1, 1, 3, '2026-03-12 08:00:00', '2026-03-12 16:00:00', 'Equipo instalado y probado con producto', 1),
 ('SRV-0000002', 'Mantenimiento preventivo', 'Media', 'Mantenimiento preventivo trimestral de empacadora',     '2026-06-10 09:00:00', '2026-06-18', 'Finalizado', 1, 1, 3, '2026-06-18 08:00:00', '2026-06-18 12:00:00', 'Cambio de correas y lubricación', 1),
 ('SRV-0000003', 'Diagnóstico',              'Alta',  'Diagnóstico por fuga de vacío en selladora',            '2026-08-03 10:00:00', '2026-08-04', 'Finalizado', 1, 2, 4, '2026-08-04 09:00:00', '2026-08-04 11:00:00', 'Fuga en empaque de cámara', 1),
 ('SRV-0000004', 'Mantenimiento correctivo', 'Alta',  'Cambio de resistencia de sellado',                      '2026-08-05 10:00:00', '2026-08-11', 'Finalizado', 1, 2, 4, '2026-08-11 08:00:00', '2026-08-11 15:00:00', 'Resistencia reemplazada', 1),
 ('SRV-0000005', 'Asesoría',                 'Baja',  'Asesoría para ampliación de línea de granos',           '2026-09-15 10:00:00', '2026-09-22', 'Finalizado', 1, NULL, 3, '2026-09-22 09:00:00', '2026-09-22 11:00:00', 'Propuesta de ampliación entregada', 1),
 ('SRV-0000006', 'Mantenimiento correctivo', 'Alta',  'Selladora no alcanza temperatura de sellado',           '2026-11-20 08:30:00', '2026-11-25', 'Programado', 1, 2, 4, NULL, NULL, NULL, 2),
 ('SRV-0000007', 'Mantenimiento correctivo', 'Alta',  'Reparación de husillo de inyección',                    '2026-07-25 10:00:00', '2026-07-30', 'Finalizado', 2, 4, 4, '2026-07-30 08:00:00', '2026-07-30 17:00:00', 'Husillo rectificado', 1),
 ('SRV-0000008', 'Diagnóstico',              'Media', 'Termoformadora no calienta',                            '2026-10-27 10:00:00', NULL,         'Pendiente',  2, 5, NULL, NULL, NULL, NULL, 2),
 ('SRV-0000009', 'Instalación',              'Media', 'Instalación de encartonadora',                          '2026-05-10 10:00:00', '2026-05-15', 'Finalizado', 3, 6, 4, '2026-05-15 08:00:00', '2026-05-15 17:00:00', 'Equipo instalado', 1),
 ('SRV-0000010', 'Mantenimiento preventivo', 'Media', 'Revisión semestral de pasteurizador',                   '2026-08-28 10:00:00', '2026-09-03', 'Finalizado', 5, 7, 3, '2026-09-03 08:00:00', '2026-09-03 12:00:00', 'Sin novedades', 1),
 ('SRV-0000011', 'Mantenimiento preventivo', 'Baja',  'Mantenimiento preventivo de banda transportadora',      '2026-11-18 09:00:00', NULL,         'Pendiente',  1, 3, NULL, NULL, NULL, NULL, 2);
INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, fecha, observacion, id_usuario)
SELECT id_servicio, NULL, 'Pendiente', fecha_solicitud, 'Servicio registrado', id_usuario_registro FROM servicio;
INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, fecha, observacion, id_usuario)
SELECT id_servicio, 'Pendiente', 'Programado', fecha_solicitud + INTERVAL 1 HOUR, 'Técnico asignado', 1 FROM servicio WHERE id_tecnico IS NOT NULL;
INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, fecha, observacion, id_usuario)
SELECT id_servicio, 'Programado', 'En proceso', fecha_inicio, 'Inicio de la visita', id_tecnico FROM servicio WHERE fecha_inicio IS NOT NULL;
INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, fecha, observacion, id_usuario)
SELECT id_servicio, 'En proceso', 'Finalizado', fecha_fin, trabajo_realizado, id_tecnico FROM servicio WHERE fecha_fin IS NOT NULL;
INSERT INTO servicio_asignacion (id_servicio, id_tecnico, fecha_asignacion, vigente, motivo, id_usuario_asigna)
SELECT id_servicio, id_tecnico, fecha_solicitud + INTERVAL 1 HOUR, TRUE, 'Asignación inicial', 1 FROM servicio WHERE id_tecnico IS NOT NULL;

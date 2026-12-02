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
 ('Carlos', 'Ramírez Ortiz', 'tecnico2@packandservices.com', @h, 'Tecnico',       '3003334455'),
 ('Jhon',   'Suárez Díaz',   'tecnico@packandservices.com',  @h, 'Tecnico',       '3004445566');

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
 ('EQ-0000003', 'Banda transportadora',  'Interroll', 'CM-2000',       'INT-CM-55301',  'Bodega 3',                   '2025-06-01', 'En mantenimiento',       1, '2026-03-10 08:20:00', 1),
 ('EQ-0000004', 'Inyectora de plástico', 'Engel',     'Victory 200',   'ENG-V200-0931', 'Nave A',                     '2024-09-15', 'Operativo',         2, '2026-04-02 10:00:00', 1),
 ('EQ-0000005', 'Termoformadora',        'Illig',     'RDM 70K',       'ILL-RDM-4410',  'Nave B',                     '2023-02-10', 'Fuera de servicio', 2, '2026-04-02 10:10:00', 1),
 ('EQ-0000006', 'Encartonadora',         'Krones',    'Variopac',      'KRO-VP-8820',   'Línea final',                '2026-05-15', 'Operativo',         3, '2026-05-14 09:00:00', 1),
 ('EQ-0000007', 'Pasteurizador',         'Tetra Pak', 'Pasteurizer D', 'TP-PD-33019',   'Sala de proceso',            '2025-08-01', 'Operativo',         5, '2026-06-01 09:00:00', 1),
 ('EQ-0000008', 'Dosificadora',          'Ilapak',    'Vegatronic 2000','ILA-VG-2000-7', 'Bodega Pack and Services',  NULL,         'Operativo',         NULL, '2026-11-02 11:00:00', 2),
 ('EQ-0000009', 'Selladora manual',      'Hualian',   'FRD-1000',      'HUA-FRD-1000-3','Bodega Pack and Services',  '2019-04-10', 'Dado de baja',      NULL, '2026-03-15 09:00:00', 1);
UPDATE equipo SET motivo_baja = 'Fin de vida útil: resistencia y tarjeta de control sin repuestos', fecha_actualizacion = '2026-09-30 10:00:00' WHERE codigo = 'EQ-0000009';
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
 ('SRV-0000006', 'Mantenimiento correctivo', 'Alta',  'Selladora no alcanza temperatura de sellado',           '2026-11-20 08:30:00', '2027-01-13', 'Programado', 1, 2, 4, NULL, NULL, NULL, 2),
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

-- Auditoría del equipo: EQ-0000009 dado de baja y EQ-0000003 pasa a En mantenimiento por MNT-0000005
INSERT INTO auditoria_equipo (id_equipo, id_usuario, fecha, accion, campo, valor_anterior, valor_nuevo) VALUES
 (9, 1, '2026-09-30 10:00:00', 'Baja', 'estado', 'Operativo', 'Dado de baja'),
 (3, 3, '2026-11-27 08:05:00', 'Modificacion', 'estado', 'Operativo', 'En mantenimiento');

-- =====================================================================
--  MÓDULO 04 - Calendario y visitas (12 visitas de demostración)
--  Carlos Ramírez (id 3) tiene 4 visitas activas el 14/01/2027 (cupo completo)
-- =====================================================================
INSERT INTO visita (codigo, id_cliente, id_servicio, id_equipo, id_tecnico, fecha_visita, hora_inicio, hora_fin, direccion, contacto_planta, notas, estado, motivo_cancelacion, fecha_cancelacion, id_usuario_registro, fecha_registro, fecha_actualizacion) VALUES
 ('VIS-0000001', 1, NULL, 1,    4, '2027-01-11', '08:00', '10:00', 'Cra 68 # 13-45 Bodega 3',  'Marta Gómez',   'Ingreso por portería 2',              'Programada',   NULL, NULL, 2, '2026-11-20 09:00:00', NULL),
 ('VIS-0000002', 1, NULL, 1,    3, '2027-01-12', '08:00', '10:00', 'Cra 68 # 13-45 Bodega 3',  'Marta Gómez',   'Revisión general de la línea de granos', 'Programada', NULL, NULL, 2, '2026-11-20 09:10:00', NULL),
 ('VIS-0000003', 1, 6,    2,    4, '2027-01-13', '08:00', '10:00', 'Cra 68 # 13-45 Bodega 3',  'Marta Gómez',   'Llevar termostato de repuesto',       'Programada',   NULL, NULL, 2, '2026-11-20 09:20:00', NULL),
 ('VIS-0000004', 2, NULL, 4,    3, '2027-01-18', '10:00', '12:00', 'Calle 17 # 69-20',         'Jorge Castaño', NULL,                                  'Reprogramada', NULL, NULL, 2, '2026-11-20 09:30:00', '2026-11-25 15:00:00'),
 ('VIS-0000005', 2, NULL, 5,    3, '2027-01-14', '08:00', '10:00', 'Calle 17 # 69-20',         'Jorge Castaño', 'Diagnóstico de termoformadora',       'Programada',   NULL, NULL, 2, '2026-11-21 08:00:00', NULL),
 ('VIS-0000006', 1, NULL, 2,    4, '2026-11-26', '08:00', '11:00', 'Cra 68 # 13-45 Bodega 3',  'Marta Gómez',   'Revisión de selladora de bandejas',   'Realizada',    NULL, NULL, 2, '2026-11-18 10:00:00', '2026-11-26 11:05:00'),
 ('VIS-0000007', 3, NULL, 6,    3, '2027-01-14', '14:00', '16:00', 'Autopista Sur # 10-55',    'Diana Lozano',  NULL,                                  'Programada',   NULL, NULL, 2, '2026-11-21 08:10:00', NULL),
 ('VIS-0000008', 5, NULL, 7,    3, '2027-01-14', '10:00', '12:00', 'Km 3 vía Chía-Cajicá',     'Paola Ruiz',    NULL,                                  'Programada',   NULL, NULL, 2, '2026-11-21 08:20:00', NULL),
 ('VIS-0000009', 4, NULL, NULL, 4, '2027-01-15', '09:00', '10:00', 'Calle 45 Sur # 23-10',     'Luis Herrera',  'Asesoría para nueva línea',           'Cancelada',    'El cliente aplazó la asesoría para el segundo semestre', '2026-11-24 16:00:00', 2, '2026-11-21 09:00:00', '2026-11-24 16:00:00'),
 ('VIS-0000010', 1, NULL, 3,    3, '2027-01-14', '12:30', '14:00', 'Cra 68 # 13-45 Bodega 3',  'Marta Gómez',   NULL,                                  'Programada',   NULL, NULL, 2, '2026-11-22 10:00:00', NULL),
 ('VIS-0000011', 3, NULL, 6,    3, '2026-11-24', '09:00', '12:00', 'Autopista Sur # 10-55',    'Diana Lozano',  'Cambio de rodillos de la encartonadora', 'Realizada',  NULL, NULL, 2, '2026-11-17 11:00:00', '2026-11-24 12:10:00'),
 ('VIS-0000012', 5, NULL, 7,    4, '2027-01-20', '08:00', '12:00', 'Km 3 vía Chía-Cajicá',     'Paola Ruiz',    'Revisión semestral del pasteurizador', 'Programada',  NULL, NULL, 2, '2026-11-22 10:30:00', NULL);

INSERT INTO visita_reprogramacion (id_visita, fecha_anterior, hora_inicio_anterior, hora_fin_anterior, fecha_nueva, hora_inicio_nueva, hora_fin_nueva, motivo, fecha_cambio, id_usuario) VALUES
 (4, '2027-01-15', '10:00', '12:00', '2027-01-18', '10:00', '12:00', 'El cliente solicitó mover la visita por inventario de planta', '2026-11-25 15:00:00', 2);

INSERT INTO auditoria_visita (id_visita, id_usuario, fecha, campo, valor_anterior, valor_nuevo)
SELECT id_visita, id_usuario_registro, fecha_registro, 'creacion', NULL, CONCAT(codigo, ' · ', fecha_visita, ' ', TIME_FORMAT(hora_inicio, '%H:%i'), '-', TIME_FORMAT(hora_fin, '%H:%i')) FROM visita;
INSERT INTO auditoria_visita (id_visita, id_usuario, fecha, campo, valor_anterior, valor_nuevo) VALUES
 (4,  2, '2026-11-25 15:00:00', 'reprogramacion', '2027-01-15 10:00-12:00', '2027-01-18 10:00-12:00'),
 (9,  2, '2026-11-24 16:00:00', 'cancelacion', 'Programada', 'Cancelada: El cliente aplazó la asesoría para el segundo semestre'),
 (6,  4, '2026-11-26 08:02:00', 'estado', 'Programada', 'En curso'),
 (6,  4, '2026-11-26 11:05:00', 'estado', 'En curso', 'Realizada'),
 (11, 3, '2026-11-24 09:01:00', 'estado', 'Programada', 'En curso'),
 (11, 3, '2026-11-24 12:10:00', 'estado', 'En curso', 'Realizada');

-- =====================================================================
--  MÓDULO 05 - Mantenimientos e historial (10 mantenimientos y 8 observaciones)
--  EQ-0000001: 4 vigentes (2 Preventivos, 2 Correctivos; el último el 01/12/2026) y 1 Anulado
-- =====================================================================
INSERT INTO mantenimiento (codigo, id_equipo, id_servicio, id_visita, id_tecnico, tipo, fecha_ejecucion, trabajo_realizado, estado, motivo_anulacion, fecha_anulacion, id_usuario_registro, fecha_registro) VALUES
 ('MNT-0000001', 1, NULL, NULL, 4, 'Preventivo', '2026-04-15', 'Lubricación de cadenas, ajuste de mordazas y limpieza del dosificador',   'Finalizado',   NULL, NULL, 4, '2026-04-15 15:00:00'),
 ('MNT-0000002', 1, NULL, NULL, 3, 'Correctivo', '2026-08-20', 'Cambio de resistencia de sellado vertical y calibración de temperatura',  'Finalizado',   NULL, NULL, 3, '2026-08-20 16:00:00'),
 ('MNT-0000003', 1, NULL, NULL, 3, 'Preventivo', '2026-12-01', 'Revisión de sensores fotoeléctricos y reemplazo de banda de arrastre',     'Finalizado',   NULL, NULL, 3, '2026-12-01 14:00:00'),
 ('MNT-0000004', 1, NULL, NULL, 4, 'Correctivo', '2026-10-28', 'Reparación del motor de arrastre del film y cambio de rodamientos',       'Finalizado',   NULL, NULL, 4, '2026-10-28 17:00:00'),
 ('MNT-0000005', 3, NULL, NULL, 3, 'Correctivo', '2026-11-27', 'Desmontaje del rodillo motriz por ruido anormal en la banda',             'En ejecución', NULL, NULL, 3, '2026-11-27 08:05:00'),
 ('MNT-0000006', 2, NULL, NULL, 3, 'Correctivo', '2026-11-26', 'Diagnóstico del circuito de vacío y revisión de la bomba',                'En ejecución', NULL, NULL, 3, '2026-11-26 09:00:00'),
 ('MNT-0000007', 4, NULL, NULL, 4, 'Predictivo', '2026-07-30', 'Análisis de vibraciones del husillo y termografía del cilindro',          'Finalizado',   NULL, NULL, 4, '2026-07-30 15:00:00'),
 ('MNT-0000008', 7, 10,   NULL, 3, 'Preventivo', '2026-09-03', 'Limpieza de placas del intercambiador y cambio de empaques',              'Finalizado',   NULL, NULL, 3, '2026-09-03 16:00:00'),
 ('MNT-0000009', 6, NULL, 11,   3, 'Correctivo', '2026-11-24', 'Cambio de rodillos de alimentación y ajuste de guías de cartón',         'Finalizado',   NULL, NULL, 3, '2026-11-24 12:00:00'),
 ('MNT-0000010', 1, NULL, NULL, 4, 'Preventivo', '2026-11-20', 'Registro duplicado del preventivo de noviembre de la empacadora',         'Anulado',      'Registro duplicado: el preventivo ya estaba cargado', '2026-11-21 09:00:00', 4, '2026-11-20 15:00:00');
UPDATE mantenimiento SET fecha_actualizacion = fecha_anulacion WHERE estado = 'Anulado';

INSERT INTO mantenimiento_observacion (id_mantenimiento, fallas_detectadas, repuestos_usados, recomendaciones, id_usuario, fecha_registro) VALUES
 (2, 'Resistencia de sellado vertical quemada por sobrecalentamiento', 'Resistencia 220 V 800 W', 'Revisar el termopar en el próximo preventivo', 3, '2026-08-20 16:10:00'),
 (2, NULL, NULL, 'Capacitar al operario en el ajuste de temperatura de sellado', 3, '2026-08-21 08:30:00'),
 (3, 'Banda de arrastre con desgaste en los bordes', 'Banda de arrastre 40 mm', 'Programar cambio de sensores en 6 meses', 3, '2026-12-01 14:10:00'),
 (4, 'Rodamientos del motor con juego axial', '2 rodamientos 6204', 'Lubricar mensualmente el eje del motor', 4, '2026-10-28 17:10:00'),
 (6, 'Fuga en la manguera de vacío de la cámara', NULL, 'Cambiar la manguera antes de reanudar la producción', 3, '2026-11-26 10:00:00'),
 (7, 'Vibración elevada en el rodamiento trasero del husillo', NULL, 'Planear el cambio del rodamiento en la parada de diciembre', 4, '2026-07-30 15:10:00'),
 (8, NULL, 'Kit de empaques de placas', 'Repetir la limpieza química cada 3 meses', 3, '2026-09-03 16:10:00'),
 (9, 'Rodillos de alimentación cristalizados', '4 rodillos de alimentación', 'Revisar la humedad del cartón almacenado', 3, '2026-11-24 12:10:00');

INSERT INTO auditoria_mantenimiento (id_mantenimiento, id_usuario, fecha, campo, valor_anterior, valor_nuevo)
SELECT id_mantenimiento, id_usuario_registro, fecha_registro, 'creacion', NULL, CONCAT(codigo, ' · ', tipo, ' · ', IF(estado = 'Anulado', 'Finalizado', estado)) FROM mantenimiento;
INSERT INTO auditoria_mantenimiento (id_mantenimiento, id_usuario, fecha, campo, valor_anterior, valor_nuevo)
SELECT id_mantenimiento, 1, fecha_anulacion, 'anulacion', 'Finalizado', motivo_anulacion FROM mantenimiento WHERE estado = 'Anulado';
INSERT INTO auditoria_mantenimiento (id_mantenimiento, id_usuario, fecha, campo, valor_anterior, valor_nuevo)
SELECT id_mantenimiento, id_usuario, fecha_registro, 'observacion', NULL, LEFT(COALESCE(fallas_detectadas, recomendaciones), 300) FROM mantenimiento_observacion;

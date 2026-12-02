-- =====================================================================
--  PACK AND CALENDAR - Software de programación y servicios
--  PACK AND SERVICES S.A.S.
--  Script de creación de la base de datos (MySQL 8.0 o superior)
--
--  Módulo 01 - Clientes            : usuario, cliente, auditoria_cliente
--  Módulo 02 - Equipos             : equipo, equipo_asociacion, auditoria_equipo
--  Módulo 03 - Servicios           : servicio, servicio_asignacion,
--                                    servicio_historial_estado, auditoria_servicio
--  Módulo 04 - Calendario/visitas : visita, visita_reprogramacion, auditoria_visita
--  Módulo 05 - Mantenimientos      : mantenimiento, mantenimiento_observacion,
--                                    auditoria_mantenimiento
--  Vistas de apoyo (6)             : v_equipo_cliente, v_servicio_detalle,
--                                    v_carga_tecnico, v_calendario_visitas,
--                                    v_mantenimiento_detalle, v_historial_mantenimiento
--  Total: 16 tablas y 6 vistas
-- =====================================================================
SET NAMES utf8mb4;
DROP DATABASE IF EXISTS pack_and_calendar;
CREATE DATABASE pack_and_calendar CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE pack_and_calendar;

-- ---------------------------------------------------------------------
-- Usuarios del sistema (Administrador, Auxiliar administrativo, Técnico)
-- ---------------------------------------------------------------------
CREATE TABLE usuario (
  id_usuario       INT          AUTO_INCREMENT PRIMARY KEY,
  nombres          VARCHAR(60)  NOT NULL,
  apellidos        VARCHAR(60)  NOT NULL,
  correo           VARCHAR(100) NOT NULL,
  contrasena_hash  VARCHAR(255) NOT NULL,
  rol              VARCHAR(20)  NOT NULL,
  telefono         VARCHAR(10)  NULL,
  estado           VARCHAR(10)  NOT NULL DEFAULT 'Activo',
  fecha_creacion   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT uk_usuario_correo UNIQUE (correo),
  CONSTRAINT ck_usuario_rol    CHECK (rol IN ('Administrador','Auxiliar','Tecnico')),
  CONSTRAINT ck_usuario_estado CHECK (estado IN ('Activo','Inactivo'))
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 01 - CLIENTES
-- ---------------------------------------------------------------------
CREATE TABLE cliente (
  id_cliente           INT          AUTO_INCREMENT PRIMARY KEY,
  tipo_documento       VARCHAR(3)   NOT NULL,
  num_documento        VARCHAR(20)  NOT NULL,
  razon_social         VARCHAR(100) NOT NULL,
  nombre_contacto      VARCHAR(80)  NULL,
  telefono             VARCHAR(10)  NOT NULL,
  correo               VARCHAR(100) NOT NULL,
  direccion            VARCHAR(120) NOT NULL,
  ciudad               VARCHAR(40)  NOT NULL,
  estado               VARCHAR(10)  NOT NULL DEFAULT 'Activo',
  fecha_registro       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion  DATETIME     NULL,
  id_usuario_registro  INT          NOT NULL,
  CONSTRAINT uk_cliente_documento UNIQUE (tipo_documento, num_documento),
  CONSTRAINT ck_cliente_tipo_doc  CHECK (tipo_documento IN ('CC','NIT','CE')),
  CONSTRAINT ck_cliente_estado    CHECK (estado IN ('Activo','Inactivo')),
  CONSTRAINT fk_cliente_usuario   FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_cliente_razon  ON cliente(razon_social);
CREATE INDEX ix_cliente_ciudad ON cliente(ciudad);

CREATE TABLE auditoria_cliente (
  id_auditoria    INT          AUTO_INCREMENT PRIMARY KEY,
  id_cliente      INT          NOT NULL,
  id_usuario      INT          NOT NULL,
  fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accion          VARCHAR(15)  NOT NULL,
  campo           VARCHAR(40)  NULL,
  valor_anterior  VARCHAR(150) NULL,
  valor_nuevo     VARCHAR(150) NULL,
  CONSTRAINT ck_aud_cliente_accion CHECK (accion IN ('Creacion','Modificacion')),
  CONSTRAINT fk_aud_cliente_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_aud_cliente_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 02 - EQUIPOS
-- ---------------------------------------------------------------------
CREATE TABLE equipo (
  id_equipo            INT          AUTO_INCREMENT PRIMARY KEY,
  codigo               VARCHAR(12)  NOT NULL,
  tipo                 VARCHAR(50)  NOT NULL,
  marca                VARCHAR(40)  NOT NULL,
  modelo               VARCHAR(40)  NOT NULL,
  num_serie            VARCHAR(40)  NOT NULL,
  ubicacion            VARCHAR(120) NULL,
  fecha_instalacion    DATE         NULL,
  estado               VARCHAR(20)  NOT NULL DEFAULT 'Operativo',
  motivo_baja          VARCHAR(200) NULL,
  id_cliente           INT          NULL,                 -- NULL = equipo sin asociar
  fecha_registro       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion  DATETIME     NULL,
  id_usuario_registro  INT          NOT NULL,
  CONSTRAINT uk_equipo_codigo UNIQUE (codigo),
  CONSTRAINT uk_equipo_serie  UNIQUE (num_serie),
  CONSTRAINT ck_equipo_estado CHECK (estado IN ('Operativo','En mantenimiento','Fuera de servicio','Dado de baja')),
  CONSTRAINT fk_equipo_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_equipo_usuario FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_equipo_cliente ON equipo(id_cliente, estado);
CREATE INDEX ix_equipo_marca   ON equipo(marca, modelo);

-- Historial de asociaciones equipo-cliente (HU-0204): una sola asociación vigente (fecha_fin NULL)
CREATE TABLE equipo_asociacion (
  id_asociacion   INT          AUTO_INCREMENT PRIMARY KEY,
  id_equipo       INT          NOT NULL,
  id_cliente      INT          NOT NULL,
  fecha_inicio    DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_fin       DATETIME     NULL,
  motivo          VARCHAR(200) NOT NULL,
  id_usuario      INT          NOT NULL,
  CONSTRAINT fk_asoc_equipo  FOREIGN KEY (id_equipo)  REFERENCES equipo(id_equipo),
  CONSTRAINT fk_asoc_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_asoc_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_asoc_equipo ON equipo_asociacion(id_equipo, fecha_fin);

CREATE TABLE auditoria_equipo (
  id_auditoria    INT          AUTO_INCREMENT PRIMARY KEY,
  id_equipo       INT          NOT NULL,
  id_usuario      INT          NOT NULL,
  fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  accion          VARCHAR(15)  NOT NULL,
  campo           VARCHAR(40)  NULL,
  valor_anterior  VARCHAR(200) NULL,
  valor_nuevo     VARCHAR(200) NULL,
  CONSTRAINT ck_aud_equipo_accion CHECK (accion IN ('Creacion','Modificacion','Asociacion','Baja')),
  CONSTRAINT fk_aud_equipo_equipo  FOREIGN KEY (id_equipo)  REFERENCES equipo(id_equipo),
  CONSTRAINT fk_aud_equipo_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 03 - SERVICIOS
-- ---------------------------------------------------------------------
CREATE TABLE servicio (
  id_servicio          INT          AUTO_INCREMENT PRIMARY KEY,
  codigo               VARCHAR(12)  NOT NULL,
  tipo                 VARCHAR(30)  NOT NULL,
  prioridad            VARCHAR(5)   NOT NULL DEFAULT 'Media',
  descripcion          VARCHAR(300) NOT NULL,
  fecha_solicitud      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_programada     DATE         NULL,
  estado               VARCHAR(15)  NOT NULL DEFAULT 'Pendiente',
  id_cliente           INT          NOT NULL,
  id_equipo            INT          NULL,                 -- NULL en asesorías sin equipo
  id_tecnico           INT          NULL,                 -- técnico responsable vigente
  fecha_inicio         DATETIME     NULL,
  fecha_fin            DATETIME     NULL,
  trabajo_realizado    VARCHAR(500) NULL,
  motivo_cancelacion   VARCHAR(200) NULL,
  id_usuario_registro  INT          NOT NULL,
  fecha_actualizacion  DATETIME     NULL,
  CONSTRAINT uk_servicio_codigo UNIQUE (codigo),
  CONSTRAINT ck_servicio_tipo CHECK (tipo IN ('Mantenimiento preventivo','Mantenimiento correctivo','Diagnóstico','Asesoría','Instalación')),
  CONSTRAINT ck_servicio_prioridad CHECK (prioridad IN ('Alta','Media','Baja')),
  CONSTRAINT ck_servicio_estado CHECK (estado IN ('Pendiente','Programado','En proceso','Finalizado','Cancelado')),
  CONSTRAINT ck_servicio_fechas CHECK (fecha_fin IS NULL OR fecha_inicio IS NULL OR fecha_fin >= fecha_inicio),
  CONSTRAINT fk_servicio_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_servicio_equipo  FOREIGN KEY (id_equipo)  REFERENCES equipo(id_equipo),
  CONSTRAINT fk_servicio_tecnico FOREIGN KEY (id_tecnico) REFERENCES usuario(id_usuario),
  CONSTRAINT fk_servicio_usuario FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_servicio_cliente ON servicio(id_cliente, fecha_solicitud);
CREATE INDEX ix_servicio_equipo  ON servicio(id_equipo, fecha_solicitud);
CREATE INDEX ix_servicio_agenda  ON servicio(id_tecnico, fecha_programada, estado);
CREATE INDEX ix_servicio_estado  ON servicio(estado, prioridad);

-- Historial de asignaciones del técnico responsable (HU-0304)
CREATE TABLE servicio_asignacion (
  id_asignacion      INT          AUTO_INCREMENT PRIMARY KEY,
  id_servicio        INT          NOT NULL,
  id_tecnico         INT          NOT NULL,
  fecha_asignacion   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  vigente            BOOLEAN      NOT NULL DEFAULT TRUE,
  motivo             VARCHAR(200) NULL,
  id_usuario_asigna  INT          NOT NULL,
  CONSTRAINT fk_asig_servicio FOREIGN KEY (id_servicio)       REFERENCES servicio(id_servicio),
  CONSTRAINT fk_asig_tecnico  FOREIGN KEY (id_tecnico)        REFERENCES usuario(id_usuario),
  CONSTRAINT fk_asig_usuario  FOREIGN KEY (id_usuario_asigna) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_asig_servicio ON servicio_asignacion(id_servicio, vigente);

-- Historial de estados del servicio (HU-0305)
CREATE TABLE servicio_historial_estado (
  id_historial     INT          AUTO_INCREMENT PRIMARY KEY,
  id_servicio      INT          NOT NULL,
  estado_anterior  VARCHAR(15)  NULL,
  estado_nuevo     VARCHAR(15)  NOT NULL,
  fecha            DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  observacion      VARCHAR(300) NULL,
  id_usuario       INT          NOT NULL,
  CONSTRAINT fk_hist_servicio FOREIGN KEY (id_servicio) REFERENCES servicio(id_servicio),
  CONSTRAINT fk_hist_usuario  FOREIGN KEY (id_usuario)  REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_hist_servicio ON servicio_historial_estado(id_servicio, fecha);

-- Auditoría de modificaciones del servicio (HU-0303)
CREATE TABLE auditoria_servicio (
  id_auditoria    INT          AUTO_INCREMENT PRIMARY KEY,
  id_servicio     INT          NOT NULL,
  id_usuario      INT          NOT NULL,
  fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  campo           VARCHAR(40)  NOT NULL,
  valor_anterior  VARCHAR(300) NULL,
  valor_nuevo     VARCHAR(300) NULL,
  CONSTRAINT fk_aud_servicio_servicio FOREIGN KEY (id_servicio) REFERENCES servicio(id_servicio),
  CONSTRAINT fk_aud_servicio_usuario  FOREIGN KEY (id_usuario)  REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;

-- ---------------------------------------------------------------------
-- MÓDULO 04 - CALENDARIO Y VISITAS
-- ---------------------------------------------------------------------
-- Visitas técnicas programadas (HU-0401 a HU-0405)
CREATE TABLE visita (
  id_visita            INT          AUTO_INCREMENT PRIMARY KEY,
  codigo               VARCHAR(12)  NOT NULL,
  id_cliente           INT          NOT NULL,
  id_servicio          INT          NULL,                 -- servicio del Módulo 03 (opcional)
  id_equipo            INT          NULL,                 -- equipo atendido (opcional)
  id_tecnico           INT          NOT NULL,
  fecha_visita         DATE         NOT NULL,
  hora_inicio          TIME         NOT NULL,
  hora_fin             TIME         NOT NULL,
  direccion            VARCHAR(150) NOT NULL,
  contacto_planta      VARCHAR(80)  NULL,
  notas                VARCHAR(300) NULL,
  estado               VARCHAR(15)  NOT NULL DEFAULT 'Programada',
  motivo_cancelacion   VARCHAR(200) NULL,
  fecha_cancelacion    DATETIME     NULL,
  id_usuario_registro  INT          NOT NULL,
  fecha_registro       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion  DATETIME     NULL,
  CONSTRAINT uk_visita_codigo   UNIQUE (codigo),
  CONSTRAINT ck_visita_estado   CHECK (estado IN ('Programada','Reprogramada','En curso','Realizada','Cancelada')),
  CONSTRAINT ck_visita_franja   CHECK (hora_fin > hora_inicio),
  CONSTRAINT fk_visita_cliente  FOREIGN KEY (id_cliente)          REFERENCES cliente(id_cliente),
  CONSTRAINT fk_visita_servicio FOREIGN KEY (id_servicio)         REFERENCES servicio(id_servicio),
  CONSTRAINT fk_visita_equipo   FOREIGN KEY (id_equipo)           REFERENCES equipo(id_equipo),
  CONSTRAINT fk_visita_tecnico  FOREIGN KEY (id_tecnico)          REFERENCES usuario(id_usuario),
  CONSTRAINT fk_visita_usuario  FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_visita_fecha_tecnico ON visita(fecha_visita, id_tecnico, estado);
CREATE INDEX ix_visita_cliente       ON visita(id_cliente, fecha_visita);

-- Historial de reprogramaciones (HU-0404)
CREATE TABLE visita_reprogramacion (
  id_reprogramacion     INT          AUTO_INCREMENT PRIMARY KEY,
  id_visita             INT          NOT NULL,
  fecha_anterior        DATE         NOT NULL,
  hora_inicio_anterior  TIME         NOT NULL,
  hora_fin_anterior     TIME         NOT NULL,
  fecha_nueva           DATE         NOT NULL,
  hora_inicio_nueva     TIME         NOT NULL,
  hora_fin_nueva        TIME         NOT NULL,
  motivo                VARCHAR(250) NOT NULL,
  fecha_cambio          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  id_usuario            INT          NOT NULL,
  CONSTRAINT ck_reprog_franja_a CHECK (hora_fin_anterior > hora_inicio_anterior),
  CONSTRAINT ck_reprog_franja_n CHECK (hora_fin_nueva > hora_inicio_nueva),
  CONSTRAINT ck_reprog_motivo   CHECK (CHAR_LENGTH(TRIM(motivo)) >= 10),
  CONSTRAINT fk_reprog_visita   FOREIGN KEY (id_visita)  REFERENCES visita(id_visita),
  CONSTRAINT fk_reprog_usuario  FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_reprog_visita ON visita_reprogramacion(id_visita, fecha_cambio);

-- Auditoría campo a campo de visitas (HU-0401, HU-0403, HU-0404, HU-0405)
CREATE TABLE auditoria_visita (
  id_auditoria    INT          AUTO_INCREMENT PRIMARY KEY,
  id_visita       INT          NOT NULL,
  id_usuario      INT          NOT NULL,
  fecha           DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  campo           VARCHAR(40)  NOT NULL,              -- campo o evento: creacion, reprogramacion, cancelacion, estado
  valor_anterior  VARCHAR(300) NULL,
  valor_nuevo     VARCHAR(300) NULL,
  CONSTRAINT fk_aud_visita  FOREIGN KEY (id_visita)  REFERENCES visita(id_visita),
  CONSTRAINT fk_aud_vis_usr FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_auditoria_visita ON auditoria_visita(id_visita, fecha);

-- ---------------------------------------------------------------------
-- MÓDULO 05 - MANTENIMIENTOS E HISTORIAL
-- ---------------------------------------------------------------------
-- Mantenimientos ejecutados sobre los equipos (HU-0501 a HU-0504)
CREATE TABLE mantenimiento (
  id_mantenimiento     INT          AUTO_INCREMENT PRIMARY KEY,
  codigo               VARCHAR(12)  NOT NULL,
  id_equipo            INT          NOT NULL,
  id_servicio          INT          NULL,
  id_visita            INT          NULL,
  id_tecnico           INT          NOT NULL,
  tipo                 VARCHAR(15)  NOT NULL,
  fecha_ejecucion      DATE         NOT NULL,
  trabajo_realizado    VARCHAR(600) NOT NULL,
  estado               VARCHAR(15)  NOT NULL DEFAULT 'En ejecución',
  motivo_anulacion     VARCHAR(200) NULL,
  fecha_anulacion      DATETIME     NULL,
  id_usuario_registro  INT          NOT NULL,
  fecha_registro       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  fecha_actualizacion  DATETIME     NULL,
  CONSTRAINT uk_mnt_codigo   UNIQUE (codigo),
  CONSTRAINT ck_mnt_tipo     CHECK (tipo IN ('Preventivo','Correctivo','Predictivo')),
  CONSTRAINT ck_mnt_estado   CHECK (estado IN ('En ejecución','Finalizado','Anulado')),
  CONSTRAINT ck_mnt_trabajo  CHECK (CHAR_LENGTH(TRIM(trabajo_realizado)) >= 10),
  CONSTRAINT fk_mnt_equipo   FOREIGN KEY (id_equipo)           REFERENCES equipo(id_equipo),
  CONSTRAINT fk_mnt_servicio FOREIGN KEY (id_servicio)         REFERENCES servicio(id_servicio),
  CONSTRAINT fk_mnt_visita   FOREIGN KEY (id_visita)           REFERENCES visita(id_visita),
  CONSTRAINT fk_mnt_tecnico  FOREIGN KEY (id_tecnico)          REFERENCES usuario(id_usuario),
  CONSTRAINT fk_mnt_usuario  FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_mnt_equipo_fecha ON mantenimiento(id_equipo, fecha_ejecucion DESC);
CREATE INDEX ix_mnt_fecha_tipo   ON mantenimiento(fecha_ejecucion, tipo, estado);

-- Bitácora inmutable de observaciones técnicas (HU-0505): solo se insertan filas
CREATE TABLE mantenimiento_observacion (
  id_observacion     INT          AUTO_INCREMENT PRIMARY KEY,
  id_mantenimiento   INT          NOT NULL,
  fallas_detectadas  VARCHAR(500) NULL,
  repuestos_usados   VARCHAR(300) NULL,
  recomendaciones    VARCHAR(500) NULL,
  id_usuario         INT          NOT NULL,
  fecha_registro     DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT ck_obs_contenido CHECK (CHAR_LENGTH(TRIM(COALESCE(fallas_detectadas, ''))) >= 10
                                  OR CHAR_LENGTH(TRIM(COALESCE(recomendaciones, ''))) >= 10),
  CONSTRAINT fk_obs_mnt       FOREIGN KEY (id_mantenimiento) REFERENCES mantenimiento(id_mantenimiento),
  CONSTRAINT fk_obs_usuario   FOREIGN KEY (id_usuario)       REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_obs_mantenimiento ON mantenimiento_observacion(id_mantenimiento, fecha_registro);

-- Auditoría campo a campo de mantenimientos (HU-0501, HU-0503, HU-0505)
CREATE TABLE auditoria_mantenimiento (
  id_auditoria      INT          AUTO_INCREMENT PRIMARY KEY,
  id_mantenimiento  INT          NOT NULL,
  id_usuario        INT          NOT NULL,
  fecha             DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  campo             VARCHAR(40)  NOT NULL,            -- campo o evento: creacion, anulacion, observacion
  valor_anterior    VARCHAR(300) NULL,
  valor_nuevo       VARCHAR(300) NULL,
  CONSTRAINT fk_aud_mnt     FOREIGN KEY (id_mantenimiento) REFERENCES mantenimiento(id_mantenimiento),
  CONSTRAINT fk_aud_mnt_usr FOREIGN KEY (id_usuario)       REFERENCES usuario(id_usuario)
) ENGINE=InnoDB;
CREATE INDEX ix_auditoria_mantenimiento ON auditoria_mantenimiento(id_mantenimiento, fecha);

-- ---------------------------------------------------------------------
-- Vistas de apoyo
-- ---------------------------------------------------------------------
CREATE VIEW v_equipo_cliente AS
SELECT e.id_equipo, e.codigo, e.tipo, e.marca, e.modelo, e.num_serie, e.ubicacion, e.estado,
       e.fecha_instalacion, e.motivo_baja, e.fecha_registro, e.fecha_actualizacion,
       c.id_cliente, c.razon_social, c.ciudad
  FROM equipo e
  LEFT JOIN cliente c ON c.id_cliente = e.id_cliente;

CREATE VIEW v_servicio_detalle AS
SELECT s.id_servicio, s.codigo, s.tipo, s.prioridad, s.estado, s.descripcion,
       s.fecha_solicitud, s.fecha_programada, s.fecha_inicio, s.fecha_fin,
       COALESCE(DATE(s.fecha_fin), s.fecha_programada, DATE(s.fecha_solicitud)) AS fecha_servicio,
       c.id_cliente, c.razon_social, e.id_equipo, e.codigo AS equipo_codigo, e.tipo AS equipo_tipo,
       t.id_usuario AS id_tecnico, CONCAT(t.nombres, ' ', t.apellidos) AS tecnico
  FROM servicio s
  JOIN cliente c       ON c.id_cliente = s.id_cliente
  LEFT JOIN equipo e   ON e.id_equipo  = s.id_equipo
  LEFT JOIN usuario t  ON t.id_usuario = s.id_tecnico;

-- Carga diaria por técnico (regla: máximo 4 actividades activas por día).
-- Suma las visitas activas y los servicios activos que todavía no tienen una visita activa que los represente.
CREATE VIEW v_carga_tecnico AS
SELECT x.id_tecnico, x.fecha, COUNT(*) AS actividades
  FROM (SELECT v.id_tecnico, v.fecha_visita AS fecha
          FROM visita v
         WHERE v.estado IN ('Programada','Reprogramada','En curso')
        UNION ALL
        SELECT s.id_tecnico, s.fecha_programada
          FROM servicio s
         WHERE s.estado IN ('Programado','En proceso') AND s.id_tecnico IS NOT NULL AND s.fecha_programada IS NOT NULL
           AND NOT EXISTS (SELECT 1 FROM visita v2 WHERE v2.id_servicio = s.id_servicio
                              AND v2.estado IN ('Programada','Reprogramada','En curso'))) x
 GROUP BY x.id_tecnico, x.fecha;

-- Calendario de visitas con cliente, servicio, equipo y técnico (HU-0402)
CREATE VIEW v_calendario_visitas AS
SELECT v.id_visita, v.codigo, v.fecha_visita, v.hora_inicio, v.hora_fin, v.direccion, v.contacto_planta,
       v.notas, v.estado, v.motivo_cancelacion, v.fecha_cancelacion, v.fecha_registro, v.fecha_actualizacion,
       v.id_cliente, c.razon_social AS cliente, v.id_servicio, s.codigo AS codigo_servicio, s.estado AS estado_servicio,
       v.id_equipo, e.codigo AS codigo_equipo, e.tipo AS tipo_equipo,
       v.id_tecnico, CONCAT(u.nombres, ' ', u.apellidos) AS tecnico
  FROM visita v
  JOIN cliente c        ON c.id_cliente  = v.id_cliente
  JOIN usuario u        ON u.id_usuario  = v.id_tecnico
  LEFT JOIN servicio s  ON s.id_servicio = v.id_servicio
  LEFT JOIN equipo e    ON e.id_equipo   = v.id_equipo;

-- Mantenimientos con equipo, cliente, técnico, servicio y visita (HU-0502)
CREATE VIEW v_mantenimiento_detalle AS
SELECT m.id_mantenimiento, m.codigo, m.tipo, m.fecha_ejecucion, m.estado, m.trabajo_realizado,
       m.motivo_anulacion, m.fecha_anulacion, m.fecha_registro, m.fecha_actualizacion,
       m.id_equipo, e.codigo AS codigo_equipo, e.tipo AS tipo_equipo, e.marca, e.modelo, e.num_serie,
       e.estado AS estado_equipo, e.id_cliente, c.razon_social AS cliente,
       m.id_servicio, s.codigo AS codigo_servicio, m.id_visita, v.codigo AS codigo_visita,
       m.id_tecnico, CONCAT(u.nombres, ' ', u.apellidos) AS tecnico,
       m.id_usuario_registro, CONCAT(r.nombres, ' ', r.apellidos) AS registrado_por
  FROM mantenimiento m
  JOIN equipo e        ON e.id_equipo   = m.id_equipo
  JOIN usuario u       ON u.id_usuario  = m.id_tecnico
  JOIN usuario r       ON r.id_usuario  = m.id_usuario_registro
  LEFT JOIN cliente c  ON c.id_cliente  = e.id_cliente
  LEFT JOIN servicio s ON s.id_servicio = m.id_servicio
  LEFT JOIN visita v   ON v.id_visita   = m.id_visita;

-- Línea de tiempo de mantenimientos por equipo con el número de observaciones (HU-0504)
CREATE VIEW v_historial_mantenimiento AS
SELECT m.id_mantenimiento, m.codigo, m.id_equipo, e.codigo AS codigo_equipo, m.tipo, m.fecha_ejecucion,
       m.estado, m.trabajo_realizado, m.id_tecnico, CONCAT(u.nombres, ' ', u.apellidos) AS tecnico,
       (SELECT COUNT(*) FROM mantenimiento_observacion o WHERE o.id_mantenimiento = m.id_mantenimiento) AS total_observaciones
  FROM mantenimiento m
  JOIN equipo e  ON e.id_equipo  = m.id_equipo
  JOIN usuario u ON u.id_usuario = m.id_tecnico;

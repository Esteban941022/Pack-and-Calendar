-- =====================================================================
--  PACK AND CALENDAR - Software de programación y servicios
--  PACK AND SERVICES S.A.S.
--  Script de creación de la base de datos (MySQL 8.0 o superior)
--
--  Módulo 01 - Clientes            : usuario, cliente, auditoria_cliente
--  Módulo 02 - Equipos             : equipo, equipo_asociacion, auditoria_equipo
--  Módulo 03 - Servicios           : servicio, servicio_asignacion,
--                                    servicio_historial_estado, auditoria_servicio
--  Vistas de apoyo                 : v_equipo_cliente, v_servicio_detalle,
--                                    v_carga_tecnico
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

-- Servicios activos por técnico y día (regla: máximo 4 servicios programados por día)
CREATE VIEW v_carga_tecnico AS
SELECT id_tecnico, fecha_programada, COUNT(*) AS servicios
  FROM servicio
 WHERE estado IN ('Programado','En proceso') AND id_tecnico IS NOT NULL
 GROUP BY id_tecnico, fecha_programada;

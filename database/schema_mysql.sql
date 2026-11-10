-- PACK AND CALENDAR - Módulo 01 Gestión de clientes
-- Script de creación para MySQL 8 / MariaDB 10.6+
CREATE DATABASE IF NOT EXISTS pack_and_calendar CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE pack_and_calendar;

CREATE TABLE usuario (
  id_usuario       INT AUTO_INCREMENT PRIMARY KEY,
  nombres          VARCHAR(60)  NOT NULL,
  apellidos        VARCHAR(60)  NOT NULL,
  correo           VARCHAR(100) NOT NULL UNIQUE,
  contrasena_hash  VARCHAR(255) NOT NULL,
  rol              VARCHAR(20)  NOT NULL,              -- Administrador | Auxiliar | Tecnico
  estado           VARCHAR(10)  NOT NULL DEFAULT 'Activo'
);

CREATE TABLE cliente (
  id_cliente           INT AUTO_INCREMENT PRIMARY KEY,
  tipo_documento       VARCHAR(3)   NOT NULL,          -- CC | NIT | CE
  num_documento        VARCHAR(20)  NOT NULL,
  razon_social         VARCHAR(100) NOT NULL,
  nombre_contacto      VARCHAR(80),
  telefono             VARCHAR(10)  NOT NULL,
  correo               VARCHAR(100) NOT NULL,
  direccion            VARCHAR(120) NOT NULL,
  ciudad               VARCHAR(40)  NOT NULL,
  estado               VARCHAR(10)  NOT NULL DEFAULT 'Activo',   -- Activo | Inactivo
  fecha_registro       DATETIME     NOT NULL,
  fecha_actualizacion  DATETIME     NULL,
  id_usuario_registro  INT          NOT NULL,
  CONSTRAINT uk_cliente_documento UNIQUE (tipo_documento, num_documento),
  CONSTRAINT fk_cliente_usuario FOREIGN KEY (id_usuario_registro) REFERENCES usuario(id_usuario)
);

CREATE TABLE equipo (
  id_equipo   INT AUTO_INCREMENT PRIMARY KEY,
  codigo      VARCHAR(12)  NOT NULL UNIQUE,
  tipo        VARCHAR(50)  NOT NULL,
  marca       VARCHAR(40)  NOT NULL,
  modelo      VARCHAR(40)  NOT NULL,
  num_serie   VARCHAR(40)  NOT NULL UNIQUE,
  ubicacion   VARCHAR(120) NOT NULL,
  estado      VARCHAR(20)  NOT NULL,                    -- Operativo | En mantenimiento | Fuera de servicio
  id_cliente  INT          NOT NULL,
  CONSTRAINT fk_equipo_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente)
);

CREATE TABLE servicio (
  id_servicio             INT AUTO_INCREMENT PRIMARY KEY,
  tipo                    VARCHAR(30)  NOT NULL,        -- Mantenimiento preventivo | Mantenimiento correctivo | Diagnóstico | Asesoría | Instalación
  descripcion             VARCHAR(300) NOT NULL,
  fecha_servicio          DATE         NOT NULL,
  estado                  VARCHAR(15)  NOT NULL,        -- Pendiente | Programado | En proceso | Finalizado | Cancelado
  id_cliente              INT          NOT NULL,
  id_equipo               INT          NULL,
  id_usuario_responsable  INT          NOT NULL,
  CONSTRAINT fk_servicio_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_servicio_equipo  FOREIGN KEY (id_equipo)  REFERENCES equipo(id_equipo),
  CONSTRAINT fk_servicio_usuario FOREIGN KEY (id_usuario_responsable) REFERENCES usuario(id_usuario)
);

CREATE TABLE auditoria_cliente (
  id_auditoria    INT AUTO_INCREMENT PRIMARY KEY,
  id_cliente      INT          NOT NULL,
  id_usuario      INT          NOT NULL,
  fecha           DATETIME     NOT NULL,
  accion          VARCHAR(15)  NOT NULL,                -- Creacion | Modificacion
  campo           VARCHAR(40)  NULL,
  valor_anterior  VARCHAR(150) NULL,
  valor_nuevo     VARCHAR(150) NULL,
  CONSTRAINT fk_auditoria_cliente FOREIGN KEY (id_cliente) REFERENCES cliente(id_cliente),
  CONSTRAINT fk_auditoria_usuario FOREIGN KEY (id_usuario) REFERENCES usuario(id_usuario)
);

CREATE INDEX ix_cliente_razon  ON cliente(razon_social);
CREATE INDEX ix_cliente_ciudad ON cliente(ciudad);
CREATE INDEX ix_servicio_fecha ON servicio(id_cliente, fecha_servicio);

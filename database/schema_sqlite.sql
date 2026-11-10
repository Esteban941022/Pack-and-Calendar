-- Versión SQLite del esquema (pruebas locales y demostración sin servidor MySQL)
PRAGMA foreign_keys = ON;

CREATE TABLE IF NOT EXISTS usuario (
  id_usuario INTEGER PRIMARY KEY AUTOINCREMENT,
  nombres TEXT NOT NULL, apellidos TEXT NOT NULL,
  correo TEXT NOT NULL UNIQUE, contrasena_hash TEXT NOT NULL,
  rol TEXT NOT NULL, estado TEXT NOT NULL DEFAULT 'Activo'
);
CREATE TABLE IF NOT EXISTS cliente (
  id_cliente INTEGER PRIMARY KEY AUTOINCREMENT,
  tipo_documento TEXT NOT NULL, num_documento TEXT NOT NULL,
  razon_social TEXT NOT NULL, nombre_contacto TEXT,
  telefono TEXT NOT NULL, correo TEXT NOT NULL,
  direccion TEXT NOT NULL, ciudad TEXT NOT NULL,
  estado TEXT NOT NULL DEFAULT 'Activo',
  fecha_registro TEXT NOT NULL, fecha_actualizacion TEXT NULL,
  id_usuario_registro INTEGER NOT NULL REFERENCES usuario(id_usuario),
  UNIQUE (tipo_documento, num_documento)
);
CREATE TABLE IF NOT EXISTS equipo (
  id_equipo INTEGER PRIMARY KEY AUTOINCREMENT,
  codigo TEXT NOT NULL UNIQUE, tipo TEXT NOT NULL, marca TEXT NOT NULL,
  modelo TEXT NOT NULL, num_serie TEXT NOT NULL UNIQUE,
  ubicacion TEXT NOT NULL, estado TEXT NOT NULL,
  id_cliente INTEGER NOT NULL REFERENCES cliente(id_cliente)
);
CREATE TABLE IF NOT EXISTS servicio (
  id_servicio INTEGER PRIMARY KEY AUTOINCREMENT,
  tipo TEXT NOT NULL, descripcion TEXT NOT NULL, fecha_servicio TEXT NOT NULL,
  estado TEXT NOT NULL,
  id_cliente INTEGER NOT NULL REFERENCES cliente(id_cliente),
  id_equipo INTEGER NULL REFERENCES equipo(id_equipo),
  id_usuario_responsable INTEGER NOT NULL REFERENCES usuario(id_usuario)
);
CREATE TABLE IF NOT EXISTS auditoria_cliente (
  id_auditoria INTEGER PRIMARY KEY AUTOINCREMENT,
  id_cliente INTEGER NOT NULL REFERENCES cliente(id_cliente),
  id_usuario INTEGER NOT NULL REFERENCES usuario(id_usuario),
  fecha TEXT NOT NULL, accion TEXT NOT NULL,
  campo TEXT NULL, valor_anterior TEXT NULL, valor_nuevo TEXT NULL
);

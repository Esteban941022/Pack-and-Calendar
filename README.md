# PACK AND CALENDAR – Módulo 01: Gestión de clientes (Sprint 01)

Aplicación web para **PACK AND SERVICES S.A.S.** desarrollada con SCRUM.
Equipo: David Esteban Salgado Acosta · Fidel Esteban Beltrán Cobos · Ivonne Alejandra Gualtero Arana.
Universidad Distrital Francisco José de Caldas – Tecnología en Sistematización de Datos.

## Historias de usuario implementadas
| ID | Historia | Ruta |
|----|----------|------|
| 0101 | Registrar cliente | `index.php?r=clientes/nuevo` |
| 0102 | Consultar cliente | `index.php?r=clientes` y `clientes/ver&id=` |
| 0103 | Modificar información del cliente | `index.php?r=clientes/editar&id=` |
| 0104 | Consultar equipos asociados | `index.php?r=clientes/equipos&id=` |
| 0105 | Consultar historial del cliente | `index.php?r=clientes/historial&id=` |

## Arquitectura
MVC en tres capas: **Vista** (`views/`, HTML + CSS) → **Controlador** (`src/Controllers/`) →
**Modelo** (`src/Models/`) → `Driver` (PDO) → base de datos MySQL. `Validacion` concentra las reglas de negocio.

```
public/index.php        front controller y enrutador
src/Core/Driver.php     conexión y ejecución de consultas (PDO)
src/Core/Validacion.php reglas de validación
src/Models/             Cliente, Equipo, Servicio, Auditoria, Usuario
src/Controllers/        AuthController, ClienteController
views/                  layout, login y vistas del módulo
database/               schema_mysql.sql, schema_sqlite.sql, instalar.php (datos de prueba)
tests/                  run_tests.php (unitarias) y aceptacion.js (Playwright)
```

## Requisitos
PHP 8.1+ con PDO (pdo_mysql o pdo_sqlite) · MySQL 8 / MariaDB 10.6 (XAMPP sirve) · Node 18 + Playwright (solo para pruebas de aceptación).

## Ejecutar
```bash
# Opción rápida (SQLite, sin servidor de BD)
php database/instalar.php
php -S localhost:8080 -t public        # abrir http://localhost:8080

# Opción MySQL
mysql -u root -p < database/schema_mysql.sql
export DB_DSN="mysql:host=localhost;dbname=pack_and_calendar;charset=utf8mb4" DB_USER=root DB_PASS=...
php database/instalar.php
php -S localhost:8080 -t public
```
Usuarios de prueba (contraseña `PackCal2026*`): `admin@packandservices.com` (Administrador),
`auxiliar@packandservices.com` (Auxiliar), `tecnico@packandservices.com` (Técnico, solo consulta).

## Pruebas
```bash
php tests/run_tests.php                   # 26 pruebas unitarias
node tests/aceptacion.js capturas         # 16 escenarios de aceptación con capturas
```

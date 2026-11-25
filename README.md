# PACK AND CALENDAR – Módulos 01, 02 y 03

Aplicación web para **PACK AND SERVICES S.A.S.** desarrollada con SCRUM (Parcial 02).
Equipo: David Esteban Salgado Acosta (20232578041) · Fidel Esteban Beltrán Cobos (20222578061) · Ivonne Alejandra Gualtero Arana (20241578112).
Universidad Distrital Francisco José de Caldas – Sistematización de Datos.

| Sprint | Módulo | Historias |
|---|---|---|
| 01 | Gestión de clientes | HU-0101 a HU-0105 |
| 02 | Gestión de equipos | HU-0201 a HU-0205 |
| 03 | Gestión de servicios | HU-0301 a HU-0305 |

## Arquitectura (tres capas sobre MVC)
```
public/index.php          front controller: sesión, autoload, rutas, control de acceso
src/Presentacion/         Controller (base), AuthController, ClienteController, EquipoController, ServicioController
views/                    layout, auth/, clientes/, equipos/, servicios/  (+ public/css/styles.css)
src/Logica/               Usuario, Cliente, Equipo, Servicio, Validacion, ReglaNegocioException
src/Persistencia/         Driver (PDO), UsuarioDAO, ClienteDAO, EquipoDAO, ServicioDAO, AuditoriaDAO
config/config.php         conexión (o variables DB_DSN, DB_USER, DB_PASS)
database/                 01_pack_and_calendar.sql (estructura) · 02_datos_prueba.sql (datos de demostración)
tests/aceptacion.js       58 pruebas de aceptación (Playwright), una por criterio de aceptación
docs/diagramas/           fuentes PlantUML de todos los diagramas y sus generadores
```
Reglas: los controladores solo llaman a la capa lógica; solo las DAO tienen SQL; solo el Driver habla con MySQL.

## Instalación con XAMPP (Windows)
1. Copiar la carpeta `pack-and-calendar` en `C:\xampp\htdocs\`.
2. Iniciar **Apache** y **MySQL** en el panel de XAMPP.
3. Abrir `http://localhost/phpmyadmin` → pestaña **Importar** → importar `database/01_pack_and_calendar.sql` y luego `database/02_datos_prueba.sql`.
   (Consola: `mysql -u root -p < database/01_pack_and_calendar.sql` y lo mismo con el 02.)
4. Si el usuario `root` de MySQL tiene contraseña, escribirla en `config/config.php`.
5. Abrir `http://localhost/pack-and-calendar/public/`.

Sin XAMPP: `php -S 127.0.0.1:8080 -t public` y abrir `http://127.0.0.1:8080`.
Requisitos: PHP 8.0+ con pdo_mysql; MySQL 8 (MariaDB 10.4+ también funciona).

## Usuarios de prueba (contraseña de todos: `PackCal2026*`)
| Rol | Correo |
|---|---|
| Administrador | admin@packandservices.com |
| Auxiliar administrativo | auxiliar@packandservices.com |
| Técnico (Carlos) | tecnico@packandservices.com |
| Técnico (Jhon, con servicios programados) | tecnico2@packandservices.com |

Para volver a los datos iniciales después de una demostración, importar de nuevo los dos scripts.

## Pruebas de aceptación
```bash
npm i playwright            # una vez
php -S 127.0.0.1:8080 -t public &
node tests/aceptacion.js evidencias   # 58/58 casos; deja capturas y resultados.json en evidencias/
```
Las pruebas modifican datos: reimportar los scripts al terminar.

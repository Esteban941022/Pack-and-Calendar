# PACK AND CALENDAR – Módulos 01 a 05

Aplicación web para **PACK AND SERVICES S.A.S.** desarrollada con SCRUM (Parciales 01 a 03).
Equipo: David Esteban Salgado Acosta (20232578041) · Fidel Esteban Beltrán Cobos (20222578061) · Ivonne Alejandra Gualtero Arana (20241578112).
Universidad Distrital Francisco José de Caldas – Sistematización de Datos.

| Sprint | Módulo | Historias |
|---|---|---|
| 01 | Gestión de clientes | HU-0101 a HU-0105 |
| 02 | Gestión de equipos | HU-0201 a HU-0205 |
| 03 | Gestión de servicios | HU-0301 a HU-0305 |
| 04 | Calendario y visitas | HU-0401 Programar visita · HU-0402 Consultar calendario · HU-0403 Modificar visita · HU-0404 Reprogramar visita · HU-0405 Cancelar visita |
| 05 | Mantenimientos e historial | HU-0501 Registrar mantenimiento · HU-0502 Consultar mantenimiento · HU-0503 Modificar información del mantenimiento · HU-0504 Consultar historial de mantenimiento · HU-0505 Registrar observaciones |

## Arquitectura (tres capas sobre MVC)
```
public/index.php          front controller: sesión, autoload PSR-4, tabla de rutas, control de acceso
src/Presentacion/         Controller (base), AuthController, ClienteController, EquipoController,
                          ServicioController, VisitaController, MantenimientoController
views/                    layout, auth/, clientes/, equipos/, servicios/, visitas/, mantenimientos/  (+ public/css/styles.css)
src/Logica/               Usuario, Cliente, Equipo, Servicio, Visita, Mantenimiento, Validacion, ReglaNegocioException
src/Persistencia/         Driver (PDO), UsuarioDAO, ClienteDAO, EquipoDAO, ServicioDAO, VisitaDAO, MantenimientoDAO, AuditoriaDAO
config/config.php         conexión (o variables DB_DSN, DB_USER, DB_PASS)
database/                 01_pack_and_calendar.sql (16 tablas, 6 vistas) · 02_datos_prueba.sql · instalar_bd.bat
tests/                    aceptacion.js (M01–M03, 58 casos) · sprint04/ (23 casos) · sprint05/ (21 casos) · comun.js
docs/diagramas/           fuentes PlantUML de los diagramas de los sprints 01 a 03
```
Reglas: los controladores solo llaman a la capa lógica; solo las DAO tienen SQL; solo el Driver habla con MySQL.

### Rutas nuevas
| Ruta (`index.php?r=`) | Controlador → método | Historia |
|---|---|---|
| `visitas` | VisitaController::verCalendario (Mes / Semana / Día) | HU-0402 |
| `visitas/nueva` | VisitaController::programarVisita | HU-0401 |
| `visitas/ver&id=` | VisitaController::verVisita | HU-0402 |
| `visitas/editar&id=` | VisitaController::modificarVisita | HU-0403 |
| `visitas/reprogramar&id=` | VisitaController::reprogramarVisita | HU-0404 |
| `visitas/cancelar&id=` (POST) | VisitaController::cancelarVisita | HU-0405 |
| `visitas/historial&id=` | VisitaController::verHistorialReprogramaciones | HU-0404 |
| `visitas/agenda` | VisitaController::consultarAgendaTecnico | HU-0402 (CU40) |
| `visitas/estado&id=` (POST) | VisitaController::avanzarVisita (iniciar / realizada) | apoyo |
| `mantenimientos` | MantenimientoController::listar | HU-0502 |
| `mantenimientos/nuevo` (`&visita=` o `&equipo=`) | MantenimientoController::registrar | HU-0501 |
| `mantenimientos/ver&id=` | MantenimientoController::verDetalle | HU-0502 |
| `mantenimientos/editar&id=` | MantenimientoController::modificar | HU-0503 |
| `mantenimientos/anular&id=` (POST) | MantenimientoController::anular | HU-0503 |
| `mantenimientos/historial&equipo=` | MantenimientoController::verHistorialEquipo | HU-0504 |
| `mantenimientos/observacion&id=` (POST) | MantenimientoController::registrarObservacion | HU-0505 |

## Instalación con XAMPP (Windows)
1. Copiar la carpeta `pack-and-calendar` en `C:\xampp\htdocs\`.
2. Iniciar **Apache** y **MySQL** en el panel de XAMPP.
3. Doble clic en `database\instalar_bd.bat` (borra y crea de nuevo la base con los datos de demostración).
   También se puede en `http://localhost/phpmyadmin` → **Importar** → `01_pack_and_calendar.sql` y luego `02_datos_prueba.sql`.
4. Si el usuario `root` de MySQL tiene contraseña, escribirla en `config/config.php`.
5. Abrir `http://localhost/pack-and-calendar/public/`.

Sin XAMPP: `php -S 127.0.0.1:8080 -t public` y abrir `http://127.0.0.1:8080`.
Requisitos: PHP 8.0+ con pdo_mysql; MySQL 8 (MariaDB 10.4+ también funciona).

## Usuarios de prueba (contraseña de todos: `PackCal2026*`)
| Rol | Correo | Qué puede hacer en los módulos 04 y 05 |
|---|---|---|
| Administrador | admin@packandservices.com | Todo: programar, modificar, reprogramar y cancelar visitas; registrar, editar y anular mantenimientos |
| Auxiliar administrativo | auxiliar@packandservices.com | Igual que el Administrador |
| Técnico (Jhon Suárez) | tecnico@packandservices.com | Solo ve sus visitas; registra mantenimientos y observaciones propios; edita solo sus mantenimientos En ejecución |
| Técnico (Carlos Ramírez) | tecnico2@packandservices.com | Igual que Jhon |

Detalle de las pruebas en `tests/README.md`.

Datos de demostración: 12 visitas (VIS-0000001 a VIS-0000012, enero de 2027; Carlos tiene 4 visitas el 14/01/2027 = cupo completo),
10 mantenimientos (MNT-0000001 a MNT-0000010; EQ-0000001 tiene 2 preventivos, 2 correctivos y 1 anulado) y 8 observaciones.
EQ-0000009 está dado de baja. Para volver a los datos iniciales después de una demostración, ejecutar de nuevo `instalar_bd.bat`.

## Pruebas de aceptación (Playwright)
```bash
npm install && npx playwright install chromium   # una vez
php -S 127.0.0.1:8080 -t public &
npm run test:all     # 23 (Sprint 04) + 21 (Sprint 05) + 58 (regresión M01–M03) y evidencias/reporte.html
```
Cada caso se identifica como `CP-<HU>-<CA>` y deja una captura y `resultados.json` en la carpeta de evidencias.

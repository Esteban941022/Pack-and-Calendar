# Pruebas de aceptación – PACK AND CALENDAR

Un caso automatizado (Playwright) por criterio de aceptación, identificado como `CP-<HU>-<CA>`
(trazabilidad HU → CA → caso → evidencia). Cada caso deja una captura y `resultados.json`.

| Suite | Archivo | Casos |
|---|---|---|
| Sprint 04 – Calendario y visitas | `tests/sprint04/aceptacion.js` | 23 (CP-0401-CA1 a CP-0405-CA4) |
| Sprint 05 – Mantenimientos e historial | `tests/sprint05/aceptacion.js` | 21 (CP-0501-CA1 a CP-0505-CA4) |
| Regresión módulos 01 a 03 | `tests/aceptacion.js` | 58 |

## Cómo ejecutarlas
```bash
npm install                              # instala Playwright (una vez)
npx playwright install chromium          # descarga el navegador (una vez)
php -S 127.0.0.1:8080 -t public          # en otra consola, con MySQL encendido
npm run test:all                         # las 102 pruebas + evidencias/reporte.html
```
Comandos sueltos: `npm run test:s04`, `npm run test:s05`, `npm run test:regresion`, `npm run test:reporte`.

- Las suites reinstalan la base `pack_and_calendar` antes de empezar: no ejecutarlas sobre datos reales.
- Si `mysql` no está en el PATH (XAMPP en Windows), defina antes
  `set MYSQL="C:\xampp\mysql\bin\mysql.exe" -u root --default-character-set=utf8mb4`.
- Usuarios: `tecnico@` = Jhon Suárez y `tecnico2@` = Carlos Ramírez (contraseña `PackCal2026*`).
- Las fechas de ejecución de mantenimiento no pueden ser futuras: los casos usan la fecha del día.

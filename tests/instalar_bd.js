// Reinstala la base pack_and_calendar con los datos de demostración (la usa «npm run test:regresion»).
const path = require('path');
const { execSync } = require('child_process');
const DB = path.join(__dirname, '..', 'database');
const mysql = process.env.MYSQL || 'mysql --default-character-set=utf8mb4';
execSync(`${mysql} < "${DB}/01_pack_and_calendar.sql" && ${mysql} < "${DB}/02_datos_prueba.sql"`, { stdio: 'inherit' });
console.log('Base de datos reinstalada.');

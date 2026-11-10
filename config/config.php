<?php
// Configuración de conexión. Por defecto usa SQLite (data/pack.sqlite) para pruebas;
// en producción defina DB_DSN, DB_USER y DB_PASS para MySQL, p. ej.:
//   DB_DSN="mysql:host=localhost;dbname=pack_and_calendar;charset=utf8mb4"
return [
    'dsn'  => getenv('DB_DSN') ?: 'sqlite:' . __DIR__ . '/../data/pack.sqlite',
    'user' => getenv('DB_USER') ?: null,
    'pass' => getenv('DB_PASS') ?: null,
    'por_pagina' => 5,
];

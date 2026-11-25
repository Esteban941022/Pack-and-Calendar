<?php
// Conexión a MySQL. Cambie usuario y clave según su instalación (XAMPP: root sin clave).
return [
    'dsn'        => getenv('DB_DSN')  ?: 'mysql:host=localhost;dbname=pack_and_calendar;charset=utf8mb4',
    'usuario'    => getenv('DB_USER') ?: 'root',
    'clave'      => getenv('DB_PASS') !== false ? getenv('DB_PASS') : '',
    'por_pagina' => 5,
];

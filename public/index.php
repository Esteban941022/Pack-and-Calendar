<?php
// Front controller de PACK AND CALENDAR (patrón MVC).
declare(strict_types=1);
session_start();
date_default_timezone_set('America/Bogota');

spl_autoload_register(function (string $clase): void {
    if (str_starts_with($clase, 'App\\')) {
        require __DIR__ . '/../src/' . str_replace('\\', '/', substr($clase, 4)) . '.php';
    }
});

$config = require __DIR__ . '/../config/config.php';
require __DIR__ . '/../src/helpers.php';

$rutas = [
    'login'             => ['AuthController', 'login', false],
    'logout'            => ['AuthController', 'logout', false],
    'clientes'          => ['ClienteController', 'index', true],
    'clientes/nuevo'    => ['ClienteController', 'nuevo', true],
    'clientes/ver'      => ['ClienteController', 'ver', true],
    'clientes/editar'   => ['ClienteController', 'editar', true],
    'clientes/equipos'  => ['ClienteController', 'equipos', true],
    'clientes/historial'=> ['ClienteController', 'historial', true],
];

$r = $_GET['r'] ?? 'clientes';
if (!isset($rutas[$r])) {
    http_response_code(404);
    $r = 'clientes';
}
[$ctrl, $accion, $protegida] = $rutas[$r];
if ($protegida && empty($_SESSION['usuario'])) {
    header('Location: index.php?r=login');
    exit;
}
$clase = 'App\\Controllers\\' . $ctrl;
(new $clase($config))->$accion();

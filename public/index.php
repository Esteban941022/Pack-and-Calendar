<?php
// Front controller de PACK AND CALENDAR (arquitectura en tres capas: Presentación, Lógica y Persistencia).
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

// ruta => [controlador, método, requiere sesión]
$rutas = [
    'login'               => ['AuthController', 'iniciarSesion', false],
    'logout'              => ['AuthController', 'cerrarSesion', false],
    // Módulo 01 - Clientes
    'clientes'            => ['ClienteController', 'listarClientes', true],
    'clientes/nuevo'      => ['ClienteController', 'registrarCliente', true],
    'clientes/ver'        => ['ClienteController', 'verCliente', true],
    'clientes/editar'     => ['ClienteController', 'modificarCliente', true],
    'clientes/equipos'    => ['ClienteController', 'consultarEquiposAsociados', true],
    'clientes/historial'  => ['ClienteController', 'consultarHistorialCliente', true],
    // Módulo 02 - Equipos
    'equipos'             => ['EquipoController', 'listarEquipos', true],
    'equipos/nuevo'       => ['EquipoController', 'registrarEquipo', true],
    'equipos/ver'         => ['EquipoController', 'verEquipo', true],
    'equipos/editar'      => ['EquipoController', 'modificarEquipo', true],
    'equipos/asociar'     => ['EquipoController', 'asociarEquipo', true],
    'equipos/historial'   => ['EquipoController', 'consultarHistorialEquipo', true],
    // Módulo 03 - Servicios
    'servicios'           => ['ServicioController', 'listarServicios', true],
    'servicios/nuevo'     => ['ServicioController', 'registrarServicio', true],
    'servicios/ver'       => ['ServicioController', 'verServicio', true],
    'servicios/editar'    => ['ServicioController', 'modificarServicio', true],
    'servicios/asignar'   => ['ServicioController', 'asignarTecnico', true],
    'servicios/estado'    => ['ServicioController', 'cambiarEstadoServicio', true],
    'servicios/agenda'    => ['ServicioController', 'consultarAgenda', true],
    'servicios/equipos'   => ['ServicioController', 'listarEquiposCliente', true],
    // Módulo 04 - Calendario y visitas
    'visitas'                   => ['VisitaController', 'verCalendario', true],
    'visitas/calendario'        => ['VisitaController', 'verCalendario', true],
    'visitas/nueva'             => ['VisitaController', 'programarVisita', true],
    'visitas/ver'               => ['VisitaController', 'verVisita', true],
    'visitas/editar'            => ['VisitaController', 'modificarVisita', true],
    'visitas/reprogramar'       => ['VisitaController', 'reprogramarVisita', true],
    'visitas/cancelar'          => ['VisitaController', 'cancelarVisita', true],
    'visitas/estado'            => ['VisitaController', 'avanzarVisita', true],
    'visitas/agenda'            => ['VisitaController', 'consultarAgendaTecnico', true],
    'visitas/historial'         => ['VisitaController', 'verHistorialReprogramaciones', true],
    // Módulo 05 - Mantenimientos e historial
    'mantenimientos'            => ['MantenimientoController', 'listar', true],
    'mantenimientos/listar'     => ['MantenimientoController', 'listar', true],
    'mantenimientos/nuevo'      => ['MantenimientoController', 'registrar', true],
    'mantenimientos/ver'        => ['MantenimientoController', 'verDetalle', true],
    'mantenimientos/editar'     => ['MantenimientoController', 'modificar', true],
    'mantenimientos/anular'     => ['MantenimientoController', 'anular', true],
    'mantenimientos/historial'  => ['MantenimientoController', 'verHistorialEquipo', true],
    'mantenimientos/observacion'=> ['MantenimientoController', 'registrarObservacion', true],
];

$r = $_GET['r'] ?? 'clientes';
if (!isset($rutas[$r])) {
    http_response_code(404);
    $r = 'clientes';
}
[$controlador, $metodo, $protegida] = $rutas[$r];
if ($protegida && empty($_SESSION['usuario'])) {
    header('Location: index.php?r=login');
    exit;
}
$clase = 'App\\Presentacion\\' . $controlador;
(new $clase($config))->$metodo();

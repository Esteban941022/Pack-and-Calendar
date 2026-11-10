<?php
// Pruebas unitarias del Módulo 01 (sin dependencias). Uso: php tests/run_tests.php
spl_autoload_register(fn($c) => str_starts_with($c, 'App\\') ? require __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, 4)) . '.php' : null);
date_default_timezone_set('America/Bogota');

use App\Core\{Driver, Validacion};
use App\Models\{Cliente, Equipo, Servicio, Auditoria, Usuario};

// Base de datos temporal y aislada
$tmp = sys_get_temp_dir() . '/pack_test_' . getmypid() . '.sqlite';
putenv('DB_DSN=sqlite:' . $tmp);
ob_start();
require __DIR__ . '/../database/instalar.php';
ob_end_clean();
Driver::configurar(['dsn' => 'sqlite:' . $tmp, 'user' => null, 'pass' => null]);

$ok = 0; $fallas = 0;
function prueba(string $nombre, callable $fn): void
{
    global $ok, $fallas;
    try {
        $fn();
        $ok++;
        echo "  [OK]    $nombre\n";
    } catch (Throwable $e) {
        $fallas++;
        echo "  [FALLA] $nombre -> {$e->getMessage()}\n";
    }
}
function afirmar(bool $c, string $msg = 'aserción falsa'): void
{
    if (!$c) throw new Exception($msg);
}

$valido = ['tipo_documento' => 'NIT', 'num_documento' => '900111222-3', 'razon_social' => 'Metalmecánica Prueba S.A.S.',
    'nombre_contacto' => 'Ana', 'telefono' => '6015551234', 'correo' => 'Contacto@Prueba.co', 'direccion' => 'Calle 1 # 2-3', 'ciudad' => 'Bogotá'];

echo "HU-0101 Registrar cliente\n";
prueba('Datos válidos no generan errores', fn() => afirmar(Validacion::validarCliente($valido) === []));
prueba('Campos obligatorios vacíos se reportan', function () use ($valido) {
    $e = Validacion::validarCliente(array_merge($valido, ['razon_social' => '', 'ciudad' => ' ']));
    afirmar(isset($e['razon_social'], $e['ciudad']) && count($e) === 2);
});
prueba('Correo inválido se rechaza', fn() => afirmar(isset(Validacion::validarCliente(array_merge($valido, ['correo' => 'sin-arroba']))['correo'])));
prueba('Teléfono con letras o longitud inválida se rechaza', function () use ($valido) {
    afirmar(isset(Validacion::validarCliente(array_merge($valido, ['telefono' => '31A']))['telefono']));
    afirmar(isset(Validacion::validarCliente(array_merge($valido, ['telefono' => '123456789012']))['telefono']));
});
prueba('Registro guarda cliente Activo, correo en minúsculas y auditoría', function () use ($valido) {
    $id = Cliente::registrar($valido, 1);
    $c = Cliente::consultar($id);
    afirmar($c['estado'] === 'Activo' && $c['correo'] === 'contacto@prueba.co' && $c['fecha_registro'] !== null);
    afirmar(Auditoria::consultarPorCliente($id)[0]['accion'] === 'Creacion');
});
prueba('Documento duplicado se detecta', fn() => afirmar(Cliente::existeDocumento('NIT', '900111222-3')));
prueba('Mismo número con otro tipo de documento no es duplicado', fn() => afirmar(!Cliente::existeDocumento('CC', '900111222-3')));

echo "HU-0102 Consultar cliente\n";
prueba('Búsqueda parcial sin distinguir mayúsculas', fn() => afirmar(Cliente::buscar('SABANA')['total'] === 1));
prueba('Búsqueda por ciudad', fn() => afirmar(Cliente::buscar('bogotá')['total'] === 3));
prueba('Búsqueda sin coincidencias devuelve 0', fn() => afirmar(Cliente::buscar('zzzz')['total'] === 0));
prueba('Paginación de 5 por página', function () {
    $r = Cliente::buscar('', 1, 5);
    afirmar(count($r['filas']) === 5 && $r['paginas'] === 2);
});
prueba('Criterio de 1 carácter o con símbolos se rechaza', fn() => afirmar(Validacion::validarCriterio('a') !== null && Validacion::validarCriterio("x'; DROP") !== null));

echo "HU-0103 Modificar información del cliente\n";
prueba('Sin cambios no hay campos modificados', function () {
    $c = Cliente::consultar(2);
    afirmar(Cliente::detectarCambios($c, $c) === []);
});
prueba('Modificación actualiza y audita valor anterior y nuevo', function () {
    $c = Cliente::consultar(2);
    $cambios = Cliente::detectarCambios($c, array_merge($c, ['telefono' => '6019998877', 'ciudad' => 'Funza']));
    afirmar(count($cambios) === 2);
    Cliente::modificar(2, $cambios, 2);
    $n = Cliente::consultar(2);
    afirmar($n['telefono'] === '6019998877' && $n['fecha_actualizacion'] !== null);
    $a = Auditoria::consultarPorCliente(2);
    afirmar($a[0]['accion'] === 'Modificacion' && in_array($a[0]['campo'], ['telefono', 'ciudad'], true));
});
prueba('El documento no forma parte de los campos editables', fn() => afirmar(!in_array('num_documento', Cliente::CAMPOS_EDITABLES, true)));
prueba('Técnico no puede editar; Auxiliar sí', fn() => afirmar(!Usuario::puedeEditar(['rol' => 'Tecnico']) && Usuario::puedeEditar(['rol' => 'Auxiliar'])));

echo "HU-0104 Consultar equipos asociados\n";
prueba('Lista solo los equipos del cliente', function () {
    $eq = Equipo::consultarPorCliente(1);
    afirmar(count($eq) === 3 && count(array_filter($eq, fn($e) => (int)$e['id_cliente'] !== 1)) === 0);
});
prueba('Filtro por estado', fn() => afirmar(count(Equipo::consultarPorCliente(1, 'En mantenimiento')) === 1));
prueba('Estado no válido se ignora', fn() => afirmar(count(Equipo::consultarPorCliente(1, 'XYZ')) === 3));
prueba('Cliente sin equipos devuelve 0', fn() => afirmar(Equipo::contarPorCliente(4) === 0));

echo "HU-0105 Consultar historial del cliente\n";
prueba('Historial ordenado del más reciente al más antiguo', function () {
    $h = Servicio::consultarHistorial(1);
    $fechas = array_column($h, 'fecha_servicio');
    $ordenadas = $fechas; rsort($ordenadas);
    afirmar(count($h) === 6 && $fechas === $ordenadas);
});
prueba('Filtro por tipo', fn() => afirmar(count(Servicio::consultarHistorial(1, 'Mantenimiento preventivo')) === 2));
prueba('Filtro por rango de fechas', fn() => afirmar(count(Servicio::consultarHistorial(1, null, '2026-08-01', '2026-08-31')) === 2));
prueba('Rango invertido se rechaza', fn() => afirmar(Validacion::validarRangoFechas('2026-09-01', '2026-08-01') !== null));
prueba('Resumen: total y último servicio', function () {
    $r = Servicio::resumen(Servicio::consultarHistorial(1));
    afirmar($r['total'] === 6 && $r['ultimo'] === '2026-11-25');
});
prueba('Cliente sin servicios devuelve historial vacío', fn() => afirmar(Servicio::consultarHistorial(4) === []));

Driver::cerrarConexion();
@unlink($tmp);
echo "\nResultado: $ok pruebas exitosas, $fallas fallidas.\n";
exit($fallas ? 1 : 0);

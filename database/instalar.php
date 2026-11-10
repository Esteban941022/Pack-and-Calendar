<?php
// Crea el esquema (solo SQLite) y carga los datos de prueba del Sprint 01.
// Uso: php database/instalar.php            (SQLite en data/pack.sqlite)
//      DB_DSN="mysql:..." DB_USER=.. DB_PASS=.. php database/instalar.php   (MySQL; ejecute antes schema_mysql.sql)
spl_autoload_register(fn($c) => str_starts_with($c, 'App\\') ? require __DIR__ . '/../src/' . str_replace('\\', '/', substr($c, 4)) . '.php' : null);
date_default_timezone_set('America/Bogota');

use App\Core\Driver;

$config = require __DIR__ . '/../config/config.php';
if (str_starts_with($config['dsn'], 'sqlite:')) {
    $archivo = substr($config['dsn'], 7);
    @mkdir(dirname($archivo), 0777, true);
    @unlink($archivo);
}
Driver::configurar($config);
$pdo = Driver::establecerConexion();
if (str_starts_with($config['dsn'], 'sqlite:')) {
    $pdo->exec(file_get_contents(__DIR__ . '/schema_sqlite.sql'));
}

$q = fn(string $sql, array $p = []) => Driver::ejecutarConsulta($sql, $p);

// Usuarios (contraseña de todos: PackCal2026*)
$hash = password_hash('PackCal2026*', PASSWORD_DEFAULT);
foreach ([
    ['Laura', 'Méndez Rojas', 'admin@packandservices.com', 'Administrador'],
    ['Andrés', 'Pinzón Vega', 'auxiliar@packandservices.com', 'Auxiliar'],
    ['Carlos', 'Ramírez Ortiz', 'tecnico@packandservices.com', 'Tecnico'],
    ['Jhon', 'Suárez Díaz', 'tecnico2@packandservices.com', 'Tecnico'],
] as [$n, $a, $c, $r]) {
    $q('INSERT INTO usuario (nombres, apellidos, correo, contrasena_hash, rol) VALUES (?,?,?,?,?)', [$n, $a, $c, $hash, $r]);
}

$clientes = [
    ['NIT', '900456123-1', 'Alimentos La Sabana S.A.S.', 'Marta Gómez', '6017452310', 'compras@lasabana.com.co', 'Cra 68 # 13-45 Bodega 3', 'Bogotá'],
    ['NIT', '901234567-8', 'Plásticos Andinos Ltda.', 'Jorge Castaño', '6014128899', 'mantenimiento@plasticosandinos.co', 'Calle 17 # 69-20', 'Bogotá'],
    ['NIT', '830112233-4', 'Empaques del Valle S.A.', 'Diana Lozano', '6024856677', 'planta@empaquesvalle.com', 'Autopista Sur # 10-55', 'Cali'],
    ['CC', '79845612', 'Panadería El Trigal', 'Luis Herrera', '3104567890', 'eltrigal@gmail.com', 'Calle 45 Sur # 23-10', 'Soacha'],
    ['NIT', '900987654-3', 'Lácteos Santa Inés S.A.S.', 'Paola Ruiz', '6018234455', 'operaciones@santaines.co', 'Km 3 vía Chía-Cajicá', 'Chía'],
    ['NIT', '901555222-0', 'Textiles Medellín S.A.S.', 'Camilo Arango', '6044443322', 'gerencia@texmed.co', 'Cra 50 # 30-12', 'Medellín'],
];
foreach ($clientes as $i => $c) {
    $q('INSERT INTO cliente (tipo_documento, num_documento, razon_social, nombre_contacto, telefono, correo, direccion, ciudad, estado, fecha_registro, id_usuario_registro)
        VALUES (?,?,?,?,?,?,?,?,?,?,1)', [...$c, $i === 5 ? 'Inactivo' : 'Activo', sprintf('2026-10-%02d 09:00:00', 5 + $i)]);
    $q('INSERT INTO auditoria_cliente (id_cliente, id_usuario, fecha, accion, valor_nuevo) VALUES (?,1,?,\'Creacion\',?)',
        [$i + 1, sprintf('2026-10-%02d 09:00:00', 5 + $i), $c[0] . ' ' . $c[1]]);
}

$equipos = [
    ['PC-0000001', 'Empacadora vertical', 'Bosch', 'SVE 2510', 'BSV-25-77812', 'Planta 1 – línea de granos', 'Operativo', 1],
    ['PC-0000002', 'Selladora de bandejas', 'Multivac', 'T 300', 'MVT-300-1192', 'Planta 1 – cárnicos', 'En mantenimiento', 1],
    ['PC-0000003', 'Banda transportadora', 'Interroll', 'CM-2000', 'INT-CM-55301', 'Bodega 3', 'Operativo', 1],
    ['PC-0000004', 'Inyectora de plástico', 'Engel', 'Victory 200', 'ENG-V200-0931', 'Nave A', 'Operativo', 2],
    ['PC-0000005', 'Termoformadora', 'Illig', 'RDM 70K', 'ILL-RDM-4410', 'Nave B', 'Fuera de servicio', 2],
    ['PC-0000006', 'Encartonadora', 'Krones', 'Variopac', 'KRO-VP-8820', 'Línea final', 'Operativo', 3],
    ['PC-0000007', 'Pasteurizador', 'Tetra Pak', 'Pasteurizer D', 'TP-PD-33019', 'Sala de proceso', 'Operativo', 5],
];
foreach ($equipos as $e) {
    $q('INSERT INTO equipo (codigo, tipo, marca, modelo, num_serie, ubicacion, estado, id_cliente) VALUES (?,?,?,?,?,?,?,?)', $e);
}

$servicios = [
    ['Instalación', 'Instalación y puesta en marcha de empacadora vertical', '2026-03-12', 'Finalizado', 1, 1, 3],
    ['Mantenimiento preventivo', 'Mantenimiento preventivo trimestral de empacadora', '2026-06-18', 'Finalizado', 1, 1, 3],
    ['Diagnóstico', 'Diagnóstico por fuga de vacío en selladora', '2026-08-04', 'Finalizado', 1, 2, 4],
    ['Mantenimiento correctivo', 'Cambio de resistencia de sellado', '2026-08-11', 'Finalizado', 1, 2, 4],
    ['Asesoría', 'Asesoría para ampliación de línea de granos', '2026-09-22', 'Finalizado', 1, null, 3],
    ['Mantenimiento preventivo', 'Mantenimiento preventivo trimestral de empacadora', '2026-11-25', 'Programado', 1, 1, 3],
    ['Mantenimiento correctivo', 'Reparación de husillo de inyección', '2026-07-30', 'Finalizado', 2, 4, 4],
    ['Diagnóstico', 'Termoformadora no calienta', '2026-10-28', 'En proceso', 2, 5, 3],
    ['Instalación', 'Instalación de encartonadora', '2026-05-15', 'Finalizado', 3, 6, 4],
    ['Mantenimiento preventivo', 'Revisión semestral de pasteurizador', '2026-09-03', 'Finalizado', 5, 7, 3],
];
foreach ($servicios as $s) {
    $q('INSERT INTO servicio (tipo, descripcion, fecha_servicio, estado, id_cliente, id_equipo, id_usuario_responsable) VALUES (?,?,?,?,?,?,?)', $s);
}
echo "Base de datos instalada: " . count($clientes) . " clientes, " . count($equipos) . " equipos, " . count($servicios) . " servicios.\n";

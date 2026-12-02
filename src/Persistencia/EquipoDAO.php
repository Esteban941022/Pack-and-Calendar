<?php
namespace App\Persistencia;

/** EquipoDAO: acceso a las tablas equipo y equipo_asociacion. */
class EquipoDAO
{
    public static function generarCodigoEquipo(): string
    {
        $siguiente = (int) Driver::consultarValor('SELECT COALESCE(MAX(id_equipo), 0) + 1 FROM equipo');
        return sprintf('EQ-%07d', $siguiente);
    }

    public static function existeSerie(string $serie, int $excluirId = 0): bool
    {
        return (int) Driver::consultarValor('SELECT COUNT(*) FROM equipo WHERE num_serie = ? AND id_equipo <> ?', [$serie, $excluirId]) > 0;
    }

    public static function insertarEquipo(array $e, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            "INSERT INTO equipo (codigo, tipo, marca, modelo, num_serie, ubicacion, fecha_instalacion, estado, id_cliente, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, ?, ?, 'Operativo', ?, ?)",
            [$e['codigo'], $e['tipo'], $e['marca'], $e['modelo'], $e['num_serie'], $e['ubicacion'] ?: null,
             $e['fecha_instalacion'] ?: null, $e['id_cliente'] ?: null, $idUsuario]);
        return Driver::ultimoId();
    }

    public static function buscarEquipos(string $criterio, string $estado): array
    {
        $like = '%' . $criterio . '%';
        $sql = "SELECT * FROM v_equipo_cliente
                 WHERE (codigo LIKE ? OR num_serie LIKE ? OR marca LIKE ? OR modelo LIKE ? OR tipo LIKE ? OR COALESCE(razon_social,'') LIKE ?)";
        $parametros = [$like, $like, $like, $like, $like, $like];
        if ($estado !== '') {
            $sql .= ' AND estado = ?';
            $parametros[] = $estado;
        }
        return Driver::consultarFilas($sql . ' ORDER BY codigo', $parametros);
    }

    public static function obtenerEquipo(int $idEquipo): ?array
    {
        return Driver::consultarFila('SELECT * FROM v_equipo_cliente WHERE id_equipo = ?', [$idEquipo]);
    }

    public static function actualizarEquipo(int $idEquipo, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor === '' ? null : $valor;
        }
        $valores[] = $idEquipo;
        Driver::ejecutarConsulta('UPDATE equipo SET ' . implode(', ', $sets) . ', fecha_actualizacion = NOW() WHERE id_equipo = ?', $valores);
    }

    public static function listarEquiposCliente(int $idCliente, string $estado = ''): array
    {
        $sql = 'SELECT * FROM equipo WHERE id_cliente = ?';
        $parametros = [$idCliente];
        if ($estado !== '') {
            $sql .= ' AND estado = ?';
            $parametros[] = $estado;
        }
        return Driver::consultarFilas($sql . ' ORDER BY codigo', $parametros);
    }

    public static function contarEquiposCliente(int $idCliente): int
    {
        return (int) Driver::consultarValor('SELECT COUNT(*) FROM equipo WHERE id_cliente = ?', [$idCliente]);
    }

    public static function cerrarAsociacionVigente(int $idEquipo): void
    {
        Driver::ejecutarConsulta('UPDATE equipo_asociacion SET fecha_fin = NOW() WHERE id_equipo = ? AND fecha_fin IS NULL', [$idEquipo]);
    }

    public static function insertarAsociacion(int $idEquipo, int $idCliente, string $motivo, int $idUsuario): void
    {
        Driver::ejecutarConsulta('INSERT INTO equipo_asociacion (id_equipo, id_cliente, motivo, id_usuario) VALUES (?, ?, ?, ?)',
            [$idEquipo, $idCliente, $motivo, $idUsuario]);
    }

    public static function listarAsociaciones(int $idEquipo): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, c.razon_social, CONCAT(u.nombres, ' ', u.apellidos) AS usuario
               FROM equipo_asociacion a JOIN cliente c ON c.id_cliente = a.id_cliente JOIN usuario u ON u.id_usuario = a.id_usuario
              WHERE a.id_equipo = ? ORDER BY a.fecha_inicio DESC, a.id_asociacion DESC", [$idEquipo]);
    }

    public static function actualizarEstadoEquipo(int $idEquipo, string $estado): void
    {
        Driver::ejecutarConsulta('UPDATE equipo SET estado = ?, fecha_actualizacion = NOW() WHERE id_equipo = ?', [$estado, $idEquipo]);
    }

    /** Equipos que pueden recibir mantenimiento (todos menos los dados de baja), con su cliente. */
    public static function listarEquiposActivos(): array
    {
        return Driver::consultarFilas("SELECT * FROM v_equipo_cliente WHERE estado <> 'Dado de baja' ORDER BY codigo");
    }
}

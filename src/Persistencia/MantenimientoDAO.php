<?php
namespace App\Persistencia;

/**
 * MantenimientoDAO: acceso a mantenimiento, mantenimiento_observacion y a las vistas v_mantenimiento_detalle y
 * v_historial_mantenimiento (Módulo 05). Las observaciones son inmutables: esta clase solo las inserta y las lista,
 * no tiene métodos para actualizarlas ni borrarlas.
 */
class MantenimientoDAO
{
    public static function generarCodigo(): string
    {
        $siguiente = (int) Driver::consultarValor('SELECT COALESCE(MAX(id_mantenimiento), 0) + 1 FROM mantenimiento');
        return sprintf('MNT-%07d', $siguiente);
    }

    public static function insertarMantenimiento(array $m, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            'INSERT INTO mantenimiento (codigo, id_equipo, id_servicio, id_visita, id_tecnico, tipo, fecha_ejecucion, trabajo_realizado, estado, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$m['codigo'], $m['id_equipo'], $m['id_servicio'] ?: null, $m['id_visita'] ?: null, $m['id_tecnico'], $m['tipo'],
             $m['fecha_ejecucion'], $m['trabajo_realizado'], $m['estado'], $idUsuario]);
        return Driver::ultimoId();
    }

    public static function obtenerPorId(int $idMantenimiento): ?array
    {
        return Driver::consultarFila('SELECT * FROM v_mantenimiento_detalle WHERE id_mantenimiento = ?', [$idMantenimiento]);
    }

    public static function actualizarMantenimiento(int $idMantenimiento, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor === '' ? null : $valor;
        }
        $valores[] = $idMantenimiento;
        Driver::ejecutarConsulta('UPDATE mantenimiento SET ' . implode(', ', $sets) . ', fecha_actualizacion = NOW() WHERE id_mantenimiento = ?', $valores);
    }

    /** HU-0502: filtros combinados con Y lógico; texto sobre código, equipo, serie, cliente y trabajo realizado. */
    private static function filtrar(array $f): array
    {
        $sql = ' FROM v_mantenimiento_detalle WHERE 1 = 1';
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $sql .= " AND (codigo LIKE ? OR codigo_equipo LIKE ? OR num_serie LIKE ? OR COALESCE(cliente, '') LIKE ? OR trabajo_realizado LIKE ?)";
            array_push($p, ...array_fill(0, 5, '%' . $f['q'] . '%'));
        }
        foreach (['id_equipo', 'id_cliente', 'id_tecnico', 'tipo', 'estado'] as $campo) {
            if (($f[$campo] ?? '') !== '') {
                $sql .= " AND $campo = ?";
                $p[] = $f[$campo];
            }
        }
        if (($f['desde'] ?? '') !== '') { $sql .= ' AND fecha_ejecucion >= ?'; $p[] = $f['desde']; }
        if (($f['hasta'] ?? '') !== '') { $sql .= ' AND fecha_ejecucion <= ?'; $p[] = $f['hasta']; }
        return [$sql, $p];
    }

    public static function buscarMantenimientos(array $f): array
    {
        [$sql, $p] = self::filtrar($f);
        $cantidad = (int)($f['limite'] ?? 10);
        $desde = (int)($f['desplazamiento'] ?? 0);
        return Driver::consultarFilas("SELECT *$sql ORDER BY fecha_ejecucion DESC, id_mantenimiento DESC LIMIT $cantidad OFFSET $desde", $p);
    }

    /** HU-0503: la anulación cambia el estado y guarda motivo y fecha; nunca borra la fila. */
    public static function anularMantenimiento(int $idMantenimiento, string $motivo): void
    {
        Driver::ejecutarConsulta(
            "UPDATE mantenimiento SET estado = 'Anulado', motivo_anulacion = ?, fecha_anulacion = NOW(), fecha_actualizacion = NOW()
              WHERE id_mantenimiento = ?", [$motivo, $idMantenimiento]);
    }

    public static function contarMantenimientos(array $f): int
    {
        [$sql, $p] = self::filtrar($f);
        return (int) Driver::consultarValor("SELECT COUNT(*)$sql", $p);
    }

    /** HU-0504: indicadores del equipo sin contar los anulados (DEF-12: la última fecha también excluye anulados). */
    public static function obtenerIndicadoresEquipo(int $idEquipo): array
    {
        return Driver::consultarFila(
            "SELECT COUNT(*) AS total,
                    COALESCE(SUM(tipo = 'Preventivo'), 0) AS preventivos,
                    COALESCE(SUM(tipo = 'Correctivo'), 0) AS correctivos,
                    COALESCE(SUM(tipo = 'Predictivo'), 0) AS predictivos,
                    MAX(fecha_ejecucion) AS ultima_fecha
               FROM mantenimiento WHERE id_equipo = ? AND estado <> 'Anulado'", [$idEquipo]);
    }

    /** HU-0504: línea de tiempo por equipo, de la más reciente a la más antigua (en empate, por id descendente). */
    public static function listarHistorialPorEquipo(int $idEquipo, array $filtros): array
    {
        $tipo = (string)($filtros['tipo'] ?? '');
        $desde = (string)($filtros['desde'] ?? '');
        $hasta = (string)($filtros['hasta'] ?? '');
        $incluirAnulados = !empty($filtros['anulados']);
        $sql = 'SELECT * FROM v_historial_mantenimiento WHERE id_equipo = ?';
        $p = [$idEquipo];
        if (!$incluirAnulados) { $sql .= " AND estado <> 'Anulado'"; }
        if ($tipo !== '') { $sql .= ' AND tipo = ?'; $p[] = $tipo; }
        if ($desde !== '') { $sql .= ' AND fecha_ejecucion >= ?'; $p[] = $desde; }
        if ($hasta !== '') { $sql .= ' AND fecha_ejecucion <= ?'; $p[] = $hasta; }
        return Driver::consultarFilas($sql . ' ORDER BY fecha_ejecucion DESC, id_mantenimiento DESC', $p);
    }

    public static function insertarObservacion(int $idMantenimiento, array $o, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            'INSERT INTO mantenimiento_observacion (id_mantenimiento, fallas_detectadas, repuestos_usados, recomendaciones, id_usuario)
             VALUES (?, ?, ?, ?, ?)',
            [$idMantenimiento, $o['fallas_detectadas'] ?: null, $o['repuestos_usados'] ?: null, $o['recomendaciones'] ?: null, $idUsuario]);
        return Driver::ultimoId();
    }

    /** Bitácora en orden cronológico con autor y fecha. */
    public static function listarObservaciones(int $idMantenimiento): array
    {
        return Driver::consultarFilas(
            "SELECT o.*, CONCAT(u.nombres, ' ', u.apellidos) AS autor FROM mantenimiento_observacion o
               JOIN usuario u ON u.id_usuario = o.id_usuario WHERE o.id_mantenimiento = ? ORDER BY o.fecha_registro, o.id_observacion", [$idMantenimiento]);
    }

    /** Servicios no cancelados de un equipo (para vincularlos al registrar un mantenimiento). */
    public static function listarServiciosEquipo(int $idEquipo): array
    {
        return Driver::consultarFilas(
            "SELECT id_servicio, codigo, tipo, estado, id_tecnico FROM servicio WHERE id_equipo = ? AND estado <> 'Cancelado' ORDER BY fecha_solicitud DESC", [$idEquipo]);
    }
}

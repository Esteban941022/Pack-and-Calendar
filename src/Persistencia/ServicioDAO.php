<?php
namespace App\Persistencia;

/** ServicioDAO: acceso a servicio, servicio_asignacion y servicio_historial_estado. */
class ServicioDAO
{
    public static function generarCodigoServicio(): string
    {
        $siguiente = (int) Driver::consultarValor('SELECT COALESCE(MAX(id_servicio), 0) + 1 FROM servicio');
        return sprintf('SRV-%07d', $siguiente);
    }

    public static function insertarServicio(array $s, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            "INSERT INTO servicio (codigo, tipo, prioridad, descripcion, fecha_programada, estado, id_cliente, id_equipo, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, 'Pendiente', ?, ?, ?)",
            [$s['codigo'], $s['tipo'], $s['prioridad'], $s['descripcion'], $s['fecha_programada'] ?: null,
             $s['id_cliente'], $s['id_equipo'] ?: null, $idUsuario]);
        return Driver::ultimoId();
    }

    public static function buscarServicios(array $f): array
    {
        $sql = 'SELECT * FROM v_servicio_detalle WHERE 1 = 1';
        $p = [];
        if (($f['q'] ?? '') !== '') {
            $sql .= ' AND (codigo LIKE ? OR razon_social LIKE ? OR COALESCE(equipo_codigo, \'\') LIKE ?)';
            $like = '%' . $f['q'] . '%';
            array_push($p, $like, $like, $like);
        }
        foreach (['estado' => 'estado', 'tipo' => 'tipo', 'id_tecnico' => 'id_tecnico', 'prioridad' => 'prioridad'] as $clave => $columna) {
            if (($f[$clave] ?? '') !== '') {
                $sql .= " AND $columna = ?";
                $p[] = $f[$clave];
            }
        }
        if (($f['desde'] ?? '') !== '') { $sql .= ' AND fecha_servicio >= ?'; $p[] = $f['desde']; }
        if (($f['hasta'] ?? '') !== '') { $sql .= ' AND fecha_servicio <= ?'; $p[] = $f['hasta']; }
        return Driver::consultarFilas($sql . " ORDER BY FIELD(prioridad,'Alta','Media','Baja'), fecha_solicitud DESC", $p);
    }

    public static function obtenerServicio(int $idServicio): ?array
    {
        return Driver::consultarFila('SELECT v.*, s.trabajo_realizado, s.motivo_cancelacion FROM v_servicio_detalle v JOIN servicio s ON s.id_servicio = v.id_servicio WHERE v.id_servicio = ?', [$idServicio]);
    }

    public static function actualizarServicio(int $idServicio, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor === '' ? null : $valor;
        }
        $valores[] = $idServicio;
        Driver::ejecutarConsulta('UPDATE servicio SET ' . implode(', ', $sets) . ', fecha_actualizacion = NOW() WHERE id_servicio = ?', $valores);
    }

    /** Historial de servicios de un cliente o de un equipo, del más reciente al más antiguo. */
    public static function listarHistorial(string $columna, int $id, ?string $tipo, ?string $desde, ?string $hasta): array
    {
        $sql = "SELECT * FROM v_servicio_detalle WHERE $columna = ?";
        $p = [$id];
        if ($tipo) { $sql .= ' AND tipo = ?'; $p[] = $tipo; }
        if ($desde) { $sql .= ' AND fecha_servicio >= ?'; $p[] = $desde; }
        if ($hasta) { $sql .= ' AND fecha_servicio <= ?'; $p[] = $hasta; }
        return Driver::consultarFilas($sql . ' ORDER BY fecha_servicio DESC, id_servicio DESC', $p);
    }

    public static function contarServiciosTecnicoDia(int $idTecnico, string $fecha, int $excluirServicio): int
    {
        return (int) Driver::consultarValor(
            "SELECT COUNT(*) FROM servicio WHERE id_tecnico = ? AND fecha_programada = ? AND estado IN ('Programado','En proceso') AND id_servicio <> ?",
            [$idTecnico, $fecha, $excluirServicio]);
    }

    public static function cerrarAsignacionVigente(int $idServicio): void
    {
        Driver::ejecutarConsulta('UPDATE servicio_asignacion SET vigente = FALSE WHERE id_servicio = ? AND vigente = TRUE', [$idServicio]);
    }

    public static function insertarAsignacion(int $idServicio, int $idTecnico, ?string $motivo, int $idUsuario): void
    {
        Driver::ejecutarConsulta('INSERT INTO servicio_asignacion (id_servicio, id_tecnico, motivo, id_usuario_asigna) VALUES (?, ?, ?, ?)',
            [$idServicio, $idTecnico, $motivo, $idUsuario]);
    }

    public static function listarAsignaciones(int $idServicio): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(t.nombres, ' ', t.apellidos) AS tecnico, CONCAT(u.nombres, ' ', u.apellidos) AS usuario
               FROM servicio_asignacion a JOIN usuario t ON t.id_usuario = a.id_tecnico JOIN usuario u ON u.id_usuario = a.id_usuario_asigna
              WHERE a.id_servicio = ? ORDER BY a.id_asignacion DESC", [$idServicio]);
    }

    public static function insertarHistorialEstado(int $idServicio, ?string $anterior, string $nuevo, ?string $observacion, int $idUsuario): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO servicio_historial_estado (id_servicio, estado_anterior, estado_nuevo, observacion, id_usuario) VALUES (?, ?, ?, ?, ?)',
            [$idServicio, $anterior, $nuevo, $observacion, $idUsuario]);
    }

    public static function listarHistorialEstados(int $idServicio): array
    {
        return Driver::consultarFilas(
            "SELECT h.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM servicio_historial_estado h
               JOIN usuario u ON u.id_usuario = h.id_usuario WHERE h.id_servicio = ? ORDER BY h.id_historial DESC", [$idServicio]);
    }

    public static function listarAgendaTecnico(int $idTecnico): array
    {
        return Driver::consultarFilas(
            "SELECT * FROM v_servicio_detalle WHERE id_tecnico = ? AND estado IN ('Programado','En proceso')
              ORDER BY fecha_programada, FIELD(prioridad,'Alta','Media','Baja')", [$idTecnico]);
    }

    /** Servicios del cliente que aún no están cerrados (para vincularlos a una visita o a un mantenimiento). */
    public static function listarServiciosVigentesCliente(int $idCliente): array
    {
        return Driver::consultarFilas(
            "SELECT * FROM v_servicio_detalle WHERE id_cliente = ? AND estado NOT IN ('Finalizado','Cancelado') ORDER BY fecha_solicitud DESC", [$idCliente]);
    }

    /** HU-0404: la reprogramación de la visita mueve también la fecha programada del servicio vinculado. */
    public static function actualizarFechaServicio(int $idServicio, string $fecha): void
    {
        Driver::ejecutarConsulta('UPDATE servicio SET fecha_programada = ?, fecha_actualizacion = NOW() WHERE id_servicio = ?', [$fecha, $idServicio]);
    }
}

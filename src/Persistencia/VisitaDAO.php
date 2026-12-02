<?php
namespace App\Persistencia;

/** VisitaDAO: acceso a visita, visita_reprogramacion y a la vista v_calendario_visitas (Módulo 04). */
class VisitaDAO
{
    /** Estados en los que una visita ocupa la franja y el cupo diario del técnico. */
    private const ACTIVOS = "('Programada','Reprogramada','En curso')";

    public static function generarCodigoVisita(): string
    {
        $siguiente = (int) Driver::consultarValor('SELECT COALESCE(MAX(id_visita), 0) + 1 FROM visita');
        return sprintf('VIS-%07d', $siguiente);
    }

    public static function insertarVisita(array $v, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            "INSERT INTO visita (codigo, id_cliente, id_servicio, id_equipo, id_tecnico, fecha_visita, hora_inicio, hora_fin,
                                 direccion, contacto_planta, notas, estado, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'Programada', ?)",
            [$v['codigo'], $v['id_cliente'], $v['id_servicio'] ?: null, $v['id_equipo'] ?: null, $v['id_tecnico'],
             $v['fecha_visita'], $v['hora_inicio'], $v['hora_fin'], $v['direccion'],
             $v['contacto_planta'] ?: null, $v['notas'] ?: null, $idUsuario]);
        return Driver::ultimoId();
    }

    public static function obtenerVisita(int $idVisita): ?array
    {
        return Driver::consultarFila('SELECT * FROM v_calendario_visitas WHERE id_visita = ?', [$idVisita]);
    }

    public static function actualizarVisita(int $idVisita, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor === '' ? null : $valor;
        }
        $valores[] = $idVisita;
        Driver::ejecutarConsulta('UPDATE visita SET ' . implode(', ', $sets) . ', fecha_actualizacion = NOW() WHERE id_visita = ?', $valores);
    }

    /** HU-0402: visitas del periodo con filtros combinados con Y lógico, en orden cronológico. */
    public static function buscarVisitasCalendario(array $f): array
    {
        $sql = 'SELECT * FROM v_calendario_visitas WHERE fecha_visita BETWEEN ? AND ?';
        $p = [$f['desde'], $f['hasta']];
        foreach (['id_tecnico', 'id_cliente', 'estado'] as $campo) {
            if (($f[$campo] ?? '') !== '') {
                $sql .= " AND $campo = ?";
                $p[] = $f[$campo];
            }
        }
        return Driver::consultarFilas($sql . ' ORDER BY fecha_visita, hora_inicio, id_visita', $p);
    }

    /** Traslape estricto: [inicio, fin) se cruza con otra franja activa del técnico (DEF-09: franjas contiguas sí se permiten). */
    public static function existeTraslapeHorario(int $idTecnico, string $fecha, string $horaInicio, string $horaFin, int $excluirVisita = 0): bool
    {
        return (bool) Driver::consultarValor(
            'SELECT COUNT(*) FROM visita WHERE id_tecnico = ? AND fecha_visita = ? AND estado IN ' . self::ACTIVOS . '
                AND hora_inicio < ? AND hora_fin > ? AND id_visita <> ?',
            [$idTecnico, $fecha, $horaFin, $horaInicio, $excluirVisita]);
    }

    /**
     * Actividades activas del técnico en el día: visitas activas + servicios activos que no tienen una visita activa
     * que los represente. Se excluyen la visita y el servicio que se están programando o editando.
     */
    public static function contarVisitasActivasTecnicoDia(int $idTecnico, string $fecha, int $excluirVisita = 0, int $excluirServicio = 0): int
    {
        return (int) Driver::consultarValor(
            'SELECT (SELECT COUNT(*) FROM visita
                      WHERE id_tecnico = ? AND fecha_visita = ? AND estado IN ' . self::ACTIVOS . '
                        AND id_visita <> ? AND (id_servicio IS NULL OR id_servicio <> ?))
                  + (SELECT COUNT(*) FROM servicio s
                      WHERE s.id_tecnico = ? AND s.fecha_programada = ? AND s.estado IN (\'Programado\',\'En proceso\')
                        AND s.id_servicio <> ?
                        AND NOT EXISTS (SELECT 1 FROM visita v WHERE v.id_servicio = s.id_servicio AND v.estado IN ' . self::ACTIVOS . '))',
            [$idTecnico, $fecha, $excluirVisita, $excluirServicio, $idTecnico, $fecha, $excluirServicio]);
    }

    /** Días con cupo completo (vista v_carga_tecnico) para alertar en el calendario. */
    public static function listarDiasCupoCompleto(string $desde, string $hasta, int $maximo, ?int $idTecnico = null): array
    {
        $sql = "SELECT c.fecha, c.id_tecnico, c.actividades, CONCAT(u.nombres, ' ', u.apellidos) AS tecnico
                  FROM v_carga_tecnico c JOIN usuario u ON u.id_usuario = c.id_tecnico
                 WHERE c.fecha BETWEEN ? AND ? AND c.actividades >= ?";
        $p = [$desde, $hasta, $maximo];
        if ($idTecnico) {
            $sql .= ' AND c.id_tecnico = ?';
            $p[] = $idTecnico;
        }
        return Driver::consultarFilas($sql . ' ORDER BY c.fecha', $p);
    }

    /** HU-0405: la cancelación cambia el estado y guarda motivo y fecha; nunca borra la fila. */
    public static function cancelarVisita(int $idVisita, string $motivo): void
    {
        Driver::ejecutarConsulta(
            "UPDATE visita SET estado = 'Cancelada', motivo_cancelacion = ?, fecha_cancelacion = NOW(), fecha_actualizacion = NOW() WHERE id_visita = ?",
            [$motivo, $idVisita]);
    }

    /** HU-0404: guarda la programación anterior y la nueva con el motivo ($datos = anterior, nueva, motivo). */
    public static function insertarReprogramacion(int $idVisita, array $datos, int $idUsuario): void
    {
        [$a, $n] = [$datos['anterior'], $datos['nueva']];
        Driver::ejecutarConsulta(
            'INSERT INTO visita_reprogramacion (id_visita, fecha_anterior, hora_inicio_anterior, hora_fin_anterior,
                                                fecha_nueva, hora_inicio_nueva, hora_fin_nueva, motivo, id_usuario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [$idVisita, $a['fecha_visita'], $a['hora_inicio'], $a['hora_fin'],
             $n['fecha_visita'], $n['hora_inicio'], $n['hora_fin'], $datos['motivo'], $idUsuario]);
    }

    /** HU-0404: aplica la nueva fecha, franja y técnico y deja la visita en estado Reprogramada. */
    public static function reprogramarVisita(int $idVisita, array $datos): void
    {
        Driver::ejecutarConsulta(
            "UPDATE visita SET fecha_visita = ?, hora_inicio = ?, hora_fin = ?, id_tecnico = ?, estado = 'Reprogramada',
                               fecha_actualizacion = NOW() WHERE id_visita = ?",
            [$datos['fecha_visita'], $datos['hora_inicio'], $datos['hora_fin'], $datos['id_tecnico'], $idVisita]);
    }

    /** CU40: agenda del técnico, visitas activas desde hoy (o en el rango indicado) en orden cronológico. */
    public static function listarAgendaTecnico(int $idTecnico, array $filtros): array
    {
        return Driver::consultarFilas(
            'SELECT * FROM v_calendario_visitas WHERE id_tecnico = ? AND estado IN ' . self::ACTIVOS . '
                AND fecha_visita BETWEEN ? AND ? ORDER BY fecha_visita, hora_inicio',
            [$idTecnico, ($filtros['desde'] ?? '') ?: date('Y-m-d'), ($filtros['hasta'] ?? '') ?: '9999-12-31']);
    }

    public static function listarReprogramaciones(int $idVisita): array
    {
        return Driver::consultarFilas(
            "SELECT r.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM visita_reprogramacion r
               JOIN usuario u ON u.id_usuario = r.id_usuario WHERE r.id_visita = ? ORDER BY r.id_reprogramacion DESC", [$idVisita]);
    }

    /** Visitas de un servicio o de un equipo (para fichas y precargas). */
    public static function listarVisitasEquipo(int $idEquipo): array
    {
        return Driver::consultarFilas('SELECT * FROM v_calendario_visitas WHERE id_equipo = ? ORDER BY fecha_visita DESC', [$idEquipo]);
    }
}

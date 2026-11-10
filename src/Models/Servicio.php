<?php
namespace App\Models;

use App\Core\Driver;

/** Servicio: servicio o mantenimiento prestado al cliente. HU-0105 Consultar historial del cliente. */
class Servicio
{
    public const TIPOS = ['Mantenimiento preventivo', 'Mantenimiento correctivo', 'Diagnóstico', 'Asesoría', 'Instalación'];

    /** Historial ordenado del más reciente al más antiguo, con filtros opcionales. */
    public static function consultarHistorial(int $idCliente, ?string $tipo = null, ?string $desde = null, ?string $hasta = null): array
    {
        $sql = 'SELECT s.*, e.codigo AS equipo_codigo, e.tipo AS equipo_tipo,
                       u.nombres AS resp_nombres, u.apellidos AS resp_apellidos
                  FROM servicio s
             LEFT JOIN equipo e ON e.id_equipo = s.id_equipo
                  JOIN usuario u ON u.id_usuario = s.id_usuario_responsable
                 WHERE s.id_cliente = ?';
        $params = [$idCliente];
        if ($tipo) {
            $sql .= ' AND s.tipo = ?';
            $params[] = $tipo;
        }
        if ($desde) {
            $sql .= ' AND s.fecha_servicio >= ?';
            $params[] = $desde;
        }
        if ($hasta) {
            $sql .= ' AND s.fecha_servicio <= ?';
            $params[] = $hasta;
        }
        return Driver::ejecutarConsulta($sql . ' ORDER BY s.fecha_servicio DESC, s.id_servicio DESC', $params)->fetchAll();
    }

    public static function resumen(array $historial): array
    {
        return [
            'total'  => count($historial),
            'ultimo' => $historial[0]['fecha_servicio'] ?? null,
        ];
    }
}

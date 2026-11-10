<?php
namespace App\Models;

use App\Core\Driver;

/** Equipo: máquina industrial asociada a un cliente. HU-0104 Consultar equipos asociados. */
class Equipo
{
    public const ESTADOS = ['Operativo', 'En mantenimiento', 'Fuera de servicio'];

    public static function consultarPorCliente(int $idCliente, ?string $estado = null): array
    {
        $sql = 'SELECT * FROM equipo WHERE id_cliente = ?';
        $params = [$idCliente];
        if ($estado !== null && $estado !== '' && in_array($estado, self::ESTADOS, true)) {
            $sql .= ' AND estado = ?';
            $params[] = $estado;
        }
        return Driver::ejecutarConsulta($sql . ' ORDER BY codigo', $params)->fetchAll();
    }

    public static function contarPorCliente(int $idCliente): int
    {
        return (int) Driver::ejecutarConsulta('SELECT COUNT(*) AS n FROM equipo WHERE id_cliente = ?', [$idCliente])->fetch()['n'];
    }
}

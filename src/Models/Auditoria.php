<?php
namespace App\Models;

use App\Core\Driver;

/** Auditoria: traza de creación y modificaciones de cada cliente. */
class Auditoria
{
    public static function registrar(int $idCliente, int $idUsuario, string $accion, ?string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_cliente (id_cliente, id_usuario, fecha, accion, campo, valor_anterior, valor_nuevo)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$idCliente, $idUsuario, date('Y-m-d H:i:s'), $accion, $campo, $anterior, $nuevo]
        );
    }

    public static function consultarPorCliente(int $idCliente): array
    {
        return Driver::ejecutarConsulta(
            'SELECT a.*, u.nombres AS usr_nombres, u.apellidos AS usr_apellidos
               FROM auditoria_cliente a JOIN usuario u ON u.id_usuario = a.id_usuario
              WHERE a.id_cliente = ? ORDER BY a.id_auditoria DESC',
            [$idCliente]
        )->fetchAll();
    }
}

<?php
namespace App\Persistencia;

/** AuditoriaDAO: registra y consulta la traza de cambios de clientes, equipos y servicios. */
class AuditoriaDAO
{
    public static function registrarAuditoriaCliente(int $idCliente, int $idUsuario, string $accion, ?string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_cliente (id_cliente, id_usuario, accion, campo, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?, ?)',
            [$idCliente, $idUsuario, $accion, $campo, $anterior, $nuevo]);
    }

    public static function listarAuditoriaCliente(int $idCliente): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM auditoria_cliente a
               JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_cliente = ? ORDER BY a.id_auditoria DESC", [$idCliente]);
    }

    public static function registrarAuditoriaEquipo(int $idEquipo, int $idUsuario, string $accion, ?string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_equipo (id_equipo, id_usuario, accion, campo, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?, ?)',
            [$idEquipo, $idUsuario, $accion, $campo, $anterior, $nuevo]);
    }

    public static function listarAuditoriaEquipo(int $idEquipo): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM auditoria_equipo a
               JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_equipo = ? ORDER BY a.id_auditoria DESC", [$idEquipo]);
    }

    public static function registrarAuditoriaServicio(int $idServicio, int $idUsuario, string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_servicio (id_servicio, id_usuario, campo, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?)',
            [$idServicio, $idUsuario, $campo, $anterior, $nuevo]);
    }

    public static function listarAuditoriaServicio(int $idServicio): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM auditoria_servicio a
               JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_servicio = ? ORDER BY a.id_auditoria DESC", [$idServicio]);
    }
}

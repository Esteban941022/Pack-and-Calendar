<?php
namespace App\Persistencia;

/** AuditoriaDAO: registra y consulta la traza de cambios de clientes, equipos, servicios, visitas y mantenimientos. */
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

    public static function registrarAuditoriaVisita(int $idVisita, int $idUsuario, string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_visita (id_visita, id_usuario, campo, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?)',
            [$idVisita, $idUsuario, $campo, $anterior, $nuevo]);
    }

    public static function listarAuditoriaVisita(int $idVisita): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM auditoria_visita a
               JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_visita = ? ORDER BY a.id_auditoria DESC", [$idVisita]);
    }

    public static function registrarAuditoriaMantenimiento(int $idMantenimiento, int $idUsuario, string $campo, ?string $anterior, ?string $nuevo): void
    {
        Driver::ejecutarConsulta(
            'INSERT INTO auditoria_mantenimiento (id_mantenimiento, id_usuario, campo, valor_anterior, valor_nuevo) VALUES (?, ?, ?, ?, ?)',
            [$idMantenimiento, $idUsuario, $campo, $anterior !== null ? mb_substr($anterior, 0, 300) : null, $nuevo !== null ? mb_substr($nuevo, 0, 300) : null]);
    }

    public static function listarAuditoriaMantenimiento(int $idMantenimiento): array
    {
        return Driver::consultarFilas(
            "SELECT a.*, CONCAT(u.nombres, ' ', u.apellidos) AS usuario FROM auditoria_mantenimiento a
               JOIN usuario u ON u.id_usuario = a.id_usuario WHERE a.id_mantenimiento = ? ORDER BY a.id_auditoria DESC", [$idMantenimiento]);
    }
}

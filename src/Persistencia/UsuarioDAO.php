<?php
namespace App\Persistencia;

/** UsuarioDAO: acceso a la tabla usuario. */
class UsuarioDAO
{
    public static function obtenerPorCorreo(string $correo): ?array
    {
        return Driver::consultarFila('SELECT * FROM usuario WHERE correo = ?', [$correo]);
    }

    public static function obtenerPorId(int $idUsuario): ?array
    {
        return Driver::consultarFila('SELECT * FROM usuario WHERE id_usuario = ?', [$idUsuario]);
    }

    public static function listarTecnicosActivos(): array
    {
        return Driver::consultarFilas(
            "SELECT id_usuario, CONCAT(nombres, ' ', apellidos) AS nombre FROM usuario
              WHERE rol = 'Tecnico' AND estado = 'Activo' ORDER BY nombres");
    }
}

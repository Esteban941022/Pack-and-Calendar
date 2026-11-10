<?php
namespace App\Models;

use App\Core\Driver;

/** Usuario: persona autenticada (Administrador, Auxiliar o Tecnico). */
class Usuario
{
    public static function iniciarSesion(string $correo, string $clave): ?array
    {
        $u = Driver::ejecutarConsulta(
            'SELECT * FROM usuario WHERE correo = ? AND estado = \'Activo\'',
            [mb_strtolower(trim($correo))]
        )->fetch();
        if ($u && password_verify($clave, $u['contrasena_hash'])) {
            unset($u['contrasena_hash']);
            return $u;
        }
        return null;
    }

    public static function puedeEditar(?array $u): bool
    {
        return $u !== null && in_array($u['rol'], ['Administrador', 'Auxiliar'], true);
    }
}

<?php
namespace App\Logica;

use App\Persistencia\UsuarioDAO;

/** Usuario (capa lógica): autenticación y permisos por rol. */
class Usuario
{
    public static function iniciarSesion(string $correo, string $clave): ?array
    {
        $u = UsuarioDAO::obtenerPorCorreo(mb_strtolower(trim($correo)));
        if ($u && $u['estado'] === 'Activo' && password_verify($clave, $u['contrasena_hash'])) {
            unset($u['contrasena_hash']);
            return $u;
        }
        return null;
    }

    /** Administrador y Auxiliar registran y modifican; el Técnico solo consulta y atiende servicios. */
    public static function puedeEditar(?array $u): bool
    {
        return $u !== null && in_array($u['rol'], ['Administrador', 'Auxiliar'], true);
    }

    public static function esTecnico(?array $u): bool
    {
        return $u !== null && $u['rol'] === 'Tecnico';
    }

    public static function listarTecnicos(): array
    {
        return UsuarioDAO::listarTecnicosActivos();
    }
}

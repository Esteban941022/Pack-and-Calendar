<?php
namespace App\Controllers;

use App\Models\Usuario;

/** Página principal: inicio y cierre de sesión. */
class AuthController extends Controller
{
    public function login(): void
    {
        $error = null;
        $correo = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $correo = $_POST['correo'] ?? '';
            $u = Usuario::iniciarSesion($correo, $_POST['clave'] ?? '');
            if ($u) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = $u;
                $this->redirigir('clientes');
                return;
            }
            $error = 'Correo o contraseña incorrectos.';
        }
        $this->vista('auth/login', compact('error', 'correo'));
    }

    public function logout(): void
    {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?r=login');
    }
}

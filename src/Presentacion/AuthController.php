<?php
namespace App\Presentacion;

use App\Logica\Usuario;

/** Página principal: inicio y cierre de sesión. */
class AuthController extends Controller
{
    public function iniciarSesion(): void
    {
        $error = null;
        $correo = '';
        if ($this->esPost()) {
            $correo = $_POST['correo'] ?? '';
            $u = Usuario::iniciarSesion($correo, $_POST['clave'] ?? '');
            if ($u) {
                session_regenerate_id(true);
                $_SESSION['usuario'] = $u;
                $this->redirigir(Usuario::esTecnico($u) ? 'servicios/agenda' : 'clientes');
            }
            $error = 'Correo o contraseña incorrectos.';
        }
        $this->mostrarVista('auth/login', compact('error', 'correo'));
    }

    public function cerrarSesion(): void
    {
        $_SESSION = [];
        session_destroy();
        header('Location: index.php?r=login');
        exit;
    }
}

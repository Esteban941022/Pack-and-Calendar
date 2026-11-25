<?php
namespace App\Presentacion;

use App\Logica\Usuario;

/** Controlador base (capa de presentación): vistas, mensajes y control de permisos. */
abstract class Controller
{
    protected ?array $usuario;
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->usuario = $_SESSION['usuario'] ?? null;
    }

    protected function mostrarVista(string $nombre, array $datos = []): void
    {
        extract($datos);
        $usuario = $this->usuario;
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        ob_start();
        require __DIR__ . '/../../views/' . $nombre . '.php';
        $contenido = ob_get_clean();
        require __DIR__ . '/../../views/layout.php';
    }

    protected function mostrarMensaje(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: index.php?r=' . $ruta);
        exit;
    }

    protected function esPost(): bool
    {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }

    protected function exigirEdicion(string $volverA): void
    {
        if (!Usuario::puedeEditar($this->usuario)) {
            http_response_code(403);
            $this->mostrarMensaje('error', 'Su rol no tiene permiso para realizar esta operación.');
            $this->redirigir($volverA);
        }
    }

    protected function idUsuario(): int
    {
        return (int) $this->usuario['id_usuario'];
    }
}

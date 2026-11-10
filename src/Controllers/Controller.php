<?php
namespace App\Controllers;

/** Controlador base: renderiza vistas, mensajes flash y redirecciones. */
abstract class Controller
{
    protected ?array $usuario;
    protected array $config;

    public function __construct(array $config)
    {
        $this->config = $config;
        $this->usuario = $_SESSION['usuario'] ?? null;
    }

    protected function vista(string $nombre, array $datos = []): void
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

    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['flash'] = ['tipo' => $tipo, 'mensaje' => $mensaje];
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: index.php?r=' . $ruta);
    }
}

<?php
namespace App\Logica;

/** Error de regla de negocio o de validación. Lleva un mensaje por campo cuando aplica. */
class ReglaNegocioException extends \RuntimeException
{
    public array $errores;

    public function __construct(string|array $errores)
    {
        $this->errores = is_array($errores) ? $errores : ['general' => $errores];
        parent::__construct(implode(' ', $this->errores));
    }
}

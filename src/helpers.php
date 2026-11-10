<?php
/** Escapa texto para HTML. */
function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

/** Formatea AAAA-MM-DD como DD/MM/AAAA. */
function fecha(?string $f): string
{
    if (!$f) {
        return '—';
    }
    $t = strtotime($f);
    return strlen($f) > 10 ? date('d/m/Y H:i', $t) : date('d/m/Y', $t);
}

/** Clase CSS de la etiqueta de estado. */
function etiqueta(string $estado): string
{
    return match ($estado) {
        'Activo', 'Operativo', 'Finalizado' => 'ok',
        'En mantenimiento', 'Programado', 'En proceso', 'Pendiente' => 'warn',
        'Inactivo', 'Fuera de servicio', 'Cancelado' => 'bad',
        default => 'neutral',
    };
}

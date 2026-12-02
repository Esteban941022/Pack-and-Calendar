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
        'Activo', 'Operativo', 'Finalizado', 'Realizada' => 'ok',
        'En mantenimiento', 'Programado', 'En proceso', 'Pendiente', 'Reprogramada', 'En ejecución' => 'warn',
        'Inactivo', 'Fuera de servicio', 'Cancelado', 'Cancelada', 'Anulado' => 'bad',
        'Programada', 'En curso' => 'info',
        default => 'neutral',
    };
}

/** Hora HH:MM a partir de un TIME de MySQL. */
function hora(?string $t): string
{
    return $t ? substr($t, 0, 5) : '—';
}

/** Clase CSS por estado de visita o tipo de mantenimiento (código visual del calendario y de las etiquetas). */
function claseEstado(string $estado): string
{
    $s = strtr(mb_strtolower($estado), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', ' ' => '-']);
    return 'st-' . preg_replace('/[^a-z0-9-]/', '', $s);
}

/** Nombre del día y del mes en español. */
function nombreMes(int $m): string
{
    return ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'][$m - 1];
}

function nombreDia(int $n): string
{
    return ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'][$n - 1];
}

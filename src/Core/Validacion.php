<?php
namespace App\Core;

/**
 * Validacion: reglas de negocio de los datos que ingresan los usuarios.
 */
class Validacion
{
    public const TIPOS_DOCUMENTO = ['CC', 'NIT', 'CE'];
    public const OBLIGATORIOS = [
        'tipo_documento' => 'Tipo de documento',
        'num_documento'  => 'Número de documento',
        'razon_social'   => 'Razón social / nombre',
        'telefono'       => 'Teléfono',
        'correo'         => 'Correo electrónico',
        'direccion'      => 'Dirección',
        'ciudad'         => 'Ciudad',
    ];

    /** Devuelve un arreglo campo => mensaje con los errores encontrados. */
    public static function validarCliente(array $d, bool $esEdicion = false): array
    {
        $errores = [];
        foreach (self::OBLIGATORIOS as $campo => $etiqueta) {
            if ($esEdicion && in_array($campo, ['tipo_documento', 'num_documento'], true)) {
                continue; // el documento no se edita
            }
            if (trim((string)($d[$campo] ?? '')) === '') {
                $errores[$campo] = "El campo {$etiqueta} es obligatorio.";
            }
        }
        if (!$esEdicion) {
            if (!isset($errores['tipo_documento']) && !in_array($d['tipo_documento'], self::TIPOS_DOCUMENTO, true)) {
                $errores['tipo_documento'] = 'Tipo de documento no válido (CC, NIT o CE).';
            }
            if (!isset($errores['num_documento']) && !preg_match('/^[0-9]{5,15}(-[0-9])?$/', trim($d['num_documento']))) {
                $errores['num_documento'] = 'El número de documento solo admite dígitos (5 a 15) y dígito de verificación opcional.';
            }
        }
        if (!isset($errores['correo']) && !filter_var(trim($d['correo']), FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'El correo electrónico no tiene un formato válido.';
        }
        if (!isset($errores['telefono']) && !preg_match('/^[0-9]{7,10}$/', trim($d['telefono']))) {
            $errores['telefono'] = 'El teléfono debe tener entre 7 y 10 dígitos.';
        }
        foreach (['razon_social' => 100, 'direccion' => 120, 'ciudad' => 40, 'nombre_contacto' => 80] as $c => $max) {
            if (mb_strlen(trim((string)($d[$c] ?? ''))) > $max) {
                $errores[$c] = "Máximo {$max} caracteres.";
            }
        }
        return $errores;
    }

    public static function validarCriterio(string $criterio): ?string
    {
        $criterio = trim($criterio);
        if ($criterio === '') {
            return null; // criterio vacío = listar todos
        }
        if (mb_strlen($criterio) < 2) {
            return 'Digite al menos 2 caracteres para buscar.';
        }
        if (!preg_match('/^[\p{L}0-9 .,&\-]+$/u', $criterio)) {
            return 'El criterio contiene caracteres no permitidos.';
        }
        return null;
    }

    public static function validarRangoFechas(?string $desde, ?string $hasta): ?string
    {
        foreach ([$desde, $hasta] as $f) {
            if ($f !== null && $f !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $f)) {
                return 'Formato de fecha no válido.';
            }
        }
        if ($desde && $hasta && $desde > $hasta) {
            return 'La fecha inicial no puede ser mayor que la fecha final.';
        }
        return null;
    }
}

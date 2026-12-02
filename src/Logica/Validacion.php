<?php
namespace App\Logica;

/** Validacion (capa lógica): reglas de formato y obligatoriedad de los datos digitados. */
class Validacion
{
    public const TIPOS_DOCUMENTO = ['CC', 'NIT', 'CE'];
    public const FORMATO_FECHA = 'Y-m-d';
    public const FORMATOS_HORA = 'H:i';

    public static function validarObligatorios(array $datos, array $campos): array
    {
        $errores = [];
        foreach ($campos as $campo => $etiqueta) {
            if (trim((string)($datos[$campo] ?? '')) === '') {
                $errores[$campo] = "El campo {$etiqueta} es obligatorio.";
            }
        }
        return $errores;
    }

    public static function validarLongitudes(array $datos, array $maximos): array
    {
        $errores = [];
        foreach ($maximos as $campo => $max) {
            if (mb_strlen(trim((string)($datos[$campo] ?? ''))) > $max) {
                $errores[$campo] = "Máximo {$max} caracteres.";
            }
        }
        return $errores;
    }

    /** HU-0101 / HU-0103 */
    public static function validarDatosCliente(array $d, bool $esEdicion = false): array
    {
        $obligatorios = ['razon_social' => 'Razón social / nombre', 'telefono' => 'Teléfono', 'correo' => 'Correo electrónico',
                         'direccion' => 'Dirección', 'ciudad' => 'Ciudad'];
        if (!$esEdicion) {
            $obligatorios = ['tipo_documento' => 'Tipo de documento', 'num_documento' => 'Número de documento'] + $obligatorios;
        }
        $errores = self::validarObligatorios($d, $obligatorios);
        if (!$esEdicion && !isset($errores['tipo_documento']) && !in_array($d['tipo_documento'], self::TIPOS_DOCUMENTO, true)) {
            $errores['tipo_documento'] = 'Tipo de documento no válido (CC, NIT o CE).';
        }
        if (!$esEdicion && !isset($errores['num_documento']) && !preg_match('/^[0-9]{5,15}(-[0-9])?$/', trim($d['num_documento']))) {
            $errores['num_documento'] = 'El número de documento solo admite dígitos (5 a 15) y dígito de verificación opcional.';
        }
        if (!isset($errores['correo']) && !filter_var(trim($d['correo']), FILTER_VALIDATE_EMAIL)) {
            $errores['correo'] = 'El correo electrónico no tiene un formato válido.';
        }
        if (!isset($errores['telefono']) && !preg_match('/^[0-9]{7,10}$/', trim($d['telefono']))) {
            $errores['telefono'] = 'El teléfono debe tener entre 7 y 10 dígitos.';
        }
        return $errores + self::validarLongitudes($d, ['razon_social' => 100, 'direccion' => 120, 'ciudad' => 40, 'nombre_contacto' => 80]);
    }

    /** HU-0201 / HU-0203 */
    public static function validarDatosEquipo(array $d, bool $esEdicion = false): array
    {
        $obligatorios = ['tipo' => 'Tipo de equipo', 'marca' => 'Marca', 'modelo' => 'Modelo'];
        if (!$esEdicion) {
            $obligatorios['num_serie'] = 'Número de serie';
        }
        $errores = self::validarObligatorios($d, $obligatorios);
        if (!$esEdicion && !isset($errores['num_serie']) && !preg_match('/^[A-Za-z0-9\-]{4,40}$/', trim($d['num_serie']))) {
            $errores['num_serie'] = 'El número de serie admite letras, números y guiones (4 a 40 caracteres).';
        }
        if (($d['fecha_instalacion'] ?? '') !== '') {
            if (!self::esFecha($d['fecha_instalacion'])) {
                $errores['fecha_instalacion'] = 'Fecha de instalación no válida.';
            } elseif ($d['fecha_instalacion'] > date('Y-m-d')) {
                $errores['fecha_instalacion'] = 'La fecha de instalación no puede ser futura.';
            }
        }
        return $errores + self::validarLongitudes($d, ['tipo' => 50, 'marca' => 40, 'modelo' => 40, 'ubicacion' => 120]);
    }

    /** HU-0301 / HU-0303 */
    public static function validarDatosServicio(array $d): array
    {
        $errores = self::validarObligatorios($d, ['id_cliente' => 'Cliente', 'tipo' => 'Tipo de servicio',
                                                    'prioridad' => 'Prioridad', 'descripcion' => 'Descripción']);
        if (!isset($errores['tipo']) && !in_array($d['tipo'], Servicio::TIPOS, true)) {
            $errores['tipo'] = 'Tipo de servicio no válido.';
        }
        if (!isset($errores['prioridad']) && !in_array($d['prioridad'], Servicio::PRIORIDADES, true)) {
            $errores['prioridad'] = 'Prioridad no válida.';
        }
        if (!isset($errores['descripcion']) && mb_strlen(trim($d['descripcion'])) < 10) {
            $errores['descripcion'] = 'Describa la solicitud con al menos 10 caracteres.';
        }
        if (($d['tipo'] ?? '') !== 'Asesoría' && !isset($errores['tipo']) && ($d['id_equipo'] ?? '') === '') {
            $errores['id_equipo'] = 'Seleccione el equipo (solo la asesoría puede registrarse sin equipo).';
        }
        if (($d['fecha_programada'] ?? '') !== '') {
            if (!self::esFecha($d['fecha_programada'])) {
                $errores['fecha_programada'] = 'Fecha programada no válida.';
            } elseif ($d['fecha_programada'] < date('Y-m-d')) {
                $errores['fecha_programada'] = 'La fecha programada no puede ser anterior a hoy.';
            }
        }
        return $errores + self::validarLongitudes($d, ['descripcion' => 300]);
    }

    /**
     * HU-0401 / HU-0403 / HU-0404: datos de la visita. Modo «programar» valida todo; «modificar» solo los datos
     * operativos (la fecha y la franja no se tocan); «reprogramar» solo la nueva fecha y franja.
     */
    public static function validarDatosVisita(array $d, string $modo = 'programar'): array
    {
        $franja = ['fecha_visita' => 'Fecha', 'hora_inicio' => 'Hora de inicio', 'hora_fin' => 'Hora de fin'];
        $obligatorios = match ($modo) {
            'modificar' => ['direccion' => 'Dirección', 'id_tecnico' => 'Técnico responsable'],
            'reprogramar' => $franja,
            default => ['id_cliente' => 'Cliente'] + $franja + ['direccion' => 'Dirección', 'id_tecnico' => 'Técnico responsable'],
        };
        $errores = self::validarObligatorios($d, $obligatorios);
        if ($modo !== 'modificar') {
            if (!isset($errores['fecha_visita'])) {
                if (!self::esFecha($d['fecha_visita'])) {
                    $errores['fecha_visita'] = 'Fecha de la visita no válida.';
                } elseif ($d['fecha_visita'] < date(self::FORMATO_FECHA)) {
                    $errores['fecha_visita'] = 'La fecha de la visita no puede ser anterior a hoy.';
                }
            }
            foreach (['hora_inicio', 'hora_fin'] as $h) {
                if (!isset($errores[$h]) && !self::esHora($d[$h])) {
                    $errores[$h] = 'Hora no válida (formato HH:MM).';
                }
            }
            if (!isset($errores['hora_inicio']) && !isset($errores['hora_fin'])
                && ($error = self::validarRangoHorario($d['hora_inicio'], $d['hora_fin']))) {
                $errores['hora_fin'] = $error;
            }
        }
        return $errores + self::validarLongitudes($d, ['direccion' => 150, 'contacto_planta' => 80, 'notas' => 300]);
    }

    /** La hora de fin debe ser posterior a la de inicio (HU-0401, HU-0404). */
    public static function validarRangoHorario(string $horaInicio, string $horaFin): ?string
    {
        return substr($horaFin, 0, 5) <= substr($horaInicio, 0, 5) ? 'La hora de fin debe ser posterior a la hora de inicio.' : null;
    }

    /** Motivo obligatorio con longitud mínima (reprogramar, cancelar, anular). Devuelve null si es válido. */
    public static function validarMotivo(string $motivo, int $min = 10): ?string
    {
        return mb_strlen(trim($motivo)) < $min ? "El motivo debe tener al menos $min caracteres." : null;
    }

    /** Fecha de ejecución no posterior a hoy (HU-0501, HU-0503). */
    public static function validarFechaNoFutura(string $fecha): ?string
    {
        return $fecha > date(self::FORMATO_FECHA) ? 'La fecha de ejecución no puede ser futura.' : null;
    }

    /** HU-0501 / HU-0503: datos del mantenimiento. */
    public static function validarDatosMantenimiento(array $d): array
    {
        $errores = self::validarObligatorios($d, ['id_equipo' => 'Equipo', 'tipo' => 'Tipo de mantenimiento',
            'fecha_ejecucion' => 'Fecha de ejecución', 'id_tecnico' => 'Técnico responsable', 'estado' => 'Estado']);
        if (!isset($errores['tipo']) && !in_array($d['tipo'], Mantenimiento::TIPOS, true)) {
            $errores['tipo'] = 'Tipo no válido (Preventivo, Correctivo o Predictivo).';
        }
        if (!isset($errores['estado']) && !in_array($d['estado'], ['En ejecución', 'Finalizado'], true)) {
            $errores['estado'] = 'Estado no válido (En ejecución o Finalizado).';
        }
        if (!isset($errores['fecha_ejecucion'])) {
            if (!self::esFecha($d['fecha_ejecucion'])) {
                $errores['fecha_ejecucion'] = 'Fecha de ejecución no válida.';
            } elseif ($error = self::validarFechaNoFutura($d['fecha_ejecucion'])) {
                $errores['fecha_ejecucion'] = $error;
            }
        }
        if (mb_strlen(trim((string)($d['trabajo_realizado'] ?? ''))) < Mantenimiento::MIN_TRABAJO) {
            $errores['trabajo_realizado'] = 'La descripción del trabajo realizado debe tener al menos 10 caracteres.';
        }
        return $errores + self::validarLongitudes($d, ['trabajo_realizado' => 600]);
    }

    /** HU-0505: al menos fallas o recomendaciones con 10 caracteres; repuestos hasta 300. */
    public static function validarObservacion(array $d): array
    {
        $errores = [];
        if (mb_strlen(trim((string)($d['fallas_detectadas'] ?? ''))) < 10 && mb_strlen(trim((string)($d['recomendaciones'] ?? ''))) < 10) {
            $errores['general'] = 'Debe ingresar al menos una falla o recomendación de mínimo 10 caracteres.';
        }
        return $errores + self::validarLongitudes($d, ['fallas_detectadas' => 500, 'repuestos_usados' => Mantenimiento::MAX_REPUESTOS,
                                                      'recomendaciones' => 500]);
    }

    public static function validarCriterio(string $criterio): ?string
    {
        $criterio = trim($criterio);
        if ($criterio === '') {
            return null;
        }
        if (mb_strlen($criterio) < 2) {
            return 'Digite al menos 2 caracteres para buscar.';
        }
        if (!preg_match('/^[\p{L}0-9 .,&\-]+$/u', $criterio)) {
            return 'El criterio contiene caracteres no permitidos.';
        }
        return null;
    }

    public static function validarRangoFechas(?string $desde, ?string $hasta, string $mensaje = 'La fecha inicial no puede ser mayor que la fecha final.'): ?string
    {
        foreach ([$desde, $hasta] as $f) {
            if ($f !== null && $f !== '' && !self::esFecha($f)) {
                return 'Formato de fecha no válido.';
            }
        }
        if ($desde && $hasta && $desde > $hasta) {
            return $mensaje;
        }
        return null;
    }

    /** Hora válida en formato HH:MM (también acepta HH:MM:SS de MySQL). */
    public static function esHora(string $h): bool
    {
        return (bool)preg_match('/^([01]\d|2[0-3]):[0-5]\d(:[0-5]\d)?$/', $h);
    }

    public static function esFecha(string $f): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $f);
        return $d !== false && $d->format('Y-m-d') === $f;
    }
}

<?php
namespace App\Logica;

use App\Persistencia\AuditoriaDAO;
use App\Persistencia\ClienteDAO;
use App\Persistencia\Driver;
use App\Persistencia\EquipoDAO;
use App\Persistencia\ServicioDAO;
use App\Persistencia\UsuarioDAO;
use App\Persistencia\VisitaDAO;

/** Visita (capa lógica) – Módulo 04 Calendario y visitas. */
class Visita
{
    public const ESTADOS = ['Programada', 'Reprogramada', 'En curso', 'Realizada', 'Cancelada'];
    /** Estados en los que la visita se puede modificar, reprogramar o cancelar. */
    public const ESTADOS_EDITABLES = ['Programada', 'Reprogramada'];
    public const MAX_VISITAS_DIA = 4;   // máximo de visitas/servicios activos por técnico y día (igual que Servicio::MAX_SERVICIOS_DIA)
    public const CAMPOS_EDITABLES = ['direccion', 'contacto_planta', 'notas', 'id_tecnico', 'id_servicio', 'id_equipo'];
    /** Avance de la visita en campo (técnico asignado o Administrador/Auxiliar). */
    public const AVANCE = ['Programada' => 'En curso', 'Reprogramada' => 'En curso', 'En curso' => 'Realizada'];

    /** HU-0401 Programar visita: valida datos, franja, traslapes y tope diario; genera VIS-NNNNNNN en estado Programada. */
    public static function programarVisita(array $datos, int $idUsuario): int
    {
        $d = self::normalizar($datos);
        $errores = Validacion::validarDatosVisita($d);
        $errores += self::validarVinculos($d);
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        self::verificarDisponibilidadTecnico((int)$d['id_tecnico'], $d['fecha_visita'], $d['hora_inicio'], $d['hora_fin'], null, (int)$d['id_servicio']);
        Driver::iniciarTransaccion();
        try {
            $d['codigo'] = VisitaDAO::generarCodigoVisita();
            $id = VisitaDAO::insertarVisita($d, $idUsuario);
            if ($d['id_servicio']) {
                self::sincronizarServicioProgramado((int)$d['id_servicio'], $d, $idUsuario);
            }
            AuditoriaDAO::registrarAuditoriaVisita($id, $idUsuario, 'creacion', null,
                "{$d['codigo']} · {$d['fecha_visita']} {$d['hora_inicio']}-{$d['hora_fin']}");
            Driver::confirmarTransaccion();
            return $id;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /**
     * HU-0402 Consultar calendario: periodo según la vista (mes, semana o día) y filtros combinados con Y lógico.
     * El Técnico queda restringido a sus propias visitas.
     */
    public static function consultarCalendario(array $f, array $usuario): array
    {
        $vista = in_array($f['vista'] ?? '', ['mes', 'semana', 'dia'], true) ? $f['vista'] : 'mes';
        $error = Validacion::validarRangoFechas($f['desde'] ?? '', $f['hasta'] ?? '', 'La fecha final no puede ser anterior a la fecha inicial.');
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        $ancla = ($f['fecha'] ?? '') !== '' && Validacion::esFecha($f['fecha']) ? $f['fecha']
            : (($f['desde'] ?? '') !== '' ? $f['desde'] : date('Y-m-d'));
        // Si el rango de fechas filtrado queda fuera del periodo visible, el calendario se ubica en ese rango
        if (($f['desde'] ?? '') !== '' && $ancla < $f['desde']) {
            $ancla = $f['desde'];
        } elseif (($f['hasta'] ?? '') !== '' && $ancla > $f['hasta']) {
            $ancla = $f['hasta'];
        }
        [$inicio, $fin] = self::periodo($vista, $ancla);
        if (Usuario::esTecnico($usuario)) {
            $f['id_tecnico'] = (string)$usuario['id_usuario'];
        }
        $filtros = [
            'id_tecnico' => $f['id_tecnico'] ?? '', 'id_cliente' => $f['id_cliente'] ?? '',
            'estado' => in_array($f['estado'] ?? '', self::ESTADOS, true) ? $f['estado'] : '',
            'desde' => max($inicio, ($f['desde'] ?? '') ?: $inicio),
            'hasta' => min($fin, ($f['hasta'] ?? '') ?: $fin),
        ];
        $visitas = $filtros['desde'] <= $filtros['hasta'] ? VisitaDAO::buscarVisitasCalendario($filtros) : [];
        $cupo = VisitaDAO::listarDiasCupoCompleto($inicio, $fin, self::MAX_VISITAS_DIA, $filtros['id_tecnico'] !== '' ? (int)$filtros['id_tecnico'] : null);
        return compact('vista', 'ancla', 'inicio', 'fin', 'visitas', 'cupo');
    }

    /** Ficha de la visita con reprogramaciones y auditoría. El Técnico solo abre las suyas. */
    public static function consultarVisita(int $idVisita, array $usuario): array
    {
        $v = VisitaDAO::obtenerVisita($idVisita);
        if (!$v) {
            throw new ReglaNegocioException('La visita solicitada no existe.');
        }
        if (Usuario::esTecnico($usuario) && (int)$v['id_tecnico'] !== (int)$usuario['id_usuario']) {
            throw new ReglaNegocioException('No tiene permiso para consultar esta visita: solo puede ver las visitas asignadas a usted.');
        }
        $v['reprogramaciones'] = self::listarHistorialReprogramaciones($idVisita);
        $v['auditoria'] = AuditoriaDAO::listarAuditoriaVisita($idVisita);
        return $v;
    }

    /** HU-0404: historial de reprogramaciones de la visita (fecha y franja anterior y nueva, motivo, usuario). */
    public static function listarHistorialReprogramaciones(int $idVisita): array
    {
        return VisitaDAO::listarReprogramaciones($idVisita);
    }

    /** HU-0403 Modificar visita: datos operativos de visitas vigentes. Devuelve el número de campos modificados. */
    public static function modificarVisita(int $idVisita, array $datos, int $idUsuario): int
    {
        $actual = self::visitaVigente($idVisita, 'No es posible modificar una visita en su estado actual.');
        // Solo cambian los campos enviados; los demás conservan su valor actual
        $nuevo = ['id_cliente' => (string)$actual['id_cliente']];
        foreach (self::CAMPOS_EDITABLES as $campo) {
            $nuevo[$campo] = array_key_exists($campo, $datos) ? trim((string)$datos[$campo]) : (string)($actual[$campo] ?? '');
        }
        $errores = Validacion::validarDatosVisita($nuevo, 'modificar') + self::validarVinculos($nuevo);
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $cambios = self::detectarCambiosVisita($actual, $nuevo);
        if (!$cambios) {
            return 0;
        }
        if (isset($cambios['id_tecnico'])) {
            try {
                self::verificarDisponibilidadTecnico((int)$nuevo['id_tecnico'], $actual['fecha_visita'], substr($actual['hora_inicio'], 0, 5),
                    substr($actual['hora_fin'], 0, 5), $idVisita, (int)$nuevo['id_servicio']);
            } catch (ReglaNegocioException) {
                throw new ReglaNegocioException(['id_tecnico' => 'El técnico seleccionado no tiene disponibilidad en esa fecha y franja horaria.']);
            }
        }
        Driver::iniciarTransaccion();
        try {
            VisitaDAO::actualizarVisita($idVisita, array_map(fn($c) => $c[1], $cambios));
            foreach ($cambios as $campo => [$antes, $despues]) {
                AuditoriaDAO::registrarAuditoriaVisita($idVisita, $idUsuario, $campo, self::describir($campo, $antes), self::describir($campo, $despues));
            }
            Driver::confirmarTransaccion();
            return count($cambios);
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /**
     * HU-0404 Reprogramar visita: nueva fecha/franja (y técnico opcional) con motivo ≥ 10, sin traslapes ni tope.
     * Guarda la programación anterior en visita_reprogramacion y sincroniza el servicio vinculado.
     */
    public static function reprogramarVisita(int $idVisita, array $datos, int $idUsuario): void
    {
        $actual = self::visitaVigente($idVisita, 'Solo se pueden reprogramar visitas en estado Programada o Reprogramada.');
        $d = self::normalizar($datos);
        $nueva = ['fecha_visita' => $d['fecha_visita'], 'hora_inicio' => $d['hora_inicio'], 'hora_fin' => $d['hora_fin']];
        $idTecnico = $d['id_tecnico'] !== '' ? (int)$d['id_tecnico'] : (int)$actual['id_tecnico'];
        $motivo = trim((string)($datos['motivo'] ?? ''));
        $errores = Validacion::validarDatosVisita($nueva, 'reprogramar');
        if (Validacion::validarMotivo($motivo, 10)) {
            $errores['motivo'] = 'El motivo de reprogramación debe tener al menos 10 caracteres.';
        }
        if ($idTecnico !== (int)$actual['id_tecnico']) {
            $errores += self::validarTecnico($idTecnico);
        }
        if (!$errores && $nueva['fecha_visita'] === $actual['fecha_visita'] && $nueva['hora_inicio'] === substr($actual['hora_inicio'], 0, 5)
            && $nueva['hora_fin'] === substr($actual['hora_fin'], 0, 5) && $idTecnico === (int)$actual['id_tecnico']) {
            $errores['general'] = 'La nueva programación debe ser diferente a la actual.';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        self::verificarDisponibilidadTecnico($idTecnico, $nueva['fecha_visita'], $nueva['hora_inicio'], $nueva['hora_fin'], $idVisita, (int)$actual['id_servicio']);
        $antes = "{$actual['fecha_visita']} " . substr($actual['hora_inicio'], 0, 5) . '-' . substr($actual['hora_fin'], 0, 5);
        $despues = "{$nueva['fecha_visita']} {$nueva['hora_inicio']}-{$nueva['hora_fin']}";
        Driver::iniciarTransaccion();
        try {
            VisitaDAO::insertarReprogramacion($idVisita, ['anterior' => $actual, 'nueva' => $nueva, 'motivo' => $motivo], $idUsuario);
            VisitaDAO::reprogramarVisita($idVisita, $nueva + ['id_tecnico' => $idTecnico]);
            AuditoriaDAO::registrarAuditoriaVisita($idVisita, $idUsuario, 'reprogramacion', $antes, "$despues · $motivo");
            if ($idTecnico !== (int)$actual['id_tecnico']) {
                AuditoriaDAO::registrarAuditoriaVisita($idVisita, $idUsuario, 'id_tecnico', $actual['tecnico'], self::describir('id_tecnico', (string)$idTecnico));
            }
            if ($actual['id_servicio'] && !in_array($actual['estado_servicio'], ['Finalizado', 'Cancelado'], true)) {
                // Sincroniza la fecha del servicio en la misma transacción y la deja en su auditoría (DEF-10)
                $servicio = ServicioDAO::obtenerServicio((int)$actual['id_servicio']);
                ServicioDAO::actualizarFechaServicio((int)$actual['id_servicio'], $nueva['fecha_visita']);
                if ($servicio['id_tecnico'] !== null && (int)$servicio['id_tecnico'] !== $idTecnico) {
                    ServicioDAO::actualizarServicio((int)$actual['id_servicio'], ['id_tecnico' => $idTecnico]);
                }
                AuditoriaDAO::registrarAuditoriaServicio((int)$actual['id_servicio'], $idUsuario, 'fecha_programada',
                    (string)$servicio['fecha_programada'], $nueva['fecha_visita'] . " (reprogramación de {$actual['codigo']})");
            }
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0405 Cancelar visita: motivo ≥ 10, estado final Cancelada y franja liberada (sin borrado físico). */
    public static function cancelarVisita(int $idVisita, string $motivo, int $idUsuario): void
    {
        $actual = self::visitaVigente($idVisita, 'No es posible cancelar una visita en su estado actual.');
        $motivo = trim($motivo);
        if (Validacion::validarMotivo($motivo, 10)) {
            throw new ReglaNegocioException(['motivo' => 'El motivo de cancelación debe tener al menos 10 caracteres.']);
        }
        Driver::iniciarTransaccion();
        try {
            VisitaDAO::cancelarVisita($idVisita, mb_substr($motivo, 0, 200));
            AuditoriaDAO::registrarAuditoriaVisita($idVisita, $idUsuario, 'cancelacion', $actual['estado'], "Cancelada: $motivo");
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0402 / CU40: agenda del técnico (visitas activas desde hoy, o en el rango indicado), en orden cronológico. */
    public static function consultarAgendaTecnico(int $idTecnico, array $filtros): array
    {
        $error = Validacion::validarRangoFechas($filtros['desde'] ?? '', $filtros['hasta'] ?? '', 'La fecha final no puede ser anterior a la fecha inicial.');
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        return VisitaDAO::listarAgendaTecnico($idTecnico, $filtros);
    }

    /** Avance en campo: iniciar (En curso) y marcar como Realizada. Lo hace el técnico asignado o Administrador/Auxiliar. */
    public static function avanzarVisita(int $idVisita, array $usuario): string
    {
        $v = self::consultarVisita($idVisita, $usuario);
        $nuevo = self::AVANCE[$v['estado']] ?? null;
        if (!$nuevo) {
            throw new ReglaNegocioException("Una visita en estado «{$v['estado']}» no tiene más avances.");
        }
        if ($nuevo === 'En curso' && $v['fecha_visita'] > date('Y-m-d')) {
            throw new ReglaNegocioException('Solo se puede iniciar una visita desde su fecha programada.');
        }
        Driver::iniciarTransaccion();
        try {
            VisitaDAO::actualizarVisita($idVisita, ['estado' => $nuevo]);
            AuditoriaDAO::registrarAuditoriaVisita($idVisita, (int)$usuario['id_usuario'], 'estado', $v['estado'], $nuevo);
            Driver::confirmarTransaccion();
            return $nuevo;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** Servicios del cliente que se pueden vincular (no Finalizados ni Cancelados). */
    public static function listarServiciosCliente(int $idCliente): array
    {
        return $idCliente ? ServicioDAO::listarServiciosVigentesCliente($idCliente) : [];
    }

    /** Primer y último día del periodo mostrado. El mes se muestra en semanas completas de lunes a domingo. */
    public static function periodo(string $vista, string $ancla): array
    {
        $t = strtotime($ancla);
        if ($vista === 'dia') {
            return [$ancla, $ancla];
        }
        if ($vista === 'semana') {
            $lunes = strtotime('monday this week', $t);
            return [date('Y-m-d', $lunes), date('Y-m-d', strtotime('+6 days', $lunes))];
        }
        $primero = strtotime(date('Y-m-01', $t));
        $ultimo = strtotime(date('Y-m-t', $t));
        return [date('Y-m-d', strtotime('monday this week', $primero)), date('Y-m-d', strtotime('sunday this week', $ultimo))];
    }

    // ───────────────────────────── reglas internas ─────────────────────────────

    /** Traslape de franja y tope diario del técnico (se excluyen la visita y el servicio que se están editando). */
    private static function verificarDisponibilidadTecnico(int $idTecnico, string $fecha, string $inicio, string $fin, ?int $excluirVisita = null, int $excluirServicio = 0): void
    {
        $excluirVisita = (int)$excluirVisita;
        if (VisitaDAO::existeTraslapeHorario($idTecnico, $fecha, $inicio, $fin, $excluirVisita)) {
            throw new ReglaNegocioException(['id_tecnico' => 'El técnico ya tiene una visita programada en esa franja horaria.']);
        }
        if (VisitaDAO::contarVisitasActivasTecnicoDia($idTecnico, $fecha, $excluirVisita, $excluirServicio) >= self::MAX_VISITAS_DIA) {
            throw new ReglaNegocioException(['id_tecnico' => 'El técnico ya tiene ' . self::MAX_VISITAS_DIA . ' visitas programadas ese día.']);
        }
    }

    /** Compara los campos editables y devuelve [campo => [antes, después]] solo de los que cambiaron. */
    private static function detectarCambiosVisita(array $actual, array $nuevos): array
    {
        $cambios = [];
        foreach (self::CAMPOS_EDITABLES as $campo) {
            $antes = (string)($actual[$campo] ?? '');
            $despues = trim((string)($nuevos[$campo] ?? ''));
            if ($antes !== $despues) {
                $cambios[$campo] = [$antes, $despues];
            }
        }
        return $cambios;
    }

    /** Cliente activo, servicio no cerrado y del mismo cliente, equipo del cliente no dado de baja, técnico activo. */
    private static function validarVinculos(array &$d): array
    {
        $errores = [];
        $idCliente = (int)($d['id_cliente'] ?? 0);
        if ($idCliente) {
            $cliente = ClienteDAO::obtenerCliente($idCliente);
            if (!$cliente || $cliente['estado'] !== 'Activo') {
                $errores['id_cliente'] = 'El cliente no está activo o el servicio ya se encuentra cerrado.';
            }
        }
        if ($d['id_servicio'] !== '') {
            $s = ServicioDAO::obtenerServicio((int)$d['id_servicio']);
            if (!$s || (int)$s['id_cliente'] !== $idCliente || in_array($s['estado'], ['Finalizado', 'Cancelado'], true)) {
                $errores['id_servicio'] = 'El cliente no está activo o el servicio ya se encuentra cerrado.';
            } elseif ($d['id_equipo'] === '' && $s['id_equipo']) {
                $d['id_equipo'] = (string)$s['id_equipo'];   // el equipo del servicio se hereda en la visita
            }
        }
        if ($d['id_equipo'] !== '') {
            $e = EquipoDAO::obtenerEquipo((int)$d['id_equipo']);
            if (!$e || (int)$e['id_cliente'] !== $idCliente || $e['estado'] === 'Dado de baja') {
                $errores['id_equipo'] = 'El equipo no pertenece al cliente o está dado de baja.';
            }
        }
        if (($d['id_tecnico'] ?? '') !== '') {
            $errores += self::validarTecnico((int)$d['id_tecnico']);
        }
        return $errores;
    }

    private static function validarTecnico(int $idTecnico): array
    {
        $t = UsuarioDAO::obtenerPorId($idTecnico);
        return (!$t || $t['rol'] !== 'Tecnico' || $t['estado'] !== 'Activo') ? ['id_tecnico' => 'Seleccione un técnico activo.'] : [];
    }

    /** Devuelve la visita si está Programada o Reprogramada; si no, rechaza con el mensaje de la historia. */
    private static function visitaVigente(int $idVisita, string $mensaje): array
    {
        $v = VisitaDAO::obtenerVisita($idVisita);
        if (!$v) {
            throw new ReglaNegocioException('La visita solicitada no existe.');
        }
        if (!in_array($v['estado'], self::ESTADOS_EDITABLES, true)) {
            throw new ReglaNegocioException($mensaje);
        }
        return $v;
    }

    /** Un servicio Pendiente vinculado pasa a Programado con el técnico y la fecha de la visita (historial de estados). */
    private static function sincronizarServicioProgramado(int $idServicio, array $d, int $idUsuario): void
    {
        $s = ServicioDAO::obtenerServicio($idServicio);
        if ($s['estado'] !== 'Pendiente') {
            return;
        }
        ServicioDAO::insertarAsignacion($idServicio, (int)$d['id_tecnico'], "Asignado al programar la visita {$d['codigo']}", $idUsuario);
        ServicioDAO::actualizarServicio($idServicio, ['id_tecnico' => $d['id_tecnico'], 'fecha_programada' => $d['fecha_visita'], 'estado' => 'Programado']);
        ServicioDAO::insertarHistorialEstado($idServicio, 'Pendiente', 'Programado', "Programado con la visita {$d['codigo']}", $idUsuario);
    }

    private static function normalizar(array $d): array
    {
        $out = [];
        foreach (['id_cliente', 'id_servicio', 'id_equipo', 'id_tecnico', 'fecha_visita', 'hora_inicio', 'hora_fin',
                  'direccion', 'contacto_planta', 'notas'] as $campo) {
            $out[$campo] = trim((string)($d[$campo] ?? ''));
        }
        foreach (['hora_inicio', 'hora_fin'] as $h) {
            $out[$h] = substr($out[$h], 0, 5);
        }
        return $out;
    }

    /** Texto legible para la auditoría (nombres y códigos en lugar de identificadores). */
    private static function describir(string $campo, string $valor): ?string
    {
        if ($valor === '') {
            return null;
        }
        return match ($campo) {
            'id_tecnico' => ($u = UsuarioDAO::obtenerPorId((int)$valor)) ? "{$u['nombres']} {$u['apellidos']}" : $valor,
            'id_servicio' => ServicioDAO::obtenerServicio((int)$valor)['codigo'] ?? $valor,
            'id_equipo' => EquipoDAO::obtenerEquipo((int)$valor)['codigo'] ?? $valor,
            default => $valor,
        };
    }
}

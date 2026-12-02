<?php
namespace App\Logica;

use App\Persistencia\AuditoriaDAO;
use App\Persistencia\ClienteDAO;
use App\Persistencia\Driver;
use App\Persistencia\EquipoDAO;
use App\Persistencia\ServicioDAO;
use App\Persistencia\UsuarioDAO;
use App\Persistencia\VisitaDAO;

/** Servicio (capa lógica) – Módulo 03 Gestión de servicios. */
class Servicio
{
    public const TIPOS = ['Mantenimiento preventivo', 'Mantenimiento correctivo', 'Diagnóstico', 'Asesoría', 'Instalación'];
    public const PRIORIDADES = ['Alta', 'Media', 'Baja'];
    public const ESTADOS = ['Pendiente', 'Programado', 'En proceso', 'Finalizado', 'Cancelado'];
    public const MAX_SERVICIOS_DIA = 4;
    public const CAMPOS_EDITABLES = ['tipo', 'prioridad', 'descripcion', 'fecha_programada', 'id_equipo'];

    /** Transiciones permitidas por la acción Cambiar estado (la de Pendiente→Programado ocurre al asignar técnico). */
    public const TRANSICIONES = [
        'Pendiente'  => ['Cancelado'],
        'Programado' => ['En proceso', 'Cancelado'],
        'En proceso' => ['Finalizado'],
        'Finalizado' => [],
        'Cancelado'  => [],
    ];

    /** HU-0301 Registrar servicio: cliente activo, equipo del cliente (salvo asesoría), queda Pendiente. */
    public static function registrarServicio(array $datos, int $idUsuario): int
    {
        $errores = Validacion::validarDatosServicio($datos);
        $errores += self::validarClienteEquipo((int)($datos['id_cliente'] ?? 0), (int)($datos['id_equipo'] ?? 0));
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        Driver::iniciarTransaccion();
        try {
            $datos['codigo'] = ServicioDAO::generarCodigoServicio();
            $datos['descripcion'] = trim($datos['descripcion']);
            $id = ServicioDAO::insertarServicio($datos, $idUsuario);
            ServicioDAO::insertarHistorialEstado($id, null, 'Pendiente', 'Servicio registrado', $idUsuario);
            Driver::confirmarTransaccion();
            return $id;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0302 Consultar servicio. */
    public static function consultarServicios(array $filtros): array
    {
        $error = Validacion::validarCriterio($filtros['q'] ?? '') ?? Validacion::validarRangoFechas($filtros['desde'] ?? '', $filtros['hasta'] ?? '');
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        return ServicioDAO::buscarServicios($filtros);
    }

    public static function consultarServicio(int $idServicio): array
    {
        $s = ServicioDAO::obtenerServicio($idServicio);
        if (!$s) {
            throw new ReglaNegocioException('El servicio solicitado no existe.');
        }
        $s['historial_estados'] = ServicioDAO::listarHistorialEstados($idServicio);
        $s['asignaciones'] = ServicioDAO::listarAsignaciones($idServicio);
        $s['auditoria'] = AuditoriaDAO::listarAuditoriaServicio($idServicio);
        return $s;
    }

    /** HU-0303 Modificar información del servicio (solo Pendiente o Programado). Devuelve campos modificados. */
    public static function modificarServicio(int $idServicio, array $datos, int $idUsuario): int
    {
        $actual = ServicioDAO::obtenerServicio($idServicio);
        if (!$actual) {
            throw new ReglaNegocioException('El servicio solicitado no existe.');
        }
        if (!in_array($actual['estado'], ['Pendiente', 'Programado'], true)) {
            throw new ReglaNegocioException("Un servicio en estado «{$actual['estado']}» no se puede modificar.");
        }
        $datos = array_merge($actual, array_intersect_key($datos, array_flip(self::CAMPOS_EDITABLES)));
        $datos['id_cliente'] = $actual['id_cliente'];
        $errores = Validacion::validarDatosServicio($datos) + self::validarClienteEquipo((int)$actual['id_cliente'], (int)($datos['id_equipo'] ?? 0));
        if ($actual['estado'] === 'Programado' && ($datos['fecha_programada'] ?? '') === '') {
            $errores['fecha_programada'] = 'Un servicio programado debe conservar la fecha programada.';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        if ($actual['estado'] === 'Programado' && $datos['fecha_programada'] !== $actual['fecha_programada']) {
            self::verificarCargaTecnico((int)$actual['id_tecnico'], $datos['fecha_programada'], $idServicio);
        }
        $cambios = [];
        foreach (self::CAMPOS_EDITABLES as $campo) {
            $nuevo = trim((string)($datos[$campo] ?? ''));
            if ((string)($actual[$campo] ?? '') !== $nuevo) {
                $cambios[$campo] = [(string)($actual[$campo] ?? ''), $nuevo];
            }
        }
        if (!$cambios) {
            return 0;
        }
        Driver::iniciarTransaccion();
        try {
            ServicioDAO::actualizarServicio($idServicio, array_map(fn($c) => $c[1], $cambios));
            foreach ($cambios as $campo => [$anterior, $nuevo]) {
                AuditoriaDAO::registrarAuditoriaServicio($idServicio, $idUsuario, $campo, $anterior, $nuevo);
            }
            Driver::confirmarTransaccion();
            return count($cambios);
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /**
     * HU-0304 Asignar empleado responsable: técnico activo, fecha programada obligatoria y máximo
     * MAX_SERVICIOS_DIA por técnico y día. Un servicio Pendiente pasa a Programado; si ya tenía técnico,
     * se reasigna y la reasignación exige motivo.
     */
    public static function asignarTecnico(int $idServicio, int $idTecnico, string $fecha, string $motivo, int $idUsuario): void
    {
        $s = ServicioDAO::obtenerServicio($idServicio);
        if (!$s) {
            throw new ReglaNegocioException('El servicio solicitado no existe.');
        }
        $errores = [];
        if (!in_array($s['estado'], ['Pendiente', 'Programado'], true)) {
            $errores['general'] = "No se puede asignar técnico a un servicio en estado «{$s['estado']}».";
        }
        $tecnico = $idTecnico ? UsuarioDAO::obtenerPorId($idTecnico) : null;
        if (!$tecnico || $tecnico['rol'] !== 'Tecnico' || $tecnico['estado'] !== 'Activo') {
            $errores['id_tecnico'] = 'Seleccione un técnico activo.';
        }
        if ($fecha === '' || !Validacion::esFecha($fecha)) {
            $errores['fecha_programada'] = 'Digite la fecha programada de la visita.';
        } elseif ($fecha < date('Y-m-d')) {
            $errores['fecha_programada'] = 'La fecha programada no puede ser anterior a hoy.';
        }
        $esReasignacion = $s['id_tecnico'] !== null;
        if ($esReasignacion && (int)$s['id_tecnico'] === $idTecnico && $fecha === $s['fecha_programada']) {
            $errores['id_tecnico'] = 'El servicio ya está asignado a ese técnico en esa fecha.';
        }
        if ($esReasignacion && (int)$s['id_tecnico'] !== $idTecnico && mb_strlen(trim($motivo)) < 10) {
            $errores['motivo'] = 'Escriba el motivo de la reasignación (mínimo 10 caracteres).';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        self::verificarCargaTecnico($idTecnico, $fecha, $idServicio);
        Driver::iniciarTransaccion();
        try {
            ServicioDAO::cerrarAsignacionVigente($idServicio);
            ServicioDAO::insertarAsignacion($idServicio, $idTecnico, trim($motivo) ?: null, $idUsuario);
            ServicioDAO::actualizarServicio($idServicio, ['id_tecnico' => $idTecnico, 'fecha_programada' => $fecha, 'estado' => 'Programado']);
            if ($s['estado'] === 'Pendiente') {
                ServicioDAO::insertarHistorialEstado($idServicio, 'Pendiente', 'Programado', 'Técnico asignado', $idUsuario);
            }
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /**
     * HU-0305 Cambiar estado del servicio: Programado→En proceso (inicia visita; equipo pasa a En mantenimiento
     * si es un mantenimiento), En proceso→Finalizado (exige trabajo realizado; equipo vuelve a Operativo) y
     * Pendiente/Programado→Cancelado (exige motivo). El técnico solo cambia sus servicios.
     */
    public static function cambiarEstadoServicio(int $idServicio, string $nuevo, string $observacion, array $usuario): void
    {
        $s = ServicioDAO::obtenerServicio($idServicio);
        if (!$s) {
            throw new ReglaNegocioException('El servicio solicitado no existe.');
        }
        $actual = $s['estado'];
        if (!in_array($nuevo, self::TRANSICIONES[$actual] ?? [], true)) {
            throw new ReglaNegocioException("No se permite pasar de «{$actual}» a «{$nuevo}».");
        }
        if (Usuario::esTecnico($usuario)) {
            if ((int)$s['id_tecnico'] !== (int)$usuario['id_usuario']) {
                throw new ReglaNegocioException('Solo el técnico asignado puede cambiar el estado de este servicio.');
            }
            if ($nuevo === 'Cancelado') {
                throw new ReglaNegocioException('El técnico no puede cancelar servicios.');
            }
        }
        $observacion = trim($observacion);
        if ($nuevo === 'Finalizado' && mb_strlen($observacion) < 10) {
            throw new ReglaNegocioException(['observacion' => 'Describa el trabajo realizado (mínimo 10 caracteres).']);
        }
        if ($nuevo === 'Cancelado' && mb_strlen($observacion) < 10) {
            throw new ReglaNegocioException(['observacion' => 'Escriba el motivo de la cancelación (mínimo 10 caracteres).']);
        }
        $idUsuario = (int)$usuario['id_usuario'];
        $esMantenimiento = str_starts_with($s['tipo'], 'Mantenimiento');
        Driver::iniciarTransaccion();
        try {
            $campos = ['estado' => $nuevo];
            if ($nuevo === 'En proceso') {
                $campos['fecha_inicio'] = date('Y-m-d H:i:s');
                if ($esMantenimiento && $s['id_equipo']) {
                    Equipo::sincronizarEstadoEquipo((int)$s['id_equipo'], 'En mantenimiento', $idUsuario, "inicio de {$s['codigo']}");
                }
            } elseif ($nuevo === 'Finalizado') {
                $campos['fecha_fin'] = date('Y-m-d H:i:s');
                $campos['trabajo_realizado'] = $observacion;
                if ($esMantenimiento && $s['id_equipo']) {
                    Equipo::sincronizarEstadoEquipo((int)$s['id_equipo'], 'Operativo', $idUsuario, "fin de {$s['codigo']}");
                }
            } elseif ($nuevo === 'Cancelado') {
                $campos['motivo_cancelacion'] = $observacion;
                ServicioDAO::cerrarAsignacionVigente($idServicio);
            }
            ServicioDAO::actualizarServicio($idServicio, $campos);
            ServicioDAO::insertarHistorialEstado($idServicio, $actual, $nuevo, $observacion ?: null, $idUsuario);
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** Agenda del técnico: servicios Programados y En proceso asignados. */
    public static function consultarAgendaTecnico(int $idTecnico): array
    {
        return ServicioDAO::listarAgendaTecnico($idTecnico);
    }

    public static function listarEquiposCliente(int $idCliente): array
    {
        return array_values(array_filter(EquipoDAO::listarEquiposCliente($idCliente), fn($e) => $e['estado'] !== 'Dado de baja'));
    }

    private static function validarClienteEquipo(int $idCliente, int $idEquipo): array
    {
        $errores = [];
        if ($idCliente) {
            $cliente = ClienteDAO::obtenerCliente($idCliente);
            if (!$cliente || $cliente['estado'] !== 'Activo') {
                $errores['id_cliente'] = 'El cliente no existe o está inactivo.';
            }
        }
        if ($idEquipo) {
            $equipo = EquipoDAO::obtenerEquipo($idEquipo);
            if (!$equipo || (int)$equipo['id_cliente'] !== $idCliente) {
                $errores['id_equipo'] = 'El equipo no pertenece al cliente seleccionado.';
            } elseif ($equipo['estado'] === 'Dado de baja') {
                $errores['id_equipo'] = 'El equipo está dado de baja.';
            }
        }
        return $errores;
    }

    /** Máximo 4 actividades activas (servicios y visitas) por técnico y día, sin contar el propio servicio. */
    private static function verificarCargaTecnico(int $idTecnico, string $fecha, int $idServicio): void
    {
        if (VisitaDAO::contarVisitasActivasTecnicoDia($idTecnico, $fecha, 0, $idServicio) >= self::MAX_SERVICIOS_DIA) {
            throw new ReglaNegocioException(['id_tecnico' => 'El técnico ya tiene ' . self::MAX_SERVICIOS_DIA . ' servicios programados ese día.']);
        }
    }
}

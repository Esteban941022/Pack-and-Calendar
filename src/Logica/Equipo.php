<?php
namespace App\Logica;

use App\Persistencia\AuditoriaDAO;
use App\Persistencia\ClienteDAO;
use App\Persistencia\Driver;
use App\Persistencia\EquipoDAO;
use App\Persistencia\ServicioDAO;

/** Equipo (capa lógica) – Módulo 02 Gestión de equipos. */
class Equipo
{
    /** Estados en los que el equipo no recibe mantenimientos ni visitas (HU-0501). */
    public const ESTADOS_BLOQUEADOS = ['Dado de baja'];
    public const ESTADOS = ['Operativo', 'En mantenimiento', 'Fuera de servicio', 'Dado de baja'];
    public const CAMPOS_EDITABLES = ['tipo', 'marca', 'modelo', 'ubicacion', 'fecha_instalacion'];

    /** Transiciones de estado permitidas (diagrama de estados del Equipo). */
    public const TRANSICIONES = [
        'Operativo'         => ['En mantenimiento', 'Fuera de servicio', 'Dado de baja'],
        'En mantenimiento'  => ['Operativo', 'Fuera de servicio'],
        'Fuera de servicio' => ['En mantenimiento', 'Dado de baja'],
        'Dado de baja'      => [],
    ];

    /** HU-0201 Registrar equipo: genera el código, valida la serie única y guarda el equipo Operativo. */
    public static function registrarEquipo(array $datos, int $idUsuario): int
    {
        $errores = Validacion::validarDatosEquipo($datos);
        $serie = mb_strtoupper(trim($datos['num_serie'] ?? ''));
        if (!$errores && EquipoDAO::existeSerie($serie)) {
            $errores['num_serie'] = 'Ya existe un equipo registrado con ese número de serie.';
        }
        $idCliente = (int)($datos['id_cliente'] ?? 0);
        if ($idCliente) {
            $cliente = ClienteDAO::obtenerCliente($idCliente);
            if (!$cliente || $cliente['estado'] !== 'Activo') {
                $errores['id_cliente'] = 'El cliente seleccionado no existe o está inactivo.';
            }
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        Driver::iniciarTransaccion();
        try {
            $codigo = EquipoDAO::generarCodigoEquipo();
            $id = EquipoDAO::insertarEquipo([
                'codigo' => $codigo, 'tipo' => trim($datos['tipo']), 'marca' => trim($datos['marca']), 'modelo' => trim($datos['modelo']),
                'num_serie' => $serie, 'ubicacion' => trim($datos['ubicacion'] ?? ''), 'fecha_instalacion' => $datos['fecha_instalacion'] ?? '',
                'id_cliente' => $idCliente ?: null], $idUsuario);
            AuditoriaDAO::registrarAuditoriaEquipo($id, $idUsuario, 'Creacion', null, null, "$codigo / $serie");
            if ($idCliente) {
                EquipoDAO::insertarAsociacion($id, $idCliente, 'Asociación inicial al registrar el equipo', $idUsuario);
            }
            Driver::confirmarTransaccion();
            return $id;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0202 Consultar equipo: búsqueda por código, serie, marca, modelo, tipo o cliente, con filtro de estado. */
    public static function consultarEquipos(string $criterio, string $estado): array
    {
        $error = Validacion::validarCriterio($criterio);
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        if ($estado !== '' && !in_array($estado, self::ESTADOS, true)) {
            $estado = '';
        }
        return EquipoDAO::buscarEquipos(trim($criterio), $estado);
    }

    public static function consultarEquipo(int $idEquipo): array
    {
        $equipo = EquipoDAO::obtenerEquipo($idEquipo);
        if (!$equipo) {
            throw new ReglaNegocioException('El equipo solicitado no existe.');
        }
        return $equipo;
    }

    /** HU-0203 Modificar información del equipo (código y serie no se editan). Devuelve campos modificados. */
    public static function modificarEquipo(int $idEquipo, array $datos, int $idUsuario): int
    {
        $actual = self::consultarEquipo($idEquipo);
        if ($actual['estado'] === 'Dado de baja') {
            throw new ReglaNegocioException('Un equipo dado de baja no se puede modificar.');
        }
        $datos = array_merge($actual, array_intersect_key($datos, array_flip(self::CAMPOS_EDITABLES)));
        $errores = Validacion::validarDatosEquipo($datos, true);
        if ($errores) {
            throw new ReglaNegocioException($errores);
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
            EquipoDAO::actualizarEquipo($idEquipo, array_map(fn($c) => $c[1], $cambios));
            foreach ($cambios as $campo => [$anterior, $nuevo]) {
                AuditoriaDAO::registrarAuditoriaEquipo($idEquipo, $idUsuario, 'Modificacion', $campo, $anterior, $nuevo);
            }
            Driver::confirmarTransaccion();
            return count($cambios);
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /**
     * Sincroniza el estado del equipo cuando lo cambia otro módulo (servicio o mantenimiento). Debe llamarse dentro de la
     * transacción del llamador. Solo actualiza y audita si el estado cambia de verdad (DEF-13: sin registros Operativo → Operativo).
     */
    public static function sincronizarEstadoEquipo(int $idEquipo, string $nuevoEstado, int $idUsuario, string $origen): bool
    {
        $equipo = EquipoDAO::obtenerEquipo($idEquipo);
        if (!$equipo || $equipo['estado'] === $nuevoEstado || $equipo['estado'] === 'Dado de baja') {
            return false;
        }
        EquipoDAO::actualizarEstadoEquipo($idEquipo, $nuevoEstado);
        AuditoriaDAO::registrarAuditoriaEquipo($idEquipo, $idUsuario, 'Modificacion', 'estado', $equipo['estado'], "$nuevoEstado ($origen)");
        return true;
    }

    /** Equipos que pueden recibir mantenimiento (todos menos los dados de baja), con su cliente (HU-0501, HU-0504). */
    public static function listarEquiposActivos(): array
    {
        return EquipoDAO::listarEquiposActivos();
    }

    /** Datos del equipo por id; rechaza si no existe. */
    public static function obtenerEquipo(int $idEquipo): array
    {
        $e = EquipoDAO::obtenerEquipo($idEquipo);
        if (!$e) {
            throw new ReglaNegocioException('El equipo solicitado no existe.');
        }
        return $e;
    }

    /** Cambiar estado del equipo según las transiciones permitidas. La baja exige motivo. */
    public static function cambiarEstadoEquipo(int $idEquipo, string $nuevoEstado, string $motivo, int $idUsuario): void
    {
        $equipo = self::consultarEquipo($idEquipo);
        $actual = $equipo['estado'];
        if (!in_array($nuevoEstado, self::TRANSICIONES[$actual] ?? [], true)) {
            throw new ReglaNegocioException("No se permite pasar de «{$actual}» a «{$nuevoEstado}».");
        }
        if ($nuevoEstado === 'Dado de baja' && mb_strlen(trim($motivo)) < 10) {
            throw new ReglaNegocioException(['motivo' => 'Escriba el motivo de la baja (mínimo 10 caracteres).']);
        }
        Driver::iniciarTransaccion();
        try {
            $campos = ['estado' => $nuevoEstado];
            if ($nuevoEstado === 'Dado de baja') {
                $campos['motivo_baja'] = trim($motivo);
                $campos['id_cliente'] = null;   // la baja libera el equipo del cliente
                EquipoDAO::cerrarAsociacionVigente($idEquipo);
            }
            EquipoDAO::actualizarEquipo($idEquipo, $campos);
            AuditoriaDAO::registrarAuditoriaEquipo($idEquipo, $idUsuario, $nuevoEstado === 'Dado de baja' ? 'Baja' : 'Modificacion',
                'estado', $actual, $nuevoEstado . ($motivo ? " ({$motivo})" : ''));
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0204 Asociar equipo a un cliente (incluye reasignar a otro cliente con motivo). */
    public static function asociarEquipoCliente(int $idEquipo, int $idCliente, string $motivo, int $idUsuario): void
    {
        $equipo = self::consultarEquipo($idEquipo);
        $errores = [];
        if ($equipo['estado'] === 'Dado de baja') {
            $errores['general'] = 'No se puede asociar un equipo dado de baja.';
        }
        $cliente = $idCliente ? ClienteDAO::obtenerCliente($idCliente) : null;
        if (!$cliente) {
            $errores['id_cliente'] = 'Seleccione el cliente.';
        } elseif ($cliente['estado'] !== 'Activo') {
            $errores['id_cliente'] = 'No se puede asociar un equipo a un cliente inactivo.';
        } elseif ((int)$equipo['id_cliente'] === $idCliente) {
            $errores['id_cliente'] = 'El equipo ya está asociado a ese cliente.';
        }
        if ($equipo['id_cliente'] && mb_strlen(trim($motivo)) < 10) {
            $errores['motivo'] = 'El equipo ya tiene cliente: escriba el motivo de la reasignación (mínimo 10 caracteres).';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        Driver::iniciarTransaccion();
        try {
            EquipoDAO::cerrarAsociacionVigente($idEquipo);
            EquipoDAO::insertarAsociacion($idEquipo, $idCliente, trim($motivo) ?: 'Asociación inicial', $idUsuario);
            EquipoDAO::actualizarEquipo($idEquipo, ['id_cliente' => $idCliente]);
            AuditoriaDAO::registrarAuditoriaEquipo($idEquipo, $idUsuario, 'Asociacion', 'id_cliente',
                $equipo['razon_social'] ?? 'Sin cliente', $cliente['razon_social']);
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0205 Consultar historial del equipo: servicios (filtrables) y asociaciones. */
    public static function consultarHistorialEquipo(int $idEquipo, string $tipo, string $desde, string $hasta): array
    {
        $error = Validacion::validarRangoFechas($desde, $hasta);
        if ($tipo !== '' && !in_array($tipo, Servicio::TIPOS, true)) {
            $tipo = '';
        }
        $completo = ServicioDAO::listarHistorial('id_equipo', $idEquipo, null, null, null);
        $filtrado = $error ? $completo : ServicioDAO::listarHistorial('id_equipo', $idEquipo, $tipo ?: null, $desde ?: null, $hasta ?: null);
        $correctivos = count(array_filter($completo, fn($s) => $s['tipo'] === 'Mantenimiento correctivo'));
        return ['historial' => $filtrado, 'error' => $error, 'total' => count($completo), 'correctivos' => $correctivos,
                'ultimo' => $completo[0]['fecha_servicio'] ?? null, 'asociaciones' => EquipoDAO::listarAsociaciones($idEquipo)];
    }

    public static function listarAuditoria(int $idEquipo): array
    {
        return AuditoriaDAO::listarAuditoriaEquipo($idEquipo);
    }
}

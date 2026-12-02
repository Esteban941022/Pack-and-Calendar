<?php
namespace App\Logica;

use App\Persistencia\AuditoriaDAO;
use App\Persistencia\ClienteDAO;
use App\Persistencia\Driver;
use App\Persistencia\EquipoDAO;
use App\Persistencia\ServicioDAO;

/** Cliente (capa lógica) – Módulo 01. */
class Cliente
{
    public const CAMPOS_EDITABLES = ['razon_social', 'nombre_contacto', 'telefono', 'correo', 'direccion', 'ciudad', 'estado'];

    /** HU-0101 Registrar cliente: valida, verifica documento duplicado, guarda en estado Activo y audita. */
    public static function registrarCliente(array $datos, int $idUsuario): int
    {
        $errores = Validacion::validarDatosCliente($datos);
        if (!$errores && ClienteDAO::existeDocumento($datos['tipo_documento'], trim($datos['num_documento']))) {
            $errores['num_documento'] = 'Ya existe un cliente registrado con ese documento.';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $c = self::normalizarCliente($datos);
        Driver::iniciarTransaccion();
        try {
            $id = ClienteDAO::insertarCliente($c, $idUsuario);
            AuditoriaDAO::registrarAuditoriaCliente($id, $idUsuario, 'Creacion', null, null, $c['tipo_documento'] . ' ' . $c['num_documento']);
            Driver::confirmarTransaccion();
            return $id;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0102 Consultar cliente: búsqueda parcial paginada. */
    public static function consultarClientes(string $criterio, int $pagina, int $porPagina): array
    {
        $error = Validacion::validarCriterio($criterio);
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        $criterio = trim($criterio);
        $total = ClienteDAO::contarClientes($criterio);
        $filas = ClienteDAO::buscarClientes($criterio, $porPagina, max(0, ($pagina - 1) * $porPagina));
        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int)ceil($total / $porPagina))];
    }

    public static function consultarCliente(int $idCliente): array
    {
        $cliente = ClienteDAO::obtenerCliente($idCliente);
        if (!$cliente) {
            throw new ReglaNegocioException('El cliente solicitado no existe.');
        }
        return $cliente;
    }

    public static function detectarCambios(array $actual, array $nuevo): array
    {
        $cambios = [];
        foreach (self::CAMPOS_EDITABLES as $campo) {
            if (!array_key_exists($campo, $nuevo)) {
                continue;
            }
            $valor = trim((string)$nuevo[$campo]);
            if ($campo === 'correo') {
                $valor = mb_strtolower($valor);
            }
            if ((string)$actual[$campo] !== $valor) {
                $cambios[$campo] = [(string)$actual[$campo], $valor];
            }
        }
        return $cambios;
    }

    /** HU-0103 Modificar información del cliente. Devuelve el número de campos modificados (0 = sin cambios). */
    public static function modificarCliente(int $idCliente, array $datos, int $idUsuario): int
    {
        $actual = self::consultarCliente($idCliente);
        $datos = array_merge($actual, array_intersect_key($datos, array_flip(self::CAMPOS_EDITABLES)));
        $errores = Validacion::validarDatosCliente($datos, true);
        if (!in_array($datos['estado'], ['Activo', 'Inactivo'], true)) {
            $errores['estado'] = 'Estado no válido.';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $cambios = self::detectarCambios($actual, $datos);
        if (!$cambios) {
            return 0;
        }
        Driver::iniciarTransaccion();
        try {
            ClienteDAO::actualizarCliente($idCliente, array_map(fn($c) => $c[1], $cambios));
            foreach ($cambios as $campo => [$anterior, $nuevo]) {
                AuditoriaDAO::registrarAuditoriaCliente($idCliente, $idUsuario, 'Modificacion', $campo, $anterior, $nuevo);
            }
            Driver::confirmarTransaccion();
            return count($cambios);
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0104 Consultar equipos asociados. */
    public static function consultarEquiposAsociados(int $idCliente, string $estado): array
    {
        if ($estado !== '' && !in_array($estado, Equipo::ESTADOS, true)) {
            $estado = '';
        }
        return ['equipos' => EquipoDAO::listarEquiposCliente($idCliente, $estado), 'total' => EquipoDAO::contarEquiposCliente($idCliente)];
    }

    /** HU-0105 Consultar historial del cliente. */
    public static function consultarHistorialCliente(int $idCliente, string $tipo, string $desde, string $hasta): array
    {
        $error = Validacion::validarRangoFechas($desde, $hasta);
        if ($tipo !== '' && !in_array($tipo, Servicio::TIPOS, true)) {
            $tipo = '';
        }
        $completo = ServicioDAO::listarHistorial('id_cliente', $idCliente, null, null, null);
        $filtrado = $error ? $completo : ServicioDAO::listarHistorial('id_cliente', $idCliente, $tipo ?: null, $desde ?: null, $hasta ?: null);
        return ['historial' => $filtrado, 'error' => $error, 'total' => count($completo), 'ultimo' => $completo[0]['fecha_servicio'] ?? null];
    }

    /** Total de equipos asociados al cliente (pestaña Equipos de la ficha). */
    public static function contarEquiposCliente(int $idCliente): int
    {
        return EquipoDAO::contarEquiposCliente($idCliente);
    }

    /** Auditoría de creación y modificaciones del cliente. */
    public static function listarAuditoria(int $idCliente): array
    {
        return AuditoriaDAO::listarAuditoriaCliente($idCliente);
    }

    /** Datos del cliente para precargar la visita (dirección y contacto). */
    public static function obtenerCliente(int $idCliente): array
    {
        $c = ClienteDAO::obtenerCliente($idCliente);
        if (!$c) {
            throw new ReglaNegocioException('El cliente solicitado no existe.');
        }
        return $c;
    }

    public static function listarClientesActivos(): array
    {
        return ClienteDAO::listarClientesActivos();
    }

    private static function normalizarCliente(array $d): array
    {
        return [
            'tipo_documento' => $d['tipo_documento'], 'num_documento' => trim($d['num_documento']),
            'razon_social' => trim($d['razon_social']), 'nombre_contacto' => trim($d['nombre_contacto'] ?? ''),
            'telefono' => trim($d['telefono']), 'correo' => mb_strtolower(trim($d['correo'])),
            'direccion' => trim($d['direccion']), 'ciudad' => trim($d['ciudad']),
        ];
    }
}

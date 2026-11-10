<?php
namespace App\Controllers;

use App\Core\Validacion;
use App\Models\Cliente;
use App\Models\Equipo;
use App\Models\Servicio;
use App\Models\Auditoria;
use App\Models\Usuario;

/** Controlador del Módulo 01 – Gestión de clientes. */
class ClienteController extends Controller
{
    /** HU-0102: listado y búsqueda. */
    public function index(): void
    {
        $criterio = trim($_GET['q'] ?? '');
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $error = Validacion::validarCriterio($criterio);
        $resultado = $error ? ['filas' => [], 'total' => 0, 'paginas' => 1]
                            : Cliente::buscar($criterio, $pagina, $this->config['por_pagina']);
        $this->vista('clientes/index', compact('criterio', 'pagina', 'error', 'resultado'));
    }

    /** HU-0101: formulario y registro. */
    public function nuevo(): void
    {
        $this->exigirEdicion();
        $datos = ['tipo_documento' => 'NIT'];
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = $_POST;
            $errores = Validacion::validarCliente($datos);
            if (!$errores && Cliente::existeDocumento($datos['tipo_documento'], $datos['num_documento'])) {
                $errores['num_documento'] = 'Ya existe un cliente registrado con ese documento.';
            }
            if (!$errores) {
                $id = Cliente::registrar($datos, $this->usuario['id_usuario']);
                $this->flash('ok', 'Cliente registrado correctamente.');
                $this->redirigir("clientes/ver&id=$id");
                return;
            }
        }
        $this->vista('clientes/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => false]);
    }

    /** HU-0102: ficha del cliente. */
    public function ver(): void
    {
        $cliente = $this->clienteOFallo();
        $totalEquipos = Equipo::contarPorCliente($cliente['id_cliente']);
        $auditoria = Auditoria::consultarPorCliente($cliente['id_cliente']);
        $this->vista('clientes/ficha', compact('cliente', 'totalEquipos', 'auditoria'));
    }

    /** HU-0103: modificar información. */
    public function editar(): void
    {
        $this->exigirEdicion();
        $cliente = $this->clienteOFallo();
        $datos = $cliente;
        $errores = [];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $datos = array_merge($cliente, array_intersect_key($_POST, array_flip(Cliente::CAMPOS_EDITABLES)));
            $errores = Validacion::validarCliente($datos, true);
            if (!in_array($datos['estado'], ['Activo', 'Inactivo'], true)) {
                $errores['estado'] = 'Estado no válido.';
            }
            if (!$errores) {
                $cambios = Cliente::detectarCambios($cliente, $datos);
                if (!$cambios) {
                    $this->flash('info', 'No se detectaron cambios.');
                } else {
                    Cliente::modificar($cliente['id_cliente'], $cambios, $this->usuario['id_usuario']);
                    $this->flash('ok', 'Cliente actualizado correctamente (' . count($cambios) . ' campo(s) modificado(s)).');
                }
                $this->redirigir('clientes/ver&id=' . $cliente['id_cliente']);
                return;
            }
        }
        $this->vista('clientes/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => true]);
    }

    /** HU-0104: equipos asociados. */
    public function equipos(): void
    {
        $cliente = $this->clienteOFallo();
        $estado = $_GET['estado'] ?? '';
        $equipos = Equipo::consultarPorCliente($cliente['id_cliente'], $estado);
        $total = Equipo::contarPorCliente($cliente['id_cliente']);
        $this->vista('clientes/equipos', compact('cliente', 'equipos', 'estado', 'total'));
    }

    /** HU-0105: historial de servicios. */
    public function historial(): void
    {
        $cliente = $this->clienteOFallo();
        $tipo = $_GET['tipo'] ?? '';
        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';
        $error = Validacion::validarRangoFechas($desde, $hasta);
        if ($tipo !== '' && !in_array($tipo, Servicio::TIPOS, true)) {
            $tipo = '';
        }
        $historial = $error
            ? Servicio::consultarHistorial($cliente['id_cliente'])
            : Servicio::consultarHistorial($cliente['id_cliente'], $tipo ?: null, $desde ?: null, $hasta ?: null);
        $resumen = Servicio::resumen(Servicio::consultarHistorial($cliente['id_cliente']));
        $this->vista('clientes/historial', compact('cliente', 'historial', 'resumen', 'tipo', 'desde', 'hasta', 'error'));
    }

    private function clienteOFallo(): array
    {
        $cliente = Cliente::consultar((int)($_GET['id'] ?? 0));
        if (!$cliente) {
            $this->flash('error', 'El cliente solicitado no existe.');
            $this->redirigir('clientes');
            exit;
        }
        return $cliente;
    }

    private function exigirEdicion(): void
    {
        if (!Usuario::puedeEditar($this->usuario)) {
            http_response_code(403);
            $this->flash('error', 'Su rol no tiene permiso para registrar o modificar clientes.');
            $this->redirigir('clientes');
            exit;
        }
    }
}

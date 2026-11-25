<?php
namespace App\Presentacion;

use App\Logica\Cliente;
use App\Logica\ReglaNegocioException;
use App\Persistencia\AuditoriaDAO;
use App\Persistencia\EquipoDAO;

/** ClienteController (capa de presentación) – Módulo 01. */
class ClienteController extends Controller
{
    public function listarClientes(): void
    {
        $criterio = trim($_GET['q'] ?? '');
        $pagina = max(1, (int)($_GET['p'] ?? 1));
        $error = null;
        try {
            $resultado = Cliente::consultarClientes($criterio, $pagina, $this->config['por_pagina']);
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
            $resultado = ['filas' => [], 'total' => 0, 'paginas' => 1];
        }
        $this->mostrarVista('clientes/index', compact('criterio', 'pagina', 'error', 'resultado'));
    }

    public function registrarCliente(): void
    {
        $this->exigirEdicion('clientes');
        $datos = ['tipo_documento' => 'NIT'];
        $errores = [];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                $id = Cliente::registrarCliente($datos, $this->idUsuario());
                $this->mostrarMensaje('ok', 'Cliente registrado correctamente.');
                $this->redirigir("clientes/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarVista('clientes/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => false]);
    }

    public function verCliente(): void
    {
        $cliente = $this->clienteOFallo();
        $totalEquipos = EquipoDAO::contarEquiposCliente($cliente['id_cliente']);
        $auditoria = AuditoriaDAO::listarAuditoriaCliente($cliente['id_cliente']);
        $this->mostrarVista('clientes/ficha', compact('cliente', 'totalEquipos', 'auditoria'));
    }

    public function modificarCliente(): void
    {
        $this->exigirEdicion('clientes');
        $cliente = $this->clienteOFallo();
        $datos = $cliente;
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($cliente, $_POST);
            try {
                $n = Cliente::modificarCliente($cliente['id_cliente'], $_POST, $this->idUsuario());
                $this->mostrarMensaje($n ? 'ok' : 'info', $n ? "Cliente actualizado correctamente ({$n} campo(s) modificado(s))." : 'No se detectaron cambios.');
                $this->redirigir('clientes/ver&id=' . $cliente['id_cliente']);
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarVista('clientes/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => true]);
    }

    public function consultarEquiposAsociados(): void
    {
        $cliente = $this->clienteOFallo();
        $estado = $_GET['estado'] ?? '';
        $r = Cliente::consultarEquiposAsociados($cliente['id_cliente'], $estado);
        $this->mostrarVista('clientes/equipos', ['cliente' => $cliente, 'estado' => $estado, 'equipos' => $r['equipos'], 'total' => $r['total']]);
    }

    public function consultarHistorialCliente(): void
    {
        $cliente = $this->clienteOFallo();
        $tipo = $_GET['tipo'] ?? '';
        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';
        $r = Cliente::consultarHistorialCliente($cliente['id_cliente'], $tipo, $desde, $hasta);
        $this->mostrarVista('clientes/historial', ['cliente' => $cliente, 'tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta,
            'historial' => $r['historial'], 'error' => $r['error'], 'resumen' => ['total' => $r['total'], 'ultimo' => $r['ultimo']]]);
    }

    private function clienteOFallo(): array
    {
        try {
            return Cliente::consultarCliente((int)($_GET['id'] ?? 0));
        } catch (ReglaNegocioException $e) {
            $this->mostrarMensaje('error', $e->getMessage());
            $this->redirigir('clientes');
        }
    }
}

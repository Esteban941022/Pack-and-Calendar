<?php
namespace App\Presentacion;

use App\Logica\Cliente;
use App\Logica\ReglaNegocioException;
use App\Logica\Usuario;
use App\Logica\Visita;

/** VisitaController (capa de presentación) – Módulo 04 Calendario y visitas. */
class VisitaController extends Controller
{
    /** HU-0402 Consultar calendario (vistas Mes, Semana y Día con filtros). */
    public function verCalendario(): void
    {
        $filtros = array_intersect_key($_GET, array_flip(['vista', 'fecha', 'id_tecnico', 'id_cliente', 'estado', 'desde', 'hasta']));
        $error = null;
        try {
            $cal = Visita::consultarCalendario($filtros, $this->usuario);
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
            $cal = Visita::consultarCalendario(['vista' => $filtros['vista'] ?? 'mes', 'fecha' => $filtros['fecha'] ?? ''], $this->usuario);
            $cal['visitas'] = [];
        }
        $tecnicos = Usuario::listarTecnicos();
        $clientes = Cliente::listarClientesActivos();
        $this->mostrarVista('visitas/calendario', compact('filtros', 'error', 'cal', 'tecnicos', 'clientes'));
    }

    /** HU-0401 Programar visita. */
    public function programarVisita(): void
    {
        $this->exigirPermiso('Su rol no tiene permiso para programar visitas.', 'visitas');
        $datos = ['id_cliente' => $_GET['cliente'] ?? '', 'id_servicio' => $_GET['servicio'] ?? '', 'id_equipo' => $_GET['equipo'] ?? '',
                  'fecha_visita' => $_GET['fecha'] ?? '', 'id_tecnico' => $_GET['tecnico'] ?? '', 'hora_inicio' => '', 'hora_fin' => ''];
        $errores = [];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                $id = Visita::programarVisita($datos, $this->idUsuario());
                $this->mostrarMensaje('ok', 'Visita programada correctamente.');
                $this->redirigir("visitas/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $cliente = null;
        if ($datos['id_cliente']) {
            try {
                $cliente = Cliente::obtenerCliente((int)$datos['id_cliente']);
            } catch (ReglaNegocioException) {
                $datos['id_cliente'] = '';
            }
        }
        if ($cliente && !$this->esPost()) {
            $datos['direccion'] = $cliente['direccion'] . ', ' . $cliente['ciudad'];   // precarga la dirección del cliente
            $datos['contacto_planta'] = $cliente['nombre_contacto'] ?? '';
        }
        $this->mostrarFormulario($datos, $errores, false);
    }

    /** HU-0402 Ficha de la visita. */
    public function verVisita(): void
    {
        $visita = $this->visitaOFallo();
        $errores = $_SESSION['errores_visita'] ?? [];
        unset($_SESSION['errores_visita']);
        $this->mostrarVista('visitas/ficha', compact('visita', 'errores'));
    }

    /** HU-0403 Modificar visita. */
    public function modificarVisita(): void
    {
        $this->exigirPermiso('Su rol no tiene permiso para modificar visitas.', 'visitas');
        $visita = $this->visitaOFallo();
        $id = (int)$visita['id_visita'];
        if (!in_array($visita['estado'], Visita::ESTADOS_EDITABLES, true)) {
            $this->mostrarMensaje('error', 'No es posible modificar una visita en su estado actual.');
            $this->redirigir("visitas/ver&id=$id");
        }
        $datos = $visita;
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($visita, $_POST);
            try {
                $n = Visita::modificarVisita($id, $_POST, $this->idUsuario());
                $this->mostrarMensaje($n ? 'ok' : 'info', $n ? 'Visita actualizada correctamente.' : 'No se detectaron cambios.');
                $this->redirigir("visitas/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarFormulario($datos, $errores, true);
    }

    /** HU-0404 Reprogramar visita (formulario con la programación actual y la nueva). */
    public function reprogramarVisita(): void
    {
        $this->exigirPermiso('Su rol no tiene permiso para reprogramar visitas.', 'visitas');
        $visita = $this->visitaOFallo();
        $id = (int)$visita['id_visita'];
        if (!in_array($visita['estado'], Visita::ESTADOS_EDITABLES, true)) {
            $this->mostrarMensaje('error', 'Solo se pueden reprogramar visitas en estado Programada o Reprogramada.');
            $this->redirigir("visitas/ver&id=$id");
        }
        $datos = ['fecha_visita' => '', 'hora_inicio' => substr($visita['hora_inicio'], 0, 5), 'hora_fin' => substr($visita['hora_fin'], 0, 5),
                  'id_tecnico' => '', 'motivo' => ''];
        $errores = [];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                Visita::reprogramarVisita($id, $_POST, $this->idUsuario());
                $this->mostrarMensaje('ok', 'Visita reprogramada correctamente.');
                $this->redirigir("visitas/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $tecnicos = Usuario::listarTecnicos();
        $this->mostrarVista('visitas/reprogramar', compact('visita', 'datos', 'errores', 'tecnicos'));
    }

    /** HU-0405 Cancelar visita (POST desde el panel de la ficha). */
    public function cancelarVisita(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        if (Usuario::esTecnico($this->usuario)) {
            http_response_code(403);
            $this->mostrarMensaje('error', 'El técnico no puede cancelar visitas.');
            $this->redirigir("visitas/ver&id=$id");
        }
        $this->exigirPermiso('Su rol no tiene permiso para cancelar visitas.', "visitas/ver&id=$id");
        try {
            if (!$this->esPost()) {
                throw new ReglaNegocioException('Use el botón «Cancelar visita» de la ficha.');
            }
            Visita::cancelarVisita($id, $_POST['motivo'] ?? '', $this->idUsuario());
            $this->mostrarMensaje('ok', 'Visita cancelada correctamente.');
        } catch (ReglaNegocioException $e) {
            $_SESSION['errores_visita'] = $e->errores;
            $this->mostrarMensaje('error', $e->getMessage());
        }
        $this->redirigir("visitas/ver&id=$id");
    }

    /** Avance en campo: iniciar visita (En curso) y marcarla como Realizada. */
    public function avanzarVisita(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        try {
            $nuevo = Visita::avanzarVisita($id, $this->usuario);
            $this->mostrarMensaje('ok', "Visita actualizada a «{$nuevo}».");
        } catch (ReglaNegocioException $e) {
            $this->mostrarMensaje('error', $e->getMessage());
        }
        $this->redirigir("visitas/ver&id=$id");
    }

    /** HU-0404 Historial de reprogramaciones de la visita (desde el botón de la ficha). */
    public function verHistorialReprogramaciones(): void
    {
        $visita = $this->visitaOFallo();
        $reprogramaciones = Visita::listarHistorialReprogramaciones((int)$visita['id_visita']);
        $this->mostrarVista('visitas/historial', compact('visita', 'reprogramaciones'));
    }

    /** CU40 Agenda del técnico: sus visitas activas desde hoy (Administrador y Auxiliar eligen el técnico). */
    public function consultarAgendaTecnico(): void
    {
        $esTecnico = Usuario::esTecnico($this->usuario);
        $idTecnico = $esTecnico ? $this->idUsuario() : (int)($_GET['tecnico'] ?? 0);
        $filtros = array_intersect_key($_GET, array_flip(['desde', 'hasta']));
        $error = null;
        $agenda = [];
        try {
            $agenda = $idTecnico ? Visita::consultarAgendaTecnico($idTecnico, $filtros) : [];
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
        }
        $tecnicos = Usuario::listarTecnicos();
        $this->mostrarVista('visitas/agenda', compact('agenda', 'filtros', 'error', 'idTecnico', 'tecnicos', 'esTecnico'));
    }

    private function mostrarFormulario(array $datos, array $errores, bool $edicion): void
    {
        $idCliente = (int)($datos['id_cliente'] ?? 0);
        $clientes = $edicion ? [] : Cliente::listarClientesActivos();
        $servicios = Visita::listarServiciosCliente($idCliente);
        $equipos = $idCliente ? \App\Logica\Servicio::listarEquiposCliente($idCliente) : [];
        $tecnicos = Usuario::listarTecnicos();
        $this->mostrarVista('visitas/form', compact('datos', 'errores', 'edicion', 'clientes', 'servicios', 'equipos', 'tecnicos'));
    }

    private function exigirPermiso(string $mensaje, string $volverA): void
    {
        if (!Usuario::puedeEditar($this->usuario)) {
            http_response_code(403);
            $this->mostrarMensaje('error', $mensaje);
            $this->redirigir($volverA);
        }
    }

    private function visitaOFallo(): array
    {
        try {
            return Visita::consultarVisita((int)($_GET['id'] ?? 0), $this->usuario);
        } catch (ReglaNegocioException $e) {
            http_response_code(403);
            $this->mostrarMensaje('error', $e->getMessage());
            $this->redirigir('visitas');
        }
    }
}

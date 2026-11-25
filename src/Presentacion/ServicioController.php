<?php
namespace App\Presentacion;

use App\Logica\Cliente;
use App\Logica\ReglaNegocioException;
use App\Logica\Servicio;
use App\Logica\Usuario;

/** ServicioController (capa de presentación) – Módulo 03 Gestión de servicios. */
class ServicioController extends Controller
{
    /** HU-0302 */
    public function listarServicios(): void
    {
        $filtros = array_intersect_key($_GET, array_flip(['q', 'estado', 'tipo', 'prioridad', 'id_tecnico', 'desde', 'hasta']));
        $error = null;
        try {
            $servicios = Servicio::consultarServicios($filtros);
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
            $servicios = [];
        }
        $tecnicos = Usuario::listarTecnicos();
        $this->mostrarVista('servicios/index', compact('filtros', 'error', 'servicios', 'tecnicos'));
    }

    /** HU-0301 */
    public function registrarServicio(): void
    {
        $this->exigirEdicion('servicios');
        $datos = ['id_cliente' => $_GET['cliente'] ?? '', 'id_equipo' => $_GET['equipo'] ?? '', 'prioridad' => 'Media'];
        $errores = [];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                $id = Servicio::registrarServicio($datos, $this->idUsuario());
                $this->mostrarMensaje('ok', 'Servicio registrado correctamente en estado Pendiente.');
                $this->redirigir("servicios/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $clientes = Cliente::listarClientesActivos();
        $equipos = $datos['id_cliente'] ? Servicio::listarEquiposCliente((int)$datos['id_cliente']) : [];
        $this->mostrarVista('servicios/form', compact('datos', 'errores', 'clientes', 'equipos') + ['edicion' => false]);
    }

    /** HU-0302 ficha */
    public function verServicio(): void
    {
        $servicio = $this->servicioOFallo();
        $tecnicos = Usuario::listarTecnicos();
        $errores = $_SESSION['errores_servicio'] ?? [];
        unset($_SESSION['errores_servicio']);
        $this->mostrarVista('servicios/ficha', compact('servicio', 'tecnicos', 'errores'));
    }

    /** HU-0303 */
    public function modificarServicio(): void
    {
        $this->exigirEdicion('servicios');
        $servicio = $this->servicioOFallo();
        $datos = $servicio;
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($servicio, $_POST);
            try {
                $n = Servicio::modificarServicio($servicio['id_servicio'], $_POST, $this->idUsuario());
                $this->mostrarMensaje($n ? 'ok' : 'info', $n ? "Servicio actualizado correctamente ({$n} campo(s) modificado(s))." : 'No se detectaron cambios.');
                $this->redirigir('servicios/ver&id=' . $servicio['id_servicio']);
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $equipos = Servicio::listarEquiposCliente((int)$servicio['id_cliente']);
        $this->mostrarVista('servicios/form', compact('datos', 'errores', 'equipos') + ['edicion' => true, 'clientes' => []]);
    }

    /** HU-0304 */
    public function asignarTecnico(): void
    {
        $this->exigirEdicion('servicios');
        $servicio = $this->servicioOFallo();
        try {
            Servicio::asignarTecnico($servicio['id_servicio'], (int)($_POST['id_tecnico'] ?? 0), $_POST['fecha_programada'] ?? '',
                $_POST['motivo'] ?? '', $this->idUsuario());
            $this->mostrarMensaje('ok', $servicio['id_tecnico'] ? 'Técnico reasignado correctamente.' : 'Técnico asignado: el servicio queda Programado.');
        } catch (ReglaNegocioException $e) {
            $_SESSION['errores_servicio'] = $e->errores;
            $this->mostrarMensaje('error', 'No se pudo asignar el técnico. Revise los datos.');
        }
        $this->redirigir('servicios/ver&id=' . $servicio['id_servicio']);
    }

    /** HU-0305 */
    public function cambiarEstadoServicio(): void
    {
        $servicio = $this->servicioOFallo();
        try {
            Servicio::cambiarEstadoServicio($servicio['id_servicio'], $_POST['nuevo_estado'] ?? '', $_POST['observacion'] ?? '', $this->usuario);
            $this->mostrarMensaje('ok', 'Estado del servicio actualizado a «' . $_POST['nuevo_estado'] . '».');
        } catch (ReglaNegocioException $e) {
            $_SESSION['errores_servicio'] = $e->errores;
            $this->mostrarMensaje('error', 'No se pudo cambiar el estado. ' . $e->getMessage());
        }
        $this->redirigir('servicios/ver&id=' . $servicio['id_servicio']);
    }

    /** Agenda del técnico (servicios asignados). */
    public function consultarAgenda(): void
    {
        $idTecnico = Usuario::esTecnico($this->usuario) ? $this->idUsuario() : (int)($_GET['tecnico'] ?? 0);
        $tecnicos = Usuario::listarTecnicos();
        if (!$idTecnico && $tecnicos) {
            $idTecnico = (int)$tecnicos[0]['id_usuario'];
        }
        $agenda = $idTecnico ? Servicio::consultarAgendaTecnico($idTecnico) : [];
        $this->mostrarVista('servicios/agenda', compact('agenda', 'tecnicos', 'idTecnico'));
    }

    /** Equipos de un cliente (para el formulario de registro). */
    public function listarEquiposCliente(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(Servicio::listarEquiposCliente((int)($_GET['cliente'] ?? 0)));
        exit;
    }

    private function servicioOFallo(): array
    {
        try {
            return Servicio::consultarServicio((int)($_GET['id'] ?? 0));
        } catch (ReglaNegocioException $e) {
            $this->mostrarMensaje('error', $e->getMessage());
            $this->redirigir('servicios');
        }
    }
}

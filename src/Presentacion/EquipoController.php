<?php
namespace App\Presentacion;

use App\Logica\Cliente;
use App\Logica\Equipo;
use App\Logica\ReglaNegocioException;

/** EquipoController (capa de presentación) – Módulo 02 Gestión de equipos. */
class EquipoController extends Controller
{
    /** HU-0202 */
    public function listarEquipos(): void
    {
        $criterio = trim($_GET['q'] ?? '');
        $estado = $_GET['estado'] ?? '';
        $error = null;
        try {
            $equipos = Equipo::consultarEquipos($criterio, $estado);
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
            $equipos = [];
        }
        $this->mostrarVista('equipos/index', compact('criterio', 'estado', 'error', 'equipos'));
    }

    /** HU-0201 */
    public function registrarEquipo(): void
    {
        $this->exigirEdicion('equipos');
        $datos = ['id_cliente' => $_GET['cliente'] ?? ''];
        $errores = [];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                $id = Equipo::registrarEquipo($datos, $this->idUsuario());
                $this->mostrarMensaje('ok', 'Equipo registrado correctamente.');
                $this->redirigir("equipos/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $clientes = Cliente::listarClientesActivos();
        $this->mostrarVista('equipos/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => false, 'clientes' => $clientes]);
    }

    /** HU-0202 ficha */
    public function verEquipo(): void
    {
        $equipo = $this->equipoOFallo();
        $auditoria = Equipo::listarAuditoria($equipo['id_equipo']);
        $this->mostrarVista('equipos/ficha', compact('equipo', 'auditoria'));
    }

    /** HU-0203 (incluye cambio de estado y baja) */
    public function modificarEquipo(): void
    {
        $this->exigirEdicion('equipos');
        $equipo = $this->equipoOFallo();
        $datos = $equipo;
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($equipo, $_POST);
            try {
                if (($_POST['accion'] ?? '') === 'estado') {
                    Equipo::cambiarEstadoEquipo($equipo['id_equipo'], $_POST['nuevo_estado'] ?? '', $_POST['motivo'] ?? '', $this->idUsuario());
                    $this->mostrarMensaje('ok', 'Estado del equipo actualizado a «' . $_POST['nuevo_estado'] . '».');
                } else {
                    $n = Equipo::modificarEquipo($equipo['id_equipo'], $_POST, $this->idUsuario());
                    $this->mostrarMensaje($n ? 'ok' : 'info', $n ? "Equipo actualizado correctamente ({$n} campo(s) modificado(s))." : 'No se detectaron cambios.');
                }
                $this->redirigir('equipos/ver&id=' . $equipo['id_equipo']);
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarVista('equipos/form', ['datos' => $datos, 'errores' => $errores, 'edicion' => true, 'clientes' => []]);
    }

    /** HU-0204 */
    public function asociarEquipo(): void
    {
        $this->exigirEdicion('equipos');
        $equipo = $this->equipoOFallo();
        $errores = [];
        $datos = ['id_cliente' => '', 'motivo' => ''];
        if ($this->esPost()) {
            $datos = $_POST;
            try {
                Equipo::asociarEquipoCliente($equipo['id_equipo'], (int)($_POST['id_cliente'] ?? 0), $_POST['motivo'] ?? '', $this->idUsuario());
                $this->mostrarMensaje('ok', 'Equipo asociado correctamente al cliente.');
                $this->redirigir('equipos/ver&id=' . $equipo['id_equipo']);
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $clientes = Cliente::listarClientesActivos();
        $this->mostrarVista('equipos/asociar', compact('equipo', 'errores', 'datos', 'clientes'));
    }

    /** HU-0205 */
    public function consultarHistorialEquipo(): void
    {
        $equipo = $this->equipoOFallo();
        $tipo = $_GET['tipo'] ?? '';
        $desde = $_GET['desde'] ?? '';
        $hasta = $_GET['hasta'] ?? '';
        $r = Equipo::consultarHistorialEquipo($equipo['id_equipo'], $tipo, $desde, $hasta);
        $this->mostrarVista('equipos/historial', $r + compact('equipo', 'tipo', 'desde', 'hasta'));
    }

    private function equipoOFallo(): array
    {
        try {
            return Equipo::consultarEquipo((int)($_GET['id'] ?? 0));
        } catch (ReglaNegocioException $e) {
            $this->mostrarMensaje('error', $e->getMessage());
            $this->redirigir('equipos');
        }
    }
}

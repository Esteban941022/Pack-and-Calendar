<?php
namespace App\Presentacion;

use App\Logica\Cliente;
use App\Logica\Equipo;
use App\Logica\Mantenimiento;
use App\Logica\ReglaNegocioException;
use App\Logica\Usuario;

/** MantenimientoController (capa de presentación) – Módulo 05 Mantenimientos e historial. */
class MantenimientoController extends Controller
{
    /** HU-0502 Listado con filtros combinables. */
    public function listar(): void
    {
        $filtros = array_intersect_key($_GET, array_flip(['q', 'id_cliente', 'id_tecnico', 'tipo', 'estado', 'desde', 'hasta']));
        $error = null;
        try {
            $res = Mantenimiento::consultarMantenimientos($filtros + ['p' => (int)($_GET['p'] ?? 1)], $this->usuario);
        } catch (ReglaNegocioException $e) {
            $error = $e->getMessage();
            $res = ['filas' => [], 'total' => 0, 'pagina' => 1, 'paginas' => 1];
        }
        $tecnicos = Usuario::listarTecnicos();
        $clientes = Cliente::listarClientesActivos();
        $this->mostrarVista('mantenimientos/lista', compact('filtros', 'error', 'res', 'tecnicos', 'clientes'));
    }

    /** HU-0501 Registrar mantenimiento (precarga desde una visita Realizada o desde la ficha del equipo). */
    public function registrar(): void
    {
        $datos = ['id_equipo' => $_GET['equipo'] ?? '', 'id_servicio' => $_GET['servicio'] ?? '', 'id_visita' => '',
                  'id_tecnico' => Usuario::esTecnico($this->usuario) ? (string)$this->idUsuario() : '',
                  'fecha_ejecucion' => date('Y-m-d'), 'estado' => 'En ejecución', 'tipo' => '', 'trabajo_realizado' => ''];
        $precarga = null;
        if (!empty($_GET['visita'])) {
            try {
                $precarga = Mantenimiento::precargarDesdeVisita((int)$_GET['visita'], $this->usuario);
                $datos = array_merge($datos, array_intersect_key($precarga, $datos));
            } catch (ReglaNegocioException $e) {
                $this->mostrarMensaje('error', $e->getMessage());
                $this->redirigir('mantenimientos');
            }
        }
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($datos, $_POST);
            try {
                $id = Mantenimiento::registrar($_POST, $this->usuario);
                $this->mostrarMensaje('ok', 'Mantenimiento registrado correctamente.');
                $this->redirigir("mantenimientos/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarFormulario($datos, $errores, false, $precarga);
    }

    /** HU-0502 Ficha técnica del mantenimiento. */
    public function verDetalle(): void
    {
        $mnt = $this->mantenimientoOFallo();
        $errores = $_SESSION['errores_mnt'] ?? [];
        $obs = $_SESSION['obs_mnt'] ?? [];
        unset($_SESSION['errores_mnt'], $_SESSION['obs_mnt']);
        $this->mostrarVista('mantenimientos/ficha', compact('mnt', 'errores', 'obs'));
    }

    /** HU-0503 Modificar información del mantenimiento. */
    public function modificar(): void
    {
        $mnt = $this->mantenimientoOFallo();
        $id = (int)$mnt['id_mantenimiento'];
        if ($mnt['estado'] === 'Anulado' || !Mantenimiento::puedeModificar($mnt, $this->usuario)) {
            http_response_code(403);
            $this->mostrarMensaje('error', $mnt['estado'] === 'Anulado' ? 'No es posible modificar un mantenimiento anulado.'
                : 'Su rol no tiene permiso para modificar este mantenimiento.');
            $this->redirigir("mantenimientos/ver&id=$id");
        }
        $datos = $mnt;
        $errores = [];
        if ($this->esPost()) {
            $datos = array_merge($mnt, $_POST);
            try {
                $n = Mantenimiento::modificar($id, $_POST, $this->usuario);
                $this->mostrarMensaje($n ? 'ok' : 'info', $n ? 'Mantenimiento actualizado correctamente.' : 'No se detectaron cambios.');
                $this->redirigir("mantenimientos/ver&id=$id");
            } catch (ReglaNegocioException $e) {
                $errores = $e->errores;
            }
        }
        $this->mostrarFormulario($datos, $errores, true, null);
    }

    /** HU-0503 Anular con motivo (panel de la ficha). */
    public function anular(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        try {
            if (!$this->esPost()) {
                throw new ReglaNegocioException('Use el panel «Anular mantenimiento» de la ficha.');
            }
            Mantenimiento::anular($id, $_POST['motivo'] ?? '', $this->usuario);
            $this->mostrarMensaje('ok', 'Mantenimiento anulado correctamente.');
        } catch (ReglaNegocioException $e) {
            $_SESSION['errores_mnt'] = $e->errores;
            $this->mostrarMensaje('error', $e->getMessage());
        }
        $this->redirigir("mantenimientos/ver&id=$id");
    }

    /** HU-0504 Historial de mantenimientos por equipo con indicadores. */
    public function verHistorialEquipo(): void
    {
        $idEquipo = (int)($_GET['equipo'] ?? 0);
        $filtros = array_intersect_key($_GET, array_flip(['tipo', 'desde', 'hasta', 'anulados']));
        $equipos = Equipo::listarEquiposActivos();
        $hist = null;
        if ($idEquipo) {
            try {
                $hist = Mantenimiento::consultarHistorialEquipo($idEquipo, $filtros);
            } catch (ReglaNegocioException $e) {
                $this->mostrarMensaje('error', $e->getMessage());
                $this->redirigir('mantenimientos/historial');
            }
        }
        $this->mostrarVista('mantenimientos/historial', compact('idEquipo', 'filtros', 'equipos', 'hist'));
    }

    /** HU-0505 Registrar observación (POST desde la ficha). */
    public function registrarObservacion(): void
    {
        $id = (int)($_GET['id'] ?? 0);
        try {
            if (!$this->esPost()) {
                throw new ReglaNegocioException('Use el formulario «Agregar observación» de la ficha.');
            }
            Mantenimiento::registrarObservacion($id, $_POST, $this->usuario);
            $this->mostrarMensaje('ok', 'Observación registrada correctamente.');
        } catch (ReglaNegocioException $e) {
            $_SESSION['errores_mnt'] = $e->errores;
            $_SESSION['obs_mnt'] = $_POST;
            $this->mostrarMensaje('error', $e->getMessage());
        }
        $this->redirigir("mantenimientos/ver&id=$id");
    }

    private function mostrarFormulario(array $datos, array $errores, bool $edicion, ?array $precarga): void
    {
        $idEquipo = (int)($datos['id_equipo'] ?? 0);
        $equipos = $edicion ? [] : Equipo::listarEquiposActivos();
        $servicios = Mantenimiento::listarServiciosEquipo($idEquipo);
        $visitas = Mantenimiento::listarVisitasEquipo($idEquipo);
        $tecnicos = Usuario::listarTecnicos();
        $this->mostrarVista('mantenimientos/form', compact('datos', 'errores', 'edicion', 'equipos', 'servicios', 'visitas', 'tecnicos', 'precarga'));
    }

    private function mantenimientoOFallo(): array
    {
        try {
            return Mantenimiento::consultarDetalle((int)($_GET['id'] ?? 0));
        } catch (ReglaNegocioException $e) {
            $this->mostrarMensaje('error', $e->getMessage());
            $this->redirigir('mantenimientos');
        }
    }
}

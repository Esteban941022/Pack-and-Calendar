<?php
namespace App\Logica;

use App\Persistencia\AuditoriaDAO;
use App\Persistencia\Driver;
use App\Persistencia\EquipoDAO;
use App\Persistencia\MantenimientoDAO;
use App\Persistencia\ServicioDAO;
use App\Persistencia\UsuarioDAO;
use App\Persistencia\VisitaDAO;

/** Mantenimiento (capa lógica) – Módulo 05 Mantenimientos e historial. */
class Mantenimiento
{
    public const TIPOS = ['Preventivo', 'Correctivo', 'Predictivo'];
    public const ESTADOS = ['En ejecución', 'Finalizado', 'Anulado'];
    public const CAMPOS_EDITABLES = ['tipo', 'fecha_ejecucion', 'trabajo_realizado', 'estado'];
    public const MIN_TRABAJO = 10;
    public const MIN_MOTIVO = 10;
    public const MAX_REPUESTOS = 300;
    public const POR_PAGINA = 10;

    /**
     * HU-0501 Registrar mantenimiento: equipo no dado de baja, fecha no futura, trabajo ≥ 10 caracteres, código
     * MNT-NNNNNNN, sincronización del estado del equipo (con auditoria_equipo) y auditoría de creación.
     */
    public static function registrar(array $datos, array $usuario): int
    {
        $d = self::normalizar($datos);
        $esTecnico = Usuario::esTecnico($usuario);
        if ($esTecnico) {
            $d['id_tecnico'] = (string)$usuario['id_usuario'];   // el técnico registra a su nombre
        }
        $errores = Validacion::validarDatosMantenimiento($d);
        $equipo = $d['id_equipo'] !== '' ? EquipoDAO::obtenerEquipo((int)$d['id_equipo']) : null;
        if ($d['id_equipo'] !== '' && !$equipo) {
            $errores['id_equipo'] = 'El equipo solicitado no existe.';
        } elseif ($equipo && in_array($equipo['estado'], Equipo::ESTADOS_BLOQUEADOS, true)) {
            $errores['id_equipo'] = 'No se puede registrar mantenimiento a un equipo dado de baja.';
        }
        if (!isset($errores['id_tecnico'])) {
            $t = UsuarioDAO::obtenerPorId((int)$d['id_tecnico']);
            if (!$t || $t['rol'] !== 'Tecnico' || $t['estado'] !== 'Activo') {
                $errores['id_tecnico'] = 'Seleccione un técnico activo.';
            }
        }
        $errores += self::validarVinculos($d);
        if (!$errores && $esTecnico) {
            self::verificarPermisoTecnico($usuario, $d);
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $idUsuario = (int)$usuario['id_usuario'];
        Driver::iniciarTransaccion();
        try {
            $d['codigo'] = MantenimientoDAO::generarCodigo();
            $d['trabajo_realizado'] = trim($d['trabajo_realizado']);
            $id = MantenimientoDAO::insertarMantenimiento($d, $idUsuario);
            self::sincronizarEstadoEquipo((int)$d['id_equipo'], $d['estado'], $idUsuario, $d['codigo']);
            AuditoriaDAO::registrarAuditoriaMantenimiento($id, $idUsuario, 'creacion', null, "{$d['codigo']} · {$d['tipo']} · {$d['estado']}");
            Driver::confirmarTransaccion();
            return $id;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0502 Consultar mantenimientos con filtros combinables y paginación (la página llega en $filtros['p']). */
    public static function consultarMantenimientos(array $f, array $usuario): array
    {
        $pagina = (int)($f['p'] ?? 1);
        $error = Validacion::validarCriterio($f['q'] ?? '')
            ?? Validacion::validarRangoFechas($f['desde'] ?? '', $f['hasta'] ?? '', 'La fecha final no puede ser anterior a la fecha inicial.');
        if ($error) {
            throw new ReglaNegocioException($error);
        }
        $total = MantenimientoDAO::contarMantenimientos($f);
        $paginas = max(1, (int)ceil($total / self::POR_PAGINA));
        $pagina = min(max(1, $pagina), $paginas);
        $filas = MantenimientoDAO::buscarMantenimientos($f + ['desplazamiento' => ($pagina - 1) * self::POR_PAGINA, 'limite' => self::POR_PAGINA]);
        return compact('filas', 'total', 'pagina', 'paginas');
    }

    /** HU-0502 Ficha técnica: datos, observaciones inmutables y auditoría. */
    public static function consultarDetalle(int $idMantenimiento): array
    {
        $m = MantenimientoDAO::obtenerPorId($idMantenimiento);
        if (!$m) {
            throw new ReglaNegocioException('El mantenimiento solicitado no existe.');
        }
        $m['observaciones'] = MantenimientoDAO::listarObservaciones($idMantenimiento);
        $m['auditoria'] = AuditoriaDAO::listarAuditoriaMantenimiento($idMantenimiento);
        return $m;
    }

    /** Reglas de rol y estado para editar (las usa también la vista para mostrar u ocultar «Modificar»). */
    public static function puedeModificar(array $m, ?array $usuario): bool
    {
        if ($m['estado'] === 'Anulado' || !$usuario) {
            return false;
        }
        if (Usuario::esTecnico($usuario)) {
            return $m['estado'] === 'En ejecución' && (int)$m['id_tecnico'] === (int)$usuario['id_usuario'];
        }
        return Usuario::puedeEditar($usuario);
    }

    public static function puedeObservar(array $m, ?array $usuario): bool
    {
        if ($m['estado'] === 'Anulado' || !$usuario) {
            return false;
        }
        return !Usuario::esTecnico($usuario) || (int)$m['id_tecnico'] === (int)$usuario['id_usuario'];
    }

    /** HU-0503 Modificar información del mantenimiento. Devuelve el número de campos modificados. */
    public static function modificar(int $idMantenimiento, array $datos, array $usuario): int
    {
        $actual = self::verificarModificable($idMantenimiento, $usuario);
        $nuevo = $actual;
        foreach (self::CAMPOS_EDITABLES as $campo) {
            if (array_key_exists($campo, $datos)) {
                $nuevo[$campo] = trim((string)$datos[$campo]);
            }
        }
        $errores = Validacion::validarDatosMantenimiento(array_map(fn($x) => (string)$x, $nuevo));
        if ($actual['estado'] === 'Finalizado' && $nuevo['estado'] !== 'Finalizado') {
            $errores['estado'] = 'Un mantenimiento finalizado no puede volver a En ejecución.';
        }
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $cambios = self::detectarCambiosMantenimiento($actual, $nuevo);
        if (!$cambios) {
            return 0;
        }
        $idUsuario = (int)$usuario['id_usuario'];
        Driver::iniciarTransaccion();
        try {
            MantenimientoDAO::actualizarMantenimiento($idMantenimiento, array_map(fn($c) => $c[1], $cambios));
            foreach ($cambios as $campo => [$antes, $despues]) {
                AuditoriaDAO::registrarAuditoriaMantenimiento($idMantenimiento, $idUsuario, $campo, $antes, $despues);
            }
            if (($cambios['estado'][1] ?? '') === 'Finalizado') {
                self::sincronizarEstadoEquipo((int)$actual['id_equipo'], 'Finalizado', $idUsuario, $actual['codigo']);
            }
            Driver::confirmarTransaccion();
            return count($cambios);
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0503 Anular: solo Administrador o Auxiliar, motivo ≥ 10, estado final sin borrado físico. */
    public static function anular(int $idMantenimiento, string $motivo, array $usuario): void
    {
        $m = MantenimientoDAO::obtenerPorId($idMantenimiento);
        if (!$m) {
            throw new ReglaNegocioException('El mantenimiento solicitado no existe.');
        }
        if ($m['estado'] === 'Anulado') {
            throw new ReglaNegocioException('No es posible modificar un mantenimiento anulado.');
        }
        if (!Usuario::puedeEditar($usuario)) {
            throw new ReglaNegocioException('Su rol no tiene permiso para modificar este mantenimiento.');
        }
        $motivo = trim($motivo);
        if (Validacion::validarMotivo($motivo, self::MIN_MOTIVO)) {
            throw new ReglaNegocioException(['motivo' => 'El motivo de anulación debe tener al menos 10 caracteres.']);
        }
        $idUsuario = (int)$usuario['id_usuario'];
        Driver::iniciarTransaccion();
        try {
            MantenimientoDAO::anularMantenimiento($idMantenimiento, mb_substr($motivo, 0, 200));
            AuditoriaDAO::registrarAuditoriaMantenimiento($idMantenimiento, $idUsuario, 'anulacion', $m['estado'], $motivo);
            if ($m['estado'] === 'En ejecución') {
                self::sincronizarEstadoEquipo((int)$m['id_equipo'], 'Anulado', $idUsuario, $m['codigo']);
            }
            Driver::confirmarTransaccion();
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** HU-0504 Historial por equipo con indicadores (sin anulados) y filtros por tipo y fechas. */
    public static function consultarHistorialEquipo(int $idEquipo, array $f): array
    {
        $equipo = EquipoDAO::obtenerEquipo($idEquipo);
        if (!$equipo) {
            throw new ReglaNegocioException('El equipo solicitado no existe.');
        }
        $tipo = in_array($f['tipo'] ?? '', self::TIPOS, true) ? $f['tipo'] : '';
        $error = Validacion::validarRangoFechas($f['desde'] ?? '', $f['hasta'] ?? '', 'La fecha final no puede ser anterior a la fecha inicial.');
        $indicadores = MantenimientoDAO::obtenerIndicadoresEquipo($idEquipo);
        $filas = MantenimientoDAO::listarHistorialPorEquipo($idEquipo, ['tipo' => $tipo, 'desde' => $error ? '' : ($f['desde'] ?? ''),
            'hasta' => $error ? '' : ($f['hasta'] ?? ''), 'anulados' => !empty($f['anulados'])]);
        return compact('equipo', 'indicadores', 'filas', 'error');
    }

    /** HU-0505 Registrar observación inmutable (fallas, repuestos, recomendaciones) con autor y fecha. */
    public static function registrarObservacion(int $idMantenimiento, array $datos, array $usuario): int
    {
        $m = MantenimientoDAO::obtenerPorId($idMantenimiento);
        if (!$m) {
            throw new ReglaNegocioException('El mantenimiento solicitado no existe.');
        }
        if ($m['estado'] === 'Anulado') {
            throw new ReglaNegocioException('No se pueden registrar observaciones en un mantenimiento anulado.');
        }
        if (Usuario::esTecnico($usuario) && (int)$m['id_tecnico'] !== (int)$usuario['id_usuario']) {
            throw new ReglaNegocioException('Solo puede registrar observaciones en sus mantenimientos asignados.');
        }
        $o = [];
        foreach (['fallas_detectadas', 'repuestos_usados', 'recomendaciones'] as $campo) {
            $o[$campo] = trim((string)($datos[$campo] ?? ''));
        }
        $errores = Validacion::validarObservacion($o);
        if ($errores) {
            throw new ReglaNegocioException($errores);
        }
        $idUsuario = (int)$usuario['id_usuario'];
        Driver::iniciarTransaccion();
        try {
            $idObservacion = MantenimientoDAO::insertarObservacion($idMantenimiento, $o, $idUsuario);
            AuditoriaDAO::registrarAuditoriaMantenimiento($idMantenimiento, $idUsuario, 'observacion', null,
                $o['fallas_detectadas'] !== '' ? $o['fallas_detectadas'] : $o['recomendaciones']);
            Driver::confirmarTransaccion();
            return $idObservacion;
        } catch (\Throwable $e) {
            Driver::revertirTransaccion();
            throw $e;
        }
    }

    /** Datos para precargar el formulario desde una visita Realizada (solicitud del PO del Sprint 04). */
    public static function precargarDesdeVisita(int $idVisita, array $usuario): array
    {
        $v = VisitaDAO::obtenerVisita($idVisita);
        if (!$v || (Usuario::esTecnico($usuario) && (int)$v['id_tecnico'] !== (int)$usuario['id_usuario'])) {
            throw new ReglaNegocioException('La visita no existe o no está asignada a usted.');
        }
        return ['id_visita' => (string)$v['id_visita'], 'id_equipo' => (string)($v['id_equipo'] ?? ''), 'id_servicio' => (string)($v['id_servicio'] ?? ''),
                'id_tecnico' => (string)$v['id_tecnico'], 'codigo_visita' => $v['codigo'], 'cliente' => $v['cliente']];
    }

    public static function listarServiciosEquipo(int $idEquipo): array
    {
        return $idEquipo ? MantenimientoDAO::listarServiciosEquipo($idEquipo) : [];
    }

    public static function listarVisitasEquipo(int $idEquipo): array
    {
        return $idEquipo ? VisitaDAO::listarVisitasEquipo($idEquipo) : [];
    }

    // ───────────────────────────── reglas internas ─────────────────────────────

    /** Un mantenimiento se puede editar si no está Anulado; el Técnico solo los suyos en ejecución. */
    private static function verificarModificable(int $idMantenimiento, array $usuario): array
    {
        $m = MantenimientoDAO::obtenerPorId($idMantenimiento);
        if (!$m) {
            throw new ReglaNegocioException('El mantenimiento solicitado no existe.');
        }
        if ($m['estado'] === 'Anulado') {
            throw new ReglaNegocioException('No es posible modificar un mantenimiento anulado.');
        }
        if (!self::puedeModificar($m, $usuario)) {
            throw new ReglaNegocioException('Su rol no tiene permiso para modificar este mantenimiento.');
        }
        return $m;
    }

    /** El servicio y la visita vinculados deben corresponder al mismo equipo. */
    private static function validarVinculos(array $d): array
    {
        $errores = [];
        if ($d['id_servicio'] !== '') {
            $s = ServicioDAO::obtenerServicio((int)$d['id_servicio']);
            if (!$s || ($s['id_equipo'] && (string)$s['id_equipo'] !== $d['id_equipo']) || $s['estado'] === 'Cancelado') {
                $errores['id_servicio'] = 'El servicio no corresponde al equipo seleccionado o está cancelado.';
            }
        }
        if ($d['id_visita'] !== '') {
            $v = VisitaDAO::obtenerVisita((int)$d['id_visita']);
            if (!$v || ($v['id_equipo'] && (string)$v['id_equipo'] !== $d['id_equipo']) || $v['estado'] === 'Cancelada') {
                $errores['id_visita'] = 'La visita no corresponde al equipo seleccionado o está cancelada.';
            }
        }
        return $errores;
    }

    /** El Técnico solo registra sobre servicios o visitas asignados a él. */
    private static function verificarPermisoTecnico(array $usuario, array $d): void
    {
        $idTecnico = (int)$usuario['id_usuario'];
        $s = $d['id_servicio'] !== '' ? ServicioDAO::obtenerServicio((int)$d['id_servicio']) : null;
        $v = $d['id_visita'] !== '' ? VisitaDAO::obtenerVisita((int)$d['id_visita']) : null;
        if (($s && (int)$s['id_tecnico'] !== $idTecnico) || ($v && (int)$v['id_tecnico'] !== $idTecnico)) {
            throw new ReglaNegocioException('Solo puede registrar mantenimientos sobre sus servicios o visitas asignadas.');
        }
    }

    /** Compara los campos editables y devuelve [campo => [antes, después]] solo de los que cambiaron. */
    private static function detectarCambiosMantenimiento(array $actual, array $nuevos): array
    {
        $cambios = [];
        foreach (self::CAMPOS_EDITABLES as $campo) {
            if ((string)$actual[$campo] !== (string)$nuevos[$campo]) {
                $cambios[$campo] = [(string)$actual[$campo], (string)$nuevos[$campo]];
            }
        }
        return $cambios;
    }

    /**
     * Regla HE-05: un mantenimiento En ejecución deja el equipo En mantenimiento; al finalizarlo (o anular uno en
     * ejecución), si el equipo estaba En mantenimiento vuelve a Operativo. Corre dentro de la transacción del llamador
     * y solo actualiza y audita cuando el estado cambia de verdad (DEF-13).
     */
    private static function sincronizarEstadoEquipo(int $idEquipo, string $estadoMnt, int $idUsr, string $codigo = ''): void
    {
        $equipo = EquipoDAO::obtenerEquipo($idEquipo);
        if (!$equipo || in_array($equipo['estado'], Equipo::ESTADOS_BLOQUEADOS, true)) {
            return;
        }
        if ($estadoMnt === 'En ejecución') {
            $nuevo = 'En mantenimiento';
            $origen = "inicio de $codigo";
        } elseif ($equipo['estado'] === 'En mantenimiento') {
            $nuevo = 'Operativo';
            $origen = ($estadoMnt === 'Anulado' ? 'anulación de ' : 'fin de ') . $codigo;
        } else {
            return;
        }
        if ($equipo['estado'] === $nuevo) {
            return;
        }
        EquipoDAO::actualizarEstadoEquipo($idEquipo, $nuevo);
        AuditoriaDAO::registrarAuditoriaEquipo($idEquipo, $idUsr, 'Modificacion', 'estado', $equipo['estado'], "$nuevo ($origen)");
    }

    private static function normalizar(array $d): array
    {
        $out = [];
        foreach (['id_equipo', 'id_servicio', 'id_visita', 'id_tecnico', 'tipo', 'fecha_ejecucion', 'trabajo_realizado', 'estado'] as $campo) {
            $out[$campo] = trim((string)($d[$campo] ?? ''));
        }
        return $out;
    }
}

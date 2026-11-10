<?php
namespace App\Models;

use App\Core\Driver;

/**
 * Cliente: persona o empresa que contrata los servicios de Pack and Services.
 * HU-0101 Registrar, HU-0102 Consultar, HU-0103 Modificar.
 */
class Cliente
{
    public const CAMPOS_EDITABLES = ['razon_social', 'nombre_contacto', 'telefono', 'correo', 'direccion', 'ciudad', 'estado'];

    public static function existeDocumento(string $tipo, string $numero): bool
    {
        $st = Driver::ejecutarConsulta(
            'SELECT COUNT(*) AS n FROM cliente WHERE tipo_documento = ? AND num_documento = ?',
            [$tipo, trim($numero)]
        );
        return (int)$st->fetch()['n'] > 0;
    }

    /** HU-0101: guarda el cliente en estado Activo y registra la creación en auditoría. */
    public static function registrar(array $d, int $idUsuario): int
    {
        $ahora = date('Y-m-d H:i:s');
        Driver::ejecutarConsulta(
            'INSERT INTO cliente (tipo_documento, num_documento, razon_social, nombre_contacto, telefono, correo,
                                  direccion, ciudad, estado, fecha_registro, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, \'Activo\', ?, ?)',
            [
                $d['tipo_documento'], trim($d['num_documento']), trim($d['razon_social']),
                trim($d['nombre_contacto'] ?? ''), trim($d['telefono']), mb_strtolower(trim($d['correo'])),
                trim($d['direccion']), trim($d['ciudad']), $ahora, $idUsuario,
            ]
        );
        $id = Driver::ultimoId();
        Auditoria::registrar($id, $idUsuario, 'Creacion', null, null, $d['tipo_documento'] . ' ' . trim($d['num_documento']));
        return $id;
    }

    /** HU-0102: búsqueda parcial, sin distinguir mayúsculas, por documento, razón social o ciudad. */
    public static function buscar(string $criterio, int $pagina = 1, int $porPagina = 5): array
    {
        $like = '%' . mb_strtolower(trim($criterio)) . '%';
        $where = 'WHERE LOWER(num_documento) LIKE ? OR LOWER(razon_social) LIKE ? OR LOWER(ciudad) LIKE ?';
        $params = [$like, $like, $like];
        $total = (int) Driver::ejecutarConsulta("SELECT COUNT(*) AS n FROM cliente $where", $params)->fetch()['n'];
        $offset = max(0, ($pagina - 1) * $porPagina);
        $filas = Driver::ejecutarConsulta(
            "SELECT * FROM cliente $where ORDER BY razon_social LIMIT $porPagina OFFSET $offset",
            $params
        )->fetchAll();
        return ['filas' => $filas, 'total' => $total, 'paginas' => max(1, (int)ceil($total / $porPagina))];
    }

    public static function consultar(int $id): ?array
    {
        $fila = Driver::ejecutarConsulta('SELECT * FROM cliente WHERE id_cliente = ?', [$id])->fetch();
        return $fila ?: null;
    }

    /** Devuelve los campos que cambian: campo => [anterior, nuevo]. */
    public static function detectarCambios(array $actual, array $nuevo): array
    {
        $cambios = [];
        foreach (self::CAMPOS_EDITABLES as $c) {
            if (!array_key_exists($c, $nuevo)) {
                continue;
            }
            $valor = trim((string)$nuevo[$c]);
            if ($c === 'correo') {
                $valor = mb_strtolower($valor);
            }
            if ((string)$actual[$c] !== $valor) {
                $cambios[$c] = [(string)$actual[$c], $valor];
            }
        }
        return $cambios;
    }

    /** HU-0103: actualiza solo los campos modificados y deja traza de cada uno. */
    public static function modificar(int $id, array $cambios, int $idUsuario): void
    {
        if (!$cambios) {
            return;
        }
        $sets = [];
        $params = [];
        foreach ($cambios as $campo => [$anterior, $nuevo]) {
            $sets[] = "$campo = ?";
            $params[] = $nuevo;
        }
        $sets[] = 'fecha_actualizacion = ?';
        $params[] = date('Y-m-d H:i:s');
        $params[] = $id;
        Driver::ejecutarConsulta('UPDATE cliente SET ' . implode(', ', $sets) . ' WHERE id_cliente = ?', $params);
        foreach ($cambios as $campo => [$anterior, $nuevo]) {
            Auditoria::registrar($id, $idUsuario, 'Modificacion', $campo, $anterior, $nuevo);
        }
    }
}

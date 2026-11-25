<?php
namespace App\Persistencia;

/** ClienteDAO: acceso a la tabla cliente. */
class ClienteDAO
{
    public static function existeDocumento(string $tipo, string $numero): bool
    {
        return (int) Driver::consultarValor(
            'SELECT COUNT(*) FROM cliente WHERE tipo_documento = ? AND num_documento = ?', [$tipo, $numero]) > 0;
    }

    public static function insertarCliente(array $c, int $idUsuario): int
    {
        Driver::ejecutarConsulta(
            "INSERT INTO cliente (tipo_documento, num_documento, razon_social, nombre_contacto, telefono, correo, direccion, ciudad, estado, id_usuario_registro)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'Activo', ?)",
            [$c['tipo_documento'], $c['num_documento'], $c['razon_social'], $c['nombre_contacto'], $c['telefono'],
             $c['correo'], $c['direccion'], $c['ciudad'], $idUsuario]);
        return Driver::ultimoId();
    }

    public static function buscarClientes(string $criterio, int $limite, int $desplazamiento): array
    {
        $like = '%' . $criterio . '%';
        return Driver::consultarFilas(
            "SELECT * FROM cliente WHERE num_documento LIKE ? OR razon_social LIKE ? OR ciudad LIKE ?
              ORDER BY razon_social LIMIT $limite OFFSET $desplazamiento", [$like, $like, $like]);
    }

    public static function contarClientes(string $criterio): int
    {
        $like = '%' . $criterio . '%';
        return (int) Driver::consultarValor(
            'SELECT COUNT(*) FROM cliente WHERE num_documento LIKE ? OR razon_social LIKE ? OR ciudad LIKE ?', [$like, $like, $like]);
    }

    public static function obtenerCliente(int $idCliente): ?array
    {
        return Driver::consultarFila('SELECT * FROM cliente WHERE id_cliente = ?', [$idCliente]);
    }

    public static function actualizarCliente(int $idCliente, array $campos): void
    {
        $sets = [];
        $valores = [];
        foreach ($campos as $campo => $valor) {
            $sets[] = "$campo = ?";
            $valores[] = $valor;
        }
        $valores[] = $idCliente;
        Driver::ejecutarConsulta('UPDATE cliente SET ' . implode(', ', $sets) . ', fecha_actualizacion = NOW() WHERE id_cliente = ?', $valores);
    }

    public static function listarClientesActivos(): array
    {
        return Driver::consultarFilas("SELECT id_cliente, razon_social, num_documento FROM cliente WHERE estado = 'Activo' ORDER BY razon_social");
    }
}

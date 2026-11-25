<?php
namespace App\Persistencia;

use PDO;
use PDOStatement;

/**
 * Driver (capa de persistencia): abre la conexión con MySQL y ejecuta las sentencias SQL
 * preparadas. Es la única clase que conoce PDO.
 */
class Driver
{
    private static ?PDO $conexion = null;

    public static function establecerConexion(): PDO
    {
        if (self::$conexion === null) {
            $c = require __DIR__ . '/../../config/config.php';
            self::$conexion = new PDO($c['dsn'], $c['usuario'], $c['clave'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        }
        return self::$conexion;
    }

    public static function ejecutarConsulta(string $sql, array $parametros = []): PDOStatement
    {
        $sentencia = self::establecerConexion()->prepare($sql);
        $sentencia->execute($parametros);
        return $sentencia;
    }

    public static function consultarFilas(string $sql, array $parametros = []): array
    {
        return self::ejecutarConsulta($sql, $parametros)->fetchAll();
    }

    public static function consultarFila(string $sql, array $parametros = []): ?array
    {
        $fila = self::ejecutarConsulta($sql, $parametros)->fetch();
        return $fila ?: null;
    }

    public static function consultarValor(string $sql, array $parametros = []): mixed
    {
        return self::ejecutarConsulta($sql, $parametros)->fetchColumn();
    }

    public static function ultimoId(): int
    {
        return (int) self::establecerConexion()->lastInsertId();
    }

    public static function iniciarTransaccion(): void
    {
        self::establecerConexion()->beginTransaction();
    }

    public static function confirmarTransaccion(): void
    {
        self::establecerConexion()->commit();
    }

    public static function revertirTransaccion(): void
    {
        if (self::establecerConexion()->inTransaction()) {
            self::establecerConexion()->rollBack();
        }
    }
}

<?php
namespace App\Core;

use PDO;

/**
 * Driver: establece la conexión con la base de datos y ejecuta las consultas.
 * Es la única clase que conoce PDO; los modelos le solicitan la conexión.
 */
class Driver
{
    private static ?PDO $conexion = null;
    private static ?array $config = null;

    public static function configurar(array $config): void
    {
        self::$config = $config;
        self::$conexion = null;
    }

    public static function establecerConexion(): PDO
    {
        if (self::$conexion === null) {
            $c = self::$config ?? require __DIR__ . '/../../config/config.php';
            self::$conexion = new PDO($c['dsn'], $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            if (str_starts_with($c['dsn'], 'sqlite:')) {
                self::$conexion->exec('PRAGMA foreign_keys = ON');
            }
        }
        return self::$conexion;
    }

    public static function ejecutarConsulta(string $sql, array $parametros = []): \PDOStatement
    {
        $st = self::establecerConexion()->prepare($sql);
        $st->execute($parametros);
        return $st;
    }

    public static function ultimoId(): int
    {
        return (int) self::establecerConexion()->lastInsertId();
    }

    public static function cerrarConexion(): void
    {
        self::$conexion = null;
    }
}

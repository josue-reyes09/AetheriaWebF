<?php
declare(strict_types=1);

/**
 * Clase Conexion
 * Crea (una sola vez) la conexión PDO a MySQL usando el usuario josueadmin,
 * que solo tiene permiso INSERT sobre la base aetheria.
 */
class Conexion
{
    private const HOST    = '127.0.0.1';   // MySQL escucha solo en local
    private const PUERTO  = 3306;
    private const BASE    = 'aetheria';
    private const USUARIO = 'josueadmin';
    private const CHARSET = 'utf8mb4';

    private static ?PDO $pdo = null;

    /**
     * La contraseña se toma de la variable de entorno AETHERIA_DB_PASS.
     * Si no existe, se usa el valor de respaldo (cámbialo en tu servidor).
     */
    private static function clave(): string
    {
        $env = getenv('AETHERIA_DB_PASS');
        return ($env !== false && $env !== '') ? $env : '12345';
    }

    /**
     * Devuelve la conexión PDO (patrón singleton simple).
     *
     * @throws PDOException si no se puede conectar
     */
    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                self::HOST,
                self::PUERTO,
                self::BASE,
                self::CHARSET
            );

            self::$pdo = new PDO($dsn, self::USUARIO, self::clave(), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false, // sentencias preparadas reales
            ]);
        }

        return self::$pdo;
    }
}
<?php
declare(strict_types=1);

/**
 * Conexión PDO a MySQL para el panel administrativo.
 * Usa aetheria_lector, que solo tiene SELECT/DELETE sobre contactos
 * y SELECT sobre administradores (ver setup_admin.sql).
 * El formulario público sigue usando josueadmin (solo INSERT).
 */
class ConexionAdmin
{
    private const HOST    = '127.0.0.1';
    private const PUERTO  = 3306;
    private const BASE    = 'aetheria';
    private const USUARIO = 'aetheria_lector';
    private const CHARSET = 'utf8mb4';

    private static ?PDO $pdo = null;

    private static function clave(): string
    {
        $env = getenv('AETHERIA_LECTOR_PASS');
        return ($env !== false && $env !== '') ? $env : '12345';
    }

    public static function obtener(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s',
                self::HOST, self::PUERTO, self::BASE, self::CHARSET);

            self::$pdo = new PDO($dsn, self::USUARIO, self::clave(), [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
        return self::$pdo;
    }
}
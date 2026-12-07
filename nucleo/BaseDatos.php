<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Singleton de conexión PDO a MariaDB / MySQL con consultas preparadas nativas.
 */
final class BaseDatos
{
    private static ?PDO $instancia = null;

    public static function conexion(): PDO
    {
        if (self::$instancia instanceof PDO) {
            return self::$instancia;
        }

        $cfg = require ROOT_PATH . '/config/database.php';

        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=%s',
            $cfg['host'],
            $cfg['port'],
            $cfg['name'],
            $cfg['charset']
        );

        self::$instancia = new PDO($dsn, $cfg['user'], $cfg['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4, time_zone = '-05:00'",
        ]);

        return self::$instancia;
    }
}

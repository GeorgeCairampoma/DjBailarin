<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

return [
    'host'    => Env::obtener('DB_HOST', '127.0.0.1'),
    'port'    => Env::obtener('DB_PORT', '3306'),
    'name'    => Env::obtener('DB_NAME', 'djbailarin_db'),
    'user'    => Env::obtener('DB_USER', 'root'),
    'pass'    => Env::obtener('DB_PASS', ''),
    'charset' => Env::obtener('DB_CHARSET', 'utf8mb4'),
];

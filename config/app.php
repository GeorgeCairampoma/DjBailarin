<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

return [
    'nombre'         => Env::obtener('APP_NAME', 'DJ Bailarín'),
    'entorno'        => Env::obtener('APP_ENV', 'production'),
    'debug'          => filter_var(Env::obtener('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url'            => rtrim(Env::obtener('APP_URL', 'https://djbailarin.com'), '/'),
    'timezone'       => Env::obtener('APP_TIMEZONE', 'America/Lima'),
    'session_name'   => Env::obtener('SESSION_NAME', 'DJB_SID'),
    'session_secure' => filter_var(Env::obtener('SESSION_SECURE', 'false'), FILTER_VALIDATE_BOOLEAN),
    'margen_minutos' => max(0, (int) Env::obtener('EVENTO_MARGEN_MINUTOS', '120')),
    'max_pdf_bytes'  => 8 * 1024 * 1024, // 8 MB máximo para PDFs de contratos
];

<?php
declare(strict_types=1);

/**
 * Router auxiliar exclusivamente para pruebas locales con el servidor embebido de PHP:
 *   php -S localhost:8000 server.php
 * En Hostinger (LiteSpeed/Apache) se usa .htaccess automáticamente.
 */

$uri = urldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');

// Bloquear acceso a carpetas internas igual que .htaccess
if (preg_match('#^/(\.env|\.git|config|nucleo|modelo|controlador|vista|servicios|database|storage)(/|$)#i', $uri)) {
    http_response_code(403);
    exit('403 Acceso denegado');
}

$archivo = __DIR__ . $uri;
if ($uri !== '/' && is_file($archivo)) {
    return false; // Servir archivos estáticos reales (assets/, scripts/)
}

require_once __DIR__ . '/index.php';

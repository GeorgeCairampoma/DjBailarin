<?php
declare(strict_types=1);

/**
 * Front Controller único - DJ Bailarín (djbailarin.com)
 */

define('APP_INIT', true);
define('ROOT_PATH', __DIR__);

require_once ROOT_PATH . '/nucleo/Helpers.php';

// Autoloader sencillo para el MVC puro (nucleo, modelo, controlador, servicios)
spl_autoload_register(static function (string $clase): void {
    $rutas = [
        ROOT_PATH . '/nucleo/' . $clase . '.php',
        ROOT_PATH . '/modelo/' . $clase . '.php',
        ROOT_PATH . '/controlador/' . $clase . '.php',
        ROOT_PATH . '/controlador/admin/' . $clase . '.php',
        ROOT_PATH . '/servicios/' . $clase . '.php',
    ];

    foreach ($rutas as $archivo) {
        if (is_file($archivo)) {
            require_once $archivo;
            return;
        }
    }
});

// Cargar variables de entorno (.env)
Env::cargar(ROOT_PATH . '/.env');
$configApp = require ROOT_PATH . '/config/app.php';

// Zona horaria Lima, Perú
date_default_timezone_set($configApp['timezone']);

// Manejo de errores según entorno
if ($configApp['debug']) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}

// Iniciar sesión segura
Auth::iniciarSesion($configApp);

// Cargar y despachar el Router
$router = new Router();
$rutas = require ROOT_PATH . '/config/rutas.php';

foreach ($rutas as [$metodo, $patron, $accion, $middleware]) {
    $router->agregar($metodo, $patron, $accion, $middleware);
}

try {
    $router->despachar($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (Throwable $e) {
    $logLinea = sprintf(
        "[%s] %s en %s:%d\n%s\n\n",
        date('Y-m-d H:i:s'),
        $e->getMessage(),
        $e->getFile(),
        $e->getLine(),
        $e->getTraceAsString()
    );
    @file_put_contents(ROOT_PATH . '/storage/logs/app.log', $logLinea, FILE_APPEND);

    http_response_code(500);
    if ($configApp['debug']) {
        echo '<pre style="background:#111;color:#f87171;padding:20px;font-family:monospace;">';
        echo htmlspecialchars($logLinea, ENT_QUOTES, 'UTF-8');
        echo '</pre>';
    } else {
        require ROOT_PATH . '/vista/errores/500.php';
    }
}

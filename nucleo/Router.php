<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Enrutador HTTP minimalista con soporte para parámetros dinámicos {id} y middleware auth.
 */
final class Router
{
    /** @var array<int, array{metodo:string, patron:string, regex:string, parametros:array<int,string>, accion:array{0:class-string,1:string}, middleware:?string}> */
    private array $rutas = [];

    /** @param array{0:class-string,1:string} $accion */
    public function agregar(string $metodo, string $patron, array $accion, ?string $middleware = null): void
    {
        $parametros = [];
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m) use (&$parametros): string {
            $parametros[] = $m[1];
            return '([^/]+)';
        }, $patron);

        $this->rutas[] = [
            'metodo'     => strtoupper($metodo),
            'patron'     => $patron,
            'regex'      => '#^' . $regex . '$#',
            'parametros' => $parametros,
            'accion'     => $accion,
            'middleware' => $middleware,
        ];
    }

    public function despachar(string $metodoHttp, string $requestUri): void
    {
        $metodoHttp = strtoupper($metodoHttp);
        $path = rawurldecode(parse_url($requestUri, PHP_URL_PATH) ?: '/');

        // Soportar despliegue tanto en dominio raíz como en subcarpeta (ej. /djgeorge)
        $base = base_path_url();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
        }

        // Soportar acceso directo vía /index.php o /index.php/ruta (ej. PHP Server de VS Code)
        if ($path === '/index.php' || str_starts_with($path, '/index.php/')) {
            $path = substr($path, strlen('/index.php'));
        }

        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        foreach ($this->rutas as $ruta) {
            if ($ruta['metodo'] !== $metodoHttp) {
                continue;
            }

            if (!preg_match($ruta['regex'], $path, $coincidencias)) {
                continue;
            }

            array_shift($coincidencias);
            $params = [];
            foreach ($ruta['parametros'] as $i => $nombre) {
                $params[$nombre] = $coincidencias[$i] ?? null;
            }

            // Middleware de autenticación
            if ($ruta['middleware'] === 'auth' && !Auth::autenticado()) {
                $esApi = str_starts_with($path, '/admin/api/') || str_starts_with($path, '/api/');
                if ($esApi) {
                    http_response_code(401);
                    header('Content-Type: application/json; charset=utf-8');
                    echo json_encode(['ok' => false, 'error' => 'No autenticado. Inicia sesión nuevamente.']);
                    return;
                }
                header('Location: ' . url('/admin/login'));
                return;
            }

            [$claseControlador, $metodo] = $ruta['accion'];
            $controlador = new $claseControlador();
            $controlador->$metodo($params);
            return;
        }

        http_response_code(404);
        if (str_starts_with($path, '/api/') || str_starts_with($path, '/admin/api/')) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Recurso no encontrado']);
            return;
        }
        require ROOT_PATH . '/vista/errores/404.php';
    }
}

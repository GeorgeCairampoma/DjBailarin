<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Controlador base con renderizado de vistas, layouts, respuestas JSON y mensajes flash.
 */
abstract class ControladorBase
{
    /** @param array<string, mixed> $datos */
    protected function render(string $vista, array $datos = [], ?string $layout = 'publico'): void
    {
        $archivoVista = ROOT_PATH . '/vista/' . ltrim($vista, '/') . '.php';
        if (!is_file($archivoVista)) {
            throw new RuntimeException("Vista no encontrada: {$vista}");
        }

        extract($datos, EXTR_SKIP);

        ob_start();
        require $archivoVista;
        $contenido = (string) ob_get_clean();

        if ($layout === null) {
            echo $contenido;
            return;
        }

        $archivoLayout = ROOT_PATH . '/vista/layouts/' . $layout . '.php';
        if (!is_file($archivoLayout)) {
            throw new RuntimeException("Layout no encontrado: {$layout}");
        }

        require $archivoLayout;
    }

    /** @param array<string, mixed> $payload */
    protected function json(array $payload, int $codigoHttp = 200): void
    {
        http_response_code($codigoHttp);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    protected function redirigir(string $ruta): void
    {
        header('Location: ' . url($ruta));
        exit;
    }

    protected function flash(string $tipo, string $mensaje): void
    {
        $_SESSION['_flash'] = [
            'tipo'    => $tipo,
            'mensaje' => $mensaje,
        ];
    }

    protected function ipCliente(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return substr((string) $ip, 0, 45);
    }
}

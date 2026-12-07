<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Protección contra Cross-Site Request Forgery (CSRF) para formularios y AJAX.
 */
final class Csrf
{
    private const CLAVE_SESION = '_csrf_token';

    public static function token(): string
    {
        if (empty($_SESSION[self::CLAVE_SESION]) || !is_string($_SESSION[self::CLAVE_SESION])) {
            $_SESSION[self::CLAVE_SESION] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::CLAVE_SESION];
    }

    public static function regenerar(): string
    {
        $_SESSION[self::CLAVE_SESION] = bin2hex(random_bytes(32));
        return $_SESSION[self::CLAVE_SESION];
    }

    public static function verificar(?string $token = null): bool
    {
        $esperado = $_SESSION[self::CLAVE_SESION] ?? '';
        if (!is_string($esperado) || $esperado === '') {
            return false;
        }

        $recibido = $token
            ?? ($_POST['_csrf'] ?? null)
            ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);

        if (!is_string($recibido) || $recibido === '') {
            return false;
        }

        return hash_equals($esperado, $recibido);
    }

    public static function exigirValido(bool $esJson = false): void
    {
        if (self::verificar()) {
            return;
        }

        http_response_code(419);
        if ($esJson) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['ok' => false, 'error' => 'Sesión o token CSRF inválido. Recarga la página.']);
            exit;
        }

        $_SESSION['_flash'] = [
            'tipo'    => 'error',
            'mensaje' => 'El formulario expiró por seguridad (CSRF). Inténtalo nuevamente.',
        ];
        $destino = $_SERVER['HTTP_REFERER'] ?? url('/');
        header('Location: ' . $destino);
        exit;
    }
}

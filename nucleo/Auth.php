<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Gestión segura de sesiones y autenticación de administradores.
 */
final class Auth
{
    /** @param array<string, mixed> $configApp */
    public static function iniciarSesion(array $configApp): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $esHttps = $configApp['session_secure']
            || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

        session_name((string) ($configApp['session_name'] ?? 'DJB_SID'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $esHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_start();
    }

    /** @param array<string, mixed> $usuario */
    public static function iniciar(array $usuario): void
    {
        session_regenerate_id(true);
        $_SESSION['usuario_admin'] = [
            'id'     => (int) $usuario['id'],
            'nombre' => (string) $usuario['nombre'],
            'email'  => (string) $usuario['email'],
            'rol'    => (string) $usuario['rol'],
        ];
        $_SESSION['ultimo_acceso'] = time();
        Csrf::regenerar();
    }

    public static function autenticado(): bool
    {
        if (empty($_SESSION['usuario_admin']['id'])) {
            return false;
        }

        // Expiración por inactividad (2 horas)
        $ultimo = (int) ($_SESSION['ultimo_acceso'] ?? 0);
        if ($ultimo > 0 && (time() - $ultimo) > 7200) {
            self::cerrar();
            return false;
        }

        $_SESSION['ultimo_acceso'] = time();
        return true;
    }

    /** @return array{id:int, nombre:string, email:string, rol:string}|null */
    public static function usuario(): ?array
    {
        return self::autenticado() ? $_SESSION['usuario_admin'] : null;
    }

    public static function id(): ?int
    {
        $u = self::usuario();
        return $u ? $u['id'] : null;
    }

    public static function cerrar(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}

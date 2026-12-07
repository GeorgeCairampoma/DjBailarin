<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Control de intentos fallidos de inicio de sesión (máx. 5 intentos -> bloqueo 15 min).
 */
final class IntentoLogin
{
    private const MAX_INTENTOS = 5;
    private const MINUTOS_BLOQUEO = 15;

    public static function estaBloqueado(string $ip, string $email): ?string
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT bloqueado_hasta
             FROM login_intentos
             WHERE ip_address = :ip AND email = :email AND bloqueado_hasta > NOW()
             LIMIT 1'
        );
        $stmt->execute([
            ':ip'    => $ip,
            ':email' => strtolower(trim($email)),
        ]);
        $fila = $stmt->fetch();
        return $fila ? (string) $fila['bloqueado_hasta'] : null;
    }

    public static function registrarFallo(string $ip, string $email): void
    {
        $pdo = BaseDatos::conexion();
        $email = strtolower(trim($email));

        $stmt = $pdo->prepare(
            'SELECT id, intentos FROM login_intentos WHERE ip_address = :ip AND email = :email LIMIT 1'
        );
        $stmt->execute([':ip' => $ip, ':email' => $email]);
        $actual = $stmt->fetch();

        if (!$actual) {
            $ins = $pdo->prepare(
                'INSERT INTO login_intentos (ip_address, email, intentos, bloqueado_hasta)
                 VALUES (:ip, :email, 1, NULL)'
            );
            $ins->execute([':ip' => $ip, ':email' => $email]);
            return;
        }

        $nuevosIntentos = (int) $actual['intentos'] + 1;
        $bloqueadoHasta = $nuevosIntentos >= self::MAX_INTENTOS
            ? date('Y-m-d H:i:s', time() + (self::MINUTOS_BLOQUEO * 60))
            : null;

        $upd = $pdo->prepare(
            'UPDATE login_intentos
             SET intentos = :intentos, bloqueado_hasta = :bloqueado
             WHERE id = :id'
        );
        $upd->execute([
            ':intentos'  => min($nuevosIntentos, 255),
            ':bloqueado' => $bloqueadoHasta,
            ':id'        => $actual['id'],
        ]);
    }

    public static function limpiar(string $ip, string $email): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'DELETE FROM login_intentos WHERE ip_address = :ip AND email = :email'
        );
        $stmt->execute([
            ':ip'    => $ip,
            ':email' => strtolower(trim($email)),
        ]);
    }
}

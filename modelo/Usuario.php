<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class Usuario
{
    public static function buscarPorEmail(string $email): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, nombre, email, password_hash, rol, activo, ultimo_login
             FROM usuarios
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute([':email' => strtolower(trim($email))]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, nombre, email, password_hash, rol, activo, ultimo_login
             FROM usuarios
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public static function actualizarAcceso(int $id, string $nombre, string $email, ?string $nuevoHash = null): bool
    {
        $pdo = BaseDatos::conexion();
        $email = strtolower(trim($email));

        $chk = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email AND id != :id LIMIT 1');
        $chk->execute([':email' => $email, ':id' => $id]);
        if ($chk->fetch()) {
            return false;
        }

        if ($nuevoHash !== null) {
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nombre = :nombre, email = :email, password_hash = :hash WHERE id = :id'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':email'  => $email,
                ':hash'   => $nuevoHash,
                ':id'     => $id,
            ]);
        } else {
            $stmt = $pdo->prepare(
                'UPDATE usuarios SET nombre = :nombre, email = :email WHERE id = :id'
            );
            $stmt->execute([
                ':nombre' => $nombre,
                ':email'  => $email,
                ':id'     => $id,
            ]);
        }

        return true;
    }

    public static function registrarUltimoLogin(int $id): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'UPDATE usuarios SET ultimo_login = NOW() WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }
}

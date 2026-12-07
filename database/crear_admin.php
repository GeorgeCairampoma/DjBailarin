<?php
declare(strict_types=1);

/**
 * Script CLI para crear o actualizar el usuario administrador inicial.
 * Uso: php database/crear_admin.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Este script solo puede ejecutarse desde la línea de comandos (CLI).');
}

define('APP_INIT', true);
define('ROOT_PATH', dirname(__DIR__));

require_once ROOT_PATH . '/nucleo/Env.php';
require_once ROOT_PATH . '/nucleo/BaseDatos.php';

Env::cargar(ROOT_PATH . '/.env');
$configApp = require ROOT_PATH . '/config/app.php';
date_default_timezone_set($configApp['timezone']);

echo "========================================\n";
echo "  Crear Administrador - DJ Bailarín\n";
echo "========================================\n";

$email    = isset($argv[1]) ? strtolower(trim((string) $argv[1])) : '';
$password = isset($argv[2]) ? trim((string) $argv[2]) : '';
$nombre   = isset($argv[3]) ? trim((string) $argv[3]) : '';

if ($email === '') {
    $nombre = trim((string) readline('Nombre completo [DJ Bailarín]: '));
    $email = strtolower(trim((string) readline('Correo electrónico admin: ')));
    $password = trim((string) readline('Contraseña (mín. 8 caracteres): '));
}

if ($nombre === '') {
    $nombre = 'DJ Bailarín';
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Error: Correo electrónico inválido.\n");
    exit(1);
}

if (strlen($password) < 8) {
    fwrite(STDERR, "Error: La contraseña debe tener al menos 8 caracteres.\n");
    exit(1);
}

$hash = password_hash($password, PASSWORD_DEFAULT);

try {
    $pdo = BaseDatos::conexion();
    $stmt = $pdo->prepare('SELECT id FROM usuarios WHERE email = :email LIMIT 1');
    $stmt->execute([':email' => $email]);
    $existe = $stmt->fetch();

    if ($existe) {
        $upd = $pdo->prepare(
            'UPDATE usuarios SET nombre = :nombre, password_hash = :hash, rol = "admin", activo = 1 WHERE id = :id'
        );
        $upd->execute([
            ':nombre' => $nombre,
            ':hash'   => $hash,
            ':id'     => $existe['id'],
        ]);
        echo "OK: Usuario administrador actualizado ({$email}).\n";
    } else {
        $ins = $pdo->prepare(
            'INSERT INTO usuarios (nombre, email, password_hash, rol, activo) VALUES (:nombre, :email, :hash, "admin", 1)'
        );
        $ins->execute([
            ':nombre' => $nombre,
            ':email'  => $email,
            ':hash'   => $hash,
        ]);
        echo "OK: Usuario administrador creado ({$email}).\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Error de base de datos: " . $e->getMessage() . "\n");
    exit(1);
}

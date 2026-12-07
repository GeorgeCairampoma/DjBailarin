<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class Cliente
{
    /** @return array<int, array<string, mixed>> */
    public static function listar(string $busqueda = ''): array
    {
        $pdo = BaseDatos::conexion();
        if ($busqueda !== '') {
            $stmt = $pdo->prepare(
                'SELECT c.*, COUNT(e.id) AS total_contratos
                 FROM clientes c
                 LEFT JOIN eventos_contratos e ON e.cliente_id = c.id
                 WHERE c.nombre_completo LIKE :q OR c.telefono LIKE :q OR c.documento_identidad LIKE :q OR c.email LIKE :q
                 GROUP BY c.id
                 ORDER BY c.nombre_completo ASC'
            );
            $stmt->execute([':q' => '%' . $busqueda . '%']);
            return $stmt->fetchAll();
        }

        $stmt = $pdo->query(
            'SELECT c.*, COUNT(e.id) AS total_contratos
             FROM clientes c
             LEFT JOIN eventos_contratos e ON e.cliente_id = c.id
             GROUP BY c.id
             ORDER BY c.nombre_completo ASC'
        );
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = BaseDatos::conexion()->prepare('SELECT * FROM clientes WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    /** @param array<string, mixed> $datos */
    public static function crear(array $datos): int
    {
        $pdo = BaseDatos::conexion();
        $stmt = $pdo->prepare(
            'INSERT INTO clientes (nombre_completo, documento_identidad, telefono, email, domicilio, representante_firma, notas)
             VALUES (:nombre, :doc, :telefono, :email, :domicilio, :rep, :notas)'
        );
        $stmt->execute([
            ':nombre'    => $datos['nombre_completo'],
            ':doc'       => ($datos['documento_identidad'] ?? '') ?: null,
            ':telefono'  => $datos['telefono'],
            ':email'     => ($datos['email'] ?? '') ?: null,
            ':domicilio' => ($datos['domicilio'] ?? '') ?: null,
            ':rep'       => ($datos['representante_firma'] ?? '') ?: null,
            ':notas'     => ($datos['notas'] ?? '') ?: null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $datos */
    public static function actualizar(int $id, array $datos): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'UPDATE clientes
             SET nombre_completo = :nombre,
                 documento_identidad = :doc,
                 telefono = :telefono,
                 email = :email,
                 domicilio = :domicilio,
                 representante_firma = :rep,
                 notas = :notas
             WHERE id = :id'
        );
        $stmt->execute([
            ':nombre'    => $datos['nombre_completo'],
            ':doc'       => ($datos['documento_identidad'] ?? '') ?: null,
            ':telefono'  => $datos['telefono'],
            ':email'     => ($datos['email'] ?? '') ?: null,
            ':domicilio' => ($datos['domicilio'] ?? '') ?: null,
            ':rep'       => ($datos['representante_firma'] ?? '') ?: null,
            ':notas'     => ($datos['notas'] ?? '') ?: null,
            ':id'        => $id,
        ]);
    }

    public static function eliminar(int $id): bool
    {
        $pdo = BaseDatos::conexion();
        $chk = $pdo->prepare('SELECT COUNT(*) FROM eventos_contratos WHERE cliente_id = :id');
        $chk->execute([':id' => $id]);
        if ((int) $chk->fetchColumn() > 0) {
            return false;
        }

        $del = $pdo->prepare('DELETE FROM clientes WHERE id = :id');
        $del->execute([':id' => $id]);
        return true;
    }
}

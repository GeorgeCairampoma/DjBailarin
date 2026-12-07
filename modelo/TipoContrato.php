<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class TipoContrato
{
    /** @return array<int, array<string, mixed>> */
    public static function listarActivos(): array
    {
        $stmt = BaseDatos::conexion()->query(
            'SELECT id, codigo, nombre, nombre_corto, equipamiento_defecto
             FROM tipos_contrato
             WHERE activo = 1
             ORDER BY id ASC'
        );
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, codigo, nombre, nombre_corto, equipamiento_defecto
             FROM tipos_contrato
             WHERE id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public static function buscarPorCodigo(string $codigo): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, codigo, nombre, nombre_corto, equipamiento_defecto
             FROM tipos_contrato
             WHERE codigo = :codigo
             LIMIT 1'
        );
        $stmt->execute([':codigo' => $codigo]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }
}

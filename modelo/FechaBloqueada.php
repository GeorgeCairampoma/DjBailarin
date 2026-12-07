<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

final class FechaBloqueada
{
    /** @return array<string, array<string, mixed>> Indexado por fecha Y-m-d */
    public static function porMes(int $anio, int $mes): array
    {
        $inicio = sprintf('%04d-%02d-01', $anio, $mes);
        $fin = date('Y-m-t', strtotime($inicio));

        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, fecha, motivo, notas
             FROM fechas_bloqueadas
             WHERE fecha BETWEEN :inicio AND :fin
             ORDER BY fecha ASC'
        );
        $stmt->execute([':inicio' => $inicio, ':fin' => $fin]);

        $mapa = [];
        foreach ($stmt->fetchAll() as $fila) {
            $mapa[(string) $fila['fecha']] = $fila;
        }
        return $mapa;
    }

    public static function buscarPorFecha(string $fecha): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT id, fecha, motivo, notas FROM fechas_bloqueadas WHERE fecha = :fecha LIMIT 1'
        );
        $stmt->execute([':fecha' => $fecha]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    public static function bloquear(string $fecha, string $motivo, ?string $notas, ?int $usuarioId): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'INSERT INTO fechas_bloqueadas (fecha, motivo, notas, creado_por)
             VALUES (:fecha, :motivo, :notas, :usuario)
             ON DUPLICATE KEY UPDATE motivo = VALUES(motivo), notas = VALUES(notas)'
        );
        $stmt->execute([
            ':fecha'   => $fecha,
            ':motivo'  => $motivo !== '' ? $motivo : 'No disponible',
            ':notas'   => $notas ?: null,
            ':usuario' => $usuarioId,
        ]);
    }

    public static function liberarPorFecha(string $fecha): void
    {
        $stmt = BaseDatos::conexion()->prepare('DELETE FROM fechas_bloqueadas WHERE fecha = :fecha');
        $stmt->execute([':fecha' => $fecha]);
    }
}

<?php
declare(strict_types=1);

if (!defined('APP_INIT')) {
    http_response_code(403);
    exit('Acceso denegado');
}

/**
 * Modelo de Eventos y Contratos normalizado con tablas catálogo:
 * - tipos_contrato (tipo_contrato_id)
 * - estados_contrato (estado_id)
 * Incluye motor de validación de horarios y margen mínimo de 2 horas.
 */
final class Contrato
{
    /**
     * Valida si un evento puede programarse sin chocar con días bloqueados,
     * eventos de día completo ni otros eventos que ocupen agenda (margen mínimo 2 horas).
     *
     * @return array{disponible:bool, motivo?:string, conflictos:array<int, array<string, mixed>>}
     */
    public static function verificarDisponibilidadHorario(
        string $fecha,
        string $horaInicio,
        string $horaFin,
        bool $diaCompleto = false,
        ?int $excluirId = null,
        ?int $margenMinutos = null
    ): array {
        $margen = $margenMinutos ?? Configuracion::margenMinutos();
        $rango = Validador::rangoEvento($fecha, $horaInicio, $horaFin);

        if ($rango === null) {
            return [
                'disponible' => false,
                'motivo'     => 'La fecha u horario ingresado no es válido.',
                'conflictos' => [],
            ];
        }

        // 1. Verificar si la fecha está bloqueada como "No trabajo / No disponible"
        $bloqueo = FechaBloqueada::buscarPorFecha($fecha);
        if ($bloqueo !== null) {
            return [
                'disponible' => false,
                'motivo'     => 'La fecha ' . formato_fecha($fecha) . ' está bloqueada (' . $bloqueo['motivo'] . '). Libérala primero en el calendario.',
                'conflictos' => [],
            ];
        }

        $pdo = BaseDatos::conexion();

        // 2. Si el nuevo evento ocupa día completo o ya existe uno de día completo ese día
        $sqlDia = 'SELECT e.id, e.codigo_contrato, e.hora_inicio, e.hora_fin, e.dia_completo, e.tipo_evento, e.lugar_nombre
                   FROM eventos_contratos e
                   INNER JOIN estados_contrato ec ON ec.id = e.estado_id
                   WHERE e.fecha_evento = :fecha
                     AND ec.ocupa_agenda = 1';
        $paramsDia = [':fecha' => $fecha];
        if ($excluirId !== null) {
            $sqlDia .= ' AND e.id != :excluir';
            $paramsDia[':excluir'] = $excluirId;
        }
        $stmtDia = $pdo->prepare($sqlDia);
        $stmtDia->execute($paramsDia);
        $eventosMismoDia = $stmtDia->fetchAll();

        if ($diaCompleto && count($eventosMismoDia) > 0) {
            return [
                'disponible' => false,
                'motivo'     => 'No puedes marcar "Día completo" porque ya existen ' . count($eventosMismoDia) . ' evento(s) reservado(s) en esa fecha.',
                'conflictos' => $eventosMismoDia,
            ];
        }

        foreach ($eventosMismoDia as $ev) {
            if ((int) $ev['dia_completo'] === 1) {
                return [
                    'disponible' => false,
                    'motivo'     => 'El contrato ' . $ev['codigo_contrato'] . ' ocupa el día completo del ' . formato_fecha($fecha) . '.',
                    'conflictos' => [$ev],
                ];
            }
        }

        // 3. Verificar solapamiento exacto + margen logístico (por defecto 120 min = 2 horas)
        $inicioConMargen = $rango['inicio']->modify("-{$margen} minutes")->format('Y-m-d H:i:s');
        $finConMargen    = $rango['fin']->modify("+{$margen} minutes")->format('Y-m-d H:i:s');

        $sql = 'SELECT e.id, e.codigo_contrato, e.fecha_evento, e.hora_inicio, e.hora_fin,
                       e.inicio_dt, e.fin_dt, e.tipo_evento, e.lugar_nombre
                FROM eventos_contratos e
                INNER JOIN estados_contrato ec ON ec.id = e.estado_id
                WHERE ec.ocupa_agenda = 1
                  AND e.inicio_dt < :fin_con_margen
                  AND e.fin_dt > :inicio_con_margen';
        $params = [
            ':fin_con_margen'    => $finConMargen,
            ':inicio_con_margen' => $inicioConMargen,
        ];
        if ($excluirId !== null) {
            $sql .= ' AND e.id != :excluir';
            $params[':excluir'] = $excluirId;
        }
        $sql .= ' ORDER BY e.inicio_dt ASC';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $conflictos = $stmt->fetchAll();

        if (count($conflictos) > 0) {
            $c = $conflictos[0];
            $horasTexto = $margen >= 60 ? round($margen / 60, 1) . ' horas' : $margen . ' minutos';
            return [
                'disponible' => false,
                'motivo'     => sprintf(
                    'Conflicto de horario con el contrato %s (%s de %s a %s). Se requiere un mínimo de %s libres entre eventos para traslado y armado.',
                    $c['codigo_contrato'],
                    formato_fecha((string) $c['fecha_evento']),
                    formato_hora((string) $c['hora_inicio']),
                    formato_hora((string) $c['hora_fin']),
                    $horasTexto
                ),
                'conflictos' => $conflictos,
            ];
        }

        return [
            'disponible' => true,
            'conflictos' => [],
        ];
    }

    public static function generarCodigo(int $anio): string
    {
        $prefijo = sprintf('DJB-%04d-', $anio);
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT codigo_contrato
             FROM eventos_contratos
             WHERE codigo_contrato LIKE :prefijo
             ORDER BY id DESC
             LIMIT 1'
        );
        $stmt->execute([':prefijo' => $prefijo . '%']);
        $ultimo = $stmt->fetchColumn();

        $siguiente = 1;
        if (is_string($ultimo) && preg_match('/(\d+)$/', $ultimo, $m)) {
            $siguiente = ((int) $m[1]) + 1;
        }

        return $prefijo . str_pad((string) $siguiente, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Lista contratos con filtros opcionales (búsqueda, estado_id, tipo_contrato_id, año, mes).
     *
     * @param array<string, string> $filtros
     * @return array<int, array<string, mixed>>
     */
    public static function listar(array $filtros = []): array
    {
        $where = ['1=1'];
        $params = [];

        if (!empty($filtros['estado_id']) && ctype_digit($filtros['estado_id'])) {
            $where[] = 'e.estado_id = :estado_id';
            $params[':estado_id'] = (int) $filtros['estado_id'];
        } elseif (!empty($filtros['estado'])) {
            $where[] = 'ec.codigo = :estado_codigo';
            $params[':estado_codigo'] = $filtros['estado'];
        }

        if (!empty($filtros['tipo_contrato_id']) && ctype_digit($filtros['tipo_contrato_id'])) {
            $where[] = 'e.tipo_contrato_id = :tipo_id';
            $params[':tipo_id'] = (int) $filtros['tipo_contrato_id'];
        }

        if (!empty($filtros['anio']) && ctype_digit($filtros['anio'])) {
            $where[] = 'YEAR(e.fecha_evento) = :anio';
            $params[':anio'] = (int) $filtros['anio'];
        }

        if (!empty($filtros['mes']) && ctype_digit($filtros['mes'])) {
            $where[] = 'MONTH(e.fecha_evento) = :mes';
            $params[':mes'] = (int) $filtros['mes'];
        }

        if (!empty($filtros['q'])) {
            $where[] = '(e.codigo_contrato LIKE :q OR c.nombre_completo LIKE :q OR e.tipo_evento LIKE :q OR e.lugar_nombre LIKE :q OR c.telefono LIKE :q)';
            $params[':q'] = '%' . $filtros['q'] . '%';
        }

        $sql = 'SELECT e.*,
                       tc.codigo AS tipo_contrato,
                       tc.nombre AS tipo_contrato_nombre,
                       tc.nombre_corto AS tipo_contrato_corto,
                       ec.codigo AS estado,
                       ec.nombre AS estado_nombre,
                       ec.clase_badge AS estado_clase,
                       c.nombre_completo AS cliente_nombre,
                       c.telefono AS cliente_telefono,
                       c.email AS cliente_email,
                       c.documento_identidad AS cliente_documento
                FROM eventos_contratos e
                INNER JOIN tipos_contrato tc ON tc.id = e.tipo_contrato_id
                INNER JOIN estados_contrato ec ON ec.id = e.estado_id
                INNER JOIN clientes c ON c.id = e.cliente_id
                WHERE ' . implode(' AND ', $where) . '
                ORDER BY e.fecha_evento ASC, e.hora_inicio ASC';

        $stmt = BaseDatos::conexion()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function buscarPorId(int $id): ?array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT e.*,
                    tc.codigo AS tipo_contrato,
                    tc.nombre AS tipo_contrato_nombre,
                    tc.nombre_corto AS tipo_contrato_corto,
                    ec.codigo AS estado,
                    ec.nombre AS estado_nombre,
                    ec.clase_badge AS estado_clase,
                    ec.ocupa_agenda,
                    c.nombre_completo AS cliente_nombre,
                    c.telefono AS cliente_telefono,
                    c.email AS cliente_email,
                    c.documento_identidad AS cliente_documento,
                    c.domicilio AS cliente_domicilio,
                    c.representante_firma AS cliente_representante
             FROM eventos_contratos e
             INNER JOIN tipos_contrato tc ON tc.id = e.tipo_contrato_id
             INNER JOIN estados_contrato ec ON ec.id = e.estado_id
             INNER JOIN clientes c ON c.id = e.cliente_id
             WHERE e.id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $fila = $stmt->fetch();
        return $fila ?: null;
    }

    /** @param array<string, mixed> $datos */
    public static function crear(array $datos): int
    {
        $pdo = BaseDatos::conexion();
        $stmt = $pdo->prepare(
            'INSERT INTO eventos_contratos (
                codigo_contrato, tipo_contrato_id, cliente_id, fecha_evento, fecha_emision,
                hora_inicio, hora_fin, inicio_dt, fin_dt, hora_entrega_montaje, hora_recojo,
                dia_completo, tipo_evento, lugar_nombre, lugar_direccion,
                monto_servicio, monto_transporte, monto_total, monto_adelanto, tarifa_hora_extra,
                equipamiento_incluido, forma_pago_texto, estado_id,
                contrato_pdf_nombre, contrato_pdf_ruta, observaciones, creado_por
             ) VALUES (
                :codigo, :tipo_contrato_id, :cliente_id, :fecha, :fecha_emision,
                :hora_inicio, :hora_fin, :inicio_dt, :fin_dt, :hora_entrega_montaje, :hora_recojo,
                :dia_completo, :tipo_evento, :lugar_nombre, :lugar_direccion,
                :monto_servicio, :monto_transporte, :monto_total, :monto_adelanto, :tarifa_hora_extra,
                :equipamiento_incluido, :forma_pago_texto, :estado_id,
                :pdf_nombre, :pdf_ruta, :observaciones, :creado_por
             )'
        );

        $stmt->execute([
            ':codigo'                => $datos['codigo_contrato'],
            ':tipo_contrato_id'      => $datos['tipo_contrato_id'],
            ':cliente_id'            => $datos['cliente_id'],
            ':fecha'                 => $datos['fecha_evento'],
            ':fecha_emision'         => ($datos['fecha_emision'] ?? '') ?: date('Y-m-d'),
            ':hora_inicio'           => $datos['hora_inicio'],
            ':hora_fin'              => $datos['hora_fin'],
            ':inicio_dt'             => $datos['inicio_dt'],
            ':fin_dt'                => $datos['fin_dt'],
            ':hora_entrega_montaje'  => ($datos['hora_entrega_montaje'] ?? '') ?: null,
            ':hora_recojo'           => ($datos['hora_recojo'] ?? '') ?: null,
            ':dia_completo'          => $datos['dia_completo'] ? 1 : 0,
            ':tipo_evento'           => $datos['tipo_evento'],
            ':lugar_nombre'          => $datos['lugar_nombre'],
            ':lugar_direccion'       => ($datos['lugar_direccion'] ?? '') ?: null,
            ':monto_servicio'        => $datos['monto_servicio'] ?? 0,
            ':monto_transporte'      => $datos['monto_transporte'] ?? 0,
            ':monto_total'           => $datos['monto_total'],
            ':monto_adelanto'        => $datos['monto_adelanto'],
            ':tarifa_hora_extra'     => $datos['tarifa_hora_extra'] ?? 40,
            ':equipamiento_incluido' => ($datos['equipamiento_incluido'] ?? '') ?: null,
            ':forma_pago_texto'      => ($datos['forma_pago_texto'] ?? '') ?: null,
            ':estado_id'             => $datos['estado_id'],
            ':pdf_nombre'            => $datos['contrato_pdf_nombre'] ?? null,
            ':pdf_ruta'              => $datos['contrato_pdf_ruta'] ?? null,
            ':observaciones'         => ($datos['observaciones'] ?? '') ?: null,
            ':creado_por'            => $datos['creado_por'] ?? null,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /** @param array<string, mixed> $datos */
    public static function actualizar(int $id, array $datos): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'UPDATE eventos_contratos
             SET tipo_contrato_id = :tipo_contrato_id,
                 cliente_id = :cliente_id,
                 fecha_evento = :fecha,
                 fecha_emision = :fecha_emision,
                 hora_inicio = :hora_inicio,
                 hora_fin = :hora_fin,
                 inicio_dt = :inicio_dt,
                 fin_dt = :fin_dt,
                 hora_entrega_montaje = :hora_entrega_montaje,
                 hora_recojo = :hora_recojo,
                 dia_completo = :dia_completo,
                 tipo_evento = :tipo_evento,
                 lugar_nombre = :lugar_nombre,
                 lugar_direccion = :lugar_direccion,
                 monto_servicio = :monto_servicio,
                 monto_transporte = :monto_transporte,
                 monto_total = :monto_total,
                 monto_adelanto = :monto_adelanto,
                 tarifa_hora_extra = :tarifa_hora_extra,
                 equipamiento_incluido = :equipamiento_incluido,
                 forma_pago_texto = :forma_pago_texto,
                 estado_id = :estado_id,
                 contrato_pdf_nombre = :pdf_nombre,
                 contrato_pdf_ruta = :pdf_ruta,
                 observaciones = :observaciones
             WHERE id = :id'
        );

        $stmt->execute([
            ':tipo_contrato_id'      => $datos['tipo_contrato_id'],
            ':cliente_id'            => $datos['cliente_id'],
            ':fecha'                 => $datos['fecha_evento'],
            ':fecha_emision'         => ($datos['fecha_emision'] ?? '') ?: date('Y-m-d'),
            ':hora_inicio'           => $datos['hora_inicio'],
            ':hora_fin'              => $datos['hora_fin'],
            ':inicio_dt'             => $datos['inicio_dt'],
            ':fin_dt'                => $datos['fin_dt'],
            ':hora_entrega_montaje'  => ($datos['hora_entrega_montaje'] ?? '') ?: null,
            ':hora_recojo'           => ($datos['hora_recojo'] ?? '') ?: null,
            ':dia_completo'          => $datos['dia_completo'] ? 1 : 0,
            ':tipo_evento'           => $datos['tipo_evento'],
            ':lugar_nombre'          => $datos['lugar_nombre'],
            ':lugar_direccion'       => ($datos['lugar_direccion'] ?? '') ?: null,
            ':monto_servicio'        => $datos['monto_servicio'] ?? 0,
            ':monto_transporte'      => $datos['monto_transporte'] ?? 0,
            ':monto_total'           => $datos['monto_total'],
            ':monto_adelanto'        => $datos['monto_adelanto'],
            ':tarifa_hora_extra'     => $datos['tarifa_hora_extra'] ?? 40,
            ':equipamiento_incluido' => ($datos['equipamiento_incluido'] ?? '') ?: null,
            ':forma_pago_texto'      => ($datos['forma_pago_texto'] ?? '') ?: null,
            ':estado_id'             => $datos['estado_id'],
            ':pdf_nombre'            => $datos['contrato_pdf_nombre'] ?? null,
            ':pdf_ruta'              => $datos['contrato_pdf_ruta'] ?? null,
            ':observaciones'         => ($datos['observaciones'] ?? '') ?: null,
            ':id'                    => $id,
        ]);
    }

    public static function actualizarPdf(int $id, string $nombreOriginal, string $rutaInterna): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'UPDATE eventos_contratos SET contrato_pdf_nombre = :nombre, contrato_pdf_ruta = :ruta WHERE id = :id'
        );
        $stmt->execute([
            ':nombre' => $nombreOriginal,
            ':ruta'   => $rutaInterna,
            ':id'     => $id,
        ]);
    }

    public static function actualizarEstado(int $id, int $estadoId, bool $liquidarSaldo = false): void
    {
        if ($liquidarSaldo) {
            $stmt = BaseDatos::conexion()->prepare(
                'UPDATE eventos_contratos SET estado_id = :estado_id, monto_adelanto = monto_total WHERE id = :id'
            );
        } else {
            $stmt = BaseDatos::conexion()->prepare(
                'UPDATE eventos_contratos SET estado_id = :estado_id WHERE id = :id'
            );
        }
        $stmt->execute([
            ':estado_id' => $estadoId,
            ':id'        => $id,
        ]);
    }

    public static function limpiarPdf(int $id): void
    {
        $stmt = BaseDatos::conexion()->prepare(
            'UPDATE eventos_contratos SET contrato_pdf_nombre = NULL, contrato_pdf_ruta = NULL WHERE id = :id'
        );
        $stmt->execute([':id' => $id]);
    }

    public static function eliminar(int $id): void
    {
        $stmt = BaseDatos::conexion()->prepare('DELETE FROM eventos_contratos WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Eventos activos de un mes agrupados por fecha (Y-m-d).
     * En modo público jamás se exponen datos personales de clientes.
     *
     * @return array<string, array<int, array<string, mixed>>>
     */
    public static function activosPorMes(int $anio, int $mes, bool $soloPublico = false): array
    {
        $inicio = sprintf('%04d-%02d-01', $anio, $mes);
        $fin = date('Y-m-t', strtotime($inicio));

        if ($soloPublico) {
            $sql = 'SELECT e.fecha_evento, e.hora_inicio, e.hora_fin, e.inicio_dt, e.fin_dt, e.dia_completo
                    FROM eventos_contratos e
                    INNER JOIN estados_contrato ec ON ec.id = e.estado_id
                    WHERE e.fecha_evento BETWEEN :inicio AND :fin
                      AND ec.ocupa_agenda = 1
                    ORDER BY e.fecha_evento ASC, e.hora_inicio ASC';
        } else {
            $sql = 'SELECT e.id, e.codigo_contrato, e.fecha_evento, e.hora_inicio, e.hora_fin,
                           e.inicio_dt, e.fin_dt, e.dia_completo, e.tipo_evento, e.lugar_nombre,
                           ec.codigo AS estado, ec.nombre AS estado_nombre,
                           tc.nombre_corto AS tipo_contrato_corto,
                           e.monto_total, e.monto_adelanto, e.saldo_pendiente,
                           c.nombre_completo AS cliente_nombre, c.telefono AS cliente_telefono
                    FROM eventos_contratos e
                    INNER JOIN tipos_contrato tc ON tc.id = e.tipo_contrato_id
                    INNER JOIN estados_contrato ec ON ec.id = e.estado_id
                    INNER JOIN clientes c ON c.id = e.cliente_id
                    WHERE e.fecha_evento BETWEEN :inicio AND :fin
                      AND ec.ocupa_agenda = 1
                    ORDER BY e.fecha_evento ASC, e.hora_inicio ASC';
        }

        $stmt = BaseDatos::conexion()->prepare($sql);
        $stmt->execute([':inicio' => $inicio, ':fin' => $fin]);

        $agrupado = [];
        foreach ($stmt->fetchAll() as $fila) {
            $fecha = (string) $fila['fecha_evento'];
            if ($soloPublico) {
                $agrupado[$fecha][] = [
                    'hora_inicio'      => formato_hora((string) $fila['hora_inicio']),
                    'hora_fin'         => formato_hora((string) $fila['hora_fin']),
                    'dia_completo'     => (int) $fila['dia_completo'] === 1,
                    'cruza_medianoche' => substr((string) $fila['fin_dt'], 0, 10) > $fecha,
                ];
            } else {
                $agrupado[$fecha][] = $fila;
            }
        }

        return $agrupado;
    }

    /**
     * Eventos activos para una fecha específica (vista pública sin PII).
     *
     * @return array<int, array<string, mixed>>
     */
    public static function bloquesPublicosPorFecha(string $fecha): array
    {
        $stmt = BaseDatos::conexion()->prepare(
            'SELECT e.hora_inicio, e.hora_fin, e.inicio_dt, e.fin_dt, e.dia_completo
             FROM eventos_contratos e
             INNER JOIN estados_contrato ec ON ec.id = e.estado_id
             WHERE e.fecha_evento = :fecha
               AND ec.ocupa_agenda = 1
             ORDER BY e.hora_inicio ASC'
        );
        $stmt->execute([':fecha' => $fecha]);

        $bloques = [];
        foreach ($stmt->fetchAll() as $fila) {
            $bloques[] = [
                'hora_inicio'      => formato_hora((string) $fila['hora_inicio']),
                'hora_fin'         => formato_hora((string) $fila['hora_fin']),
                'dia_completo'     => (int) $fila['dia_completo'] === 1,
                'cruza_medianoche' => substr((string) $fila['fin_dt'], 0, 10) > $fecha,
            ];
        }
        return $bloques;
    }

    /** @return array<string, mixed> */
    public static function resumenDashboard(): array
    {
        $pdo = BaseDatos::conexion();

        $totales = $pdo->query(
            "SELECT
                COUNT(*) AS total_activos,
                SUM(CASE WHEN ec.codigo = 'pendiente' THEN 1 ELSE 0 END) AS pendientes,
                SUM(CASE WHEN ec.codigo = 'confirmado' THEN 1 ELSE 0 END) AS confirmados,
                SUM(CASE WHEN ec.codigo = 'pagado' THEN 1 ELSE 0 END) AS pagados,
                SUM(CASE WHEN ec.codigo = 'finalizado' THEN 1 ELSE 0 END) AS finalizados,
                COALESCE(SUM(e.monto_total), 0) AS monto_total,
                COALESCE(SUM(e.monto_adelanto), 0) AS total_cobrado,
                COALESCE(SUM(e.saldo_pendiente), 0) AS saldo_pendiente
             FROM eventos_contratos e
             INNER JOIN estados_contrato ec ON ec.id = e.estado_id
             WHERE ec.cuenta_ingresos = 1"
        )->fetch() ?: [];

        $proximos = $pdo->query(
            "SELECT e.*,
                    ec.codigo AS estado, ec.nombre AS estado_nombre, ec.clase_badge AS estado_clase,
                    tc.nombre_corto AS tipo_contrato_corto,
                    c.nombre_completo AS cliente_nombre, c.telefono AS cliente_telefono
             FROM eventos_contratos e
             INNER JOIN tipos_contrato tc ON tc.id = e.tipo_contrato_id
             INNER JOIN estados_contrato ec ON ec.id = e.estado_id
             INNER JOIN clientes c ON c.id = e.cliente_id
             WHERE ec.ocupa_agenda = 1
               AND ec.codigo != 'finalizado'
               AND e.fecha_evento >= CURDATE()
             ORDER BY e.fecha_evento ASC, e.hora_inicio ASC
             LIMIT 10"
        )->fetchAll();

        $saldosPendientes = $pdo->query(
            'SELECT e.id, e.codigo_contrato, e.fecha_evento, e.hora_inicio, e.tipo_evento,
                    e.monto_total, e.monto_adelanto, e.saldo_pendiente,
                    ec.codigo AS estado, ec.nombre AS estado_nombre,
                    c.nombre_completo AS cliente_nombre, c.telefono AS cliente_telefono
             FROM eventos_contratos e
             INNER JOIN estados_contrato ec ON ec.id = e.estado_id
             INNER JOIN clientes c ON c.id = e.cliente_id
             WHERE ec.cuenta_ingresos = 1
               AND e.saldo_pendiente > 0
             ORDER BY e.fecha_evento ASC
             LIMIT 8'
        )->fetchAll();

        return [
            'totales'           => $totales,
            'proximos'          => $proximos,
            'saldos_pendientes' => $saldosPendientes,
        ];
    }
}

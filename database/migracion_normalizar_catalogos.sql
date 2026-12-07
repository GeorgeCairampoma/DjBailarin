-- ============================================================================
-- Migración: Normalización de catálogos (tipos_contrato y estados_contrato)
-- Migra los datos existentes de eventos_contratos sin pérdida de información
-- y reemplaza las columnas ENUM por llaves foráneas (tipo_contrato_id, estado_id).
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Tabla catálogo: tipos_contrato
CREATE TABLE IF NOT EXISTS tipos_contrato (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(120) NOT NULL,
    nombre_corto VARCHAR(60) NOT NULL,
    equipamiento_defecto TEXT NULL,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_tipos_contrato_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO tipos_contrato (codigo, nombre, nombre_corto, equipamiento_defecto, activo) VALUES
    (
        'servicios_dj',
        'Contrato de Prestación de Servicios Musicales (DJ)',
        'Servicios Musicales (DJ)',
        'Controladora DJ profesional y laptop de respaldo musical.\nCableado de audio y conexión hacia el sistema de sonido.',
        1
    ),
    (
        'alquiler',
        'Contrato de Alquiler de Equipos',
        'Alquiler de Equipos',
        'Sistema de sonido profesional con cableado completo y soportes.\nConsola de mezcla y micrófonos inalámbricos.',
        1
    )
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    nombre_corto = VALUES(nombre_corto),
    equipamiento_defecto = VALUES(equipamiento_defecto);

-- 2. Tabla catálogo: estados_contrato
CREATE TABLE IF NOT EXISTS estados_contrato (
    id TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(30) NOT NULL,
    nombre VARCHAR(50) NOT NULL,
    clase_badge VARCHAR(40) NOT NULL DEFAULT 'bg-label-secondary',
    ocupa_agenda TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = ocupa horario en calendario y valida regla de 2h',
    cuenta_ingresos TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 = suma en KPIs financieros del Dashboard',
    orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
    activo TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_estados_contrato_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO estados_contrato (codigo, nombre, clase_badge, ocupa_agenda, cuenta_ingresos, orden, activo) VALUES
    ('pendiente',  'Pendiente',  'bg-label-warning', 1, 1, 1, 1),
    ('confirmado', 'Confirmado', 'bg-label-info',    1, 1, 2, 1),
    ('pagado',     'Pagado',     'bg-label-success', 1, 1, 3, 1),
    ('finalizado', 'Finalizado', 'badge-finalizado', 1, 1, 4, 1),
    ('cancelado',  'Cancelado',  'bg-label-danger',  0, 0, 5, 1)
ON DUPLICATE KEY UPDATE
    nombre = VALUES(nombre),
    clase_badge = VALUES(clase_badge),
    ocupa_agenda = VALUES(ocupa_agenda),
    cuenta_ingresos = VALUES(cuenta_ingresos),
    orden = VALUES(orden);

-- 3. Agregar columnas FK a eventos_contratos
ALTER TABLE eventos_contratos
    ADD COLUMN IF NOT EXISTS tipo_contrato_id TINYINT UNSIGNED NULL AFTER codigo_contrato,
    ADD COLUMN IF NOT EXISTS estado_id TINYINT UNSIGNED NULL AFTER saldo_pendiente;

-- 4. Poblar las llaves foráneas desde las columnas ENUM actuales
UPDATE eventos_contratos e
INNER JOIN tipos_contrato tc ON tc.codigo = e.tipo_contrato
SET e.tipo_contrato_id = tc.id
WHERE e.tipo_contrato_id IS NULL;

UPDATE eventos_contratos e
INNER JOIN estados_contrato ec ON ec.codigo = e.estado
SET e.estado_id = ec.id
WHERE e.estado_id IS NULL;

-- Valores por defecto de respaldo por si quedara algún NULL
UPDATE eventos_contratos
SET tipo_contrato_id = (SELECT id FROM tipos_contrato WHERE codigo = 'servicios_dj' LIMIT 1)
WHERE tipo_contrato_id IS NULL;

UPDATE eventos_contratos
SET estado_id = (SELECT id FROM estados_contrato WHERE codigo = 'pendiente' LIMIT 1)
WHERE estado_id IS NULL;

-- 5. Hacer NOT NULL, crear índices y llaves foráneas, y eliminar los ENUM antiguos
ALTER TABLE eventos_contratos
    MODIFY COLUMN tipo_contrato_id TINYINT UNSIGNED NOT NULL,
    MODIFY COLUMN estado_id TINYINT UNSIGNED NOT NULL,
    DROP INDEX IF EXISTS idx_eventos_rango_estado,
    ADD INDEX idx_eventos_rango_estado (estado_id, inicio_dt, fin_dt),
    ADD INDEX idx_eventos_tipo_contrato (tipo_contrato_id),
    ADD CONSTRAINT fk_eventos_tipo_contrato
        FOREIGN KEY (tipo_contrato_id) REFERENCES tipos_contrato(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    ADD CONSTRAINT fk_eventos_estado_contrato
        FOREIGN KEY (estado_id) REFERENCES estados_contrato(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    DROP COLUMN IF EXISTS tipo_contrato,
    DROP COLUMN IF EXISTS estado;

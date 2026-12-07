-- ============================================================================
-- Migración: Agregar estado 'finalizado' al ciclo de vida de contratos
-- ============================================================================

SET NAMES utf8mb4;

ALTER TABLE eventos_contratos
    MODIFY COLUMN estado ENUM('pendiente', 'confirmado', 'pagado', 'finalizado', 'cancelado')
    NOT NULL DEFAULT 'pendiente';

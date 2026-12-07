-- ============================================================================
-- Migración: Soporte completo para los 2 formatos oficiales de contrato
--   1) Prestación de Servicios Musicales (DJ)
--   2) Alquiler de Equipos
-- Seguro de ejecutar sobre una BD existente o como referencia junto a schema.sql
-- ============================================================================

SET NAMES utf8mb4;

-- Nuevos campos en clientes (domicilio y persona que firma si es empresa/razón social)
ALTER TABLE clientes
    ADD COLUMN IF NOT EXISTS domicilio VARCHAR(255) NULL AFTER email,
    ADD COLUMN IF NOT EXISTS representante_firma VARCHAR(150) NULL COMMENT 'Persona natural que firma si el cliente es razón social' AFTER domicilio;

-- Nuevos campos en eventos_contratos para ambos formatos oficiales
ALTER TABLE eventos_contratos
    ADD COLUMN IF NOT EXISTS tipo_contrato ENUM('servicios_dj', 'alquiler') NOT NULL DEFAULT 'servicios_dj' AFTER codigo_contrato,
    ADD COLUMN IF NOT EXISTS fecha_emision DATE NULL COMMENT 'Fecha de emisión del documento de contrato' AFTER fecha_evento,
    ADD COLUMN IF NOT EXISTS hora_entrega_montaje VARCHAR(80) NULL COMMENT 'Hora llegada/montaje (DJ) o hora entrega (Alquiler)' AFTER fin_dt,
    ADD COLUMN IF NOT EXISTS hora_recojo VARCHAR(80) NULL COMMENT 'Hora de recojo (Alquiler)' AFTER hora_entrega_montaje,
    ADD COLUMN IF NOT EXISTS monto_servicio DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Honorarios musicales o renta de equipos (S/)' AFTER lugar_direccion,
    ADD COLUMN IF NOT EXISTS monto_transporte DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Movilidad del DJ o transporte de equipos (S/)' AFTER monto_servicio,
    ADD COLUMN IF NOT EXISTS tarifa_hora_extra DECIMAL(10,2) NOT NULL DEFAULT 40.00 COMMENT 'Costo por hora adicional (S/)' AFTER monto_adelanto,
    ADD COLUMN IF NOT EXISTS equipamiento_incluido TEXT NULL COMMENT 'Lista de equipos incluidos (una línea por ítem)' AFTER tarifa_hora_extra,
    ADD COLUMN IF NOT EXISTS forma_pago_texto TEXT NULL COMMENT 'Detalle personalizado de forma de pago (opcional)' AFTER equipamiento_incluido;

-- Actualizar datos reales del prestador / arrendador en configuracion (editables desde Backoffice)
INSERT INTO configuracion (clave, valor, descripcion) VALUES
    ('nombre_marca', 'DJ George "El DJ Bailarín"', 'Nombre comercial mostrado en la web'),
    ('subtitulo_marca', 'Productora Musical, DJ Solista & Alquiler de Equipos — Lima, Perú', 'Bajada comercial en la portada'),
    ('whatsapp_numero', '51993384626', 'Número de WhatsApp Perú en formato internacional sin + ni espacios'),
    ('prestador_nombre', 'George Cairampoma Hernandez', 'Nombre completo del prestador / arrendador para contratos'),
    ('prestador_artistico', 'Dj George "El dj Bailarin"', 'Nombre artístico para contratos de servicios musicales (DJ)'),
    ('prestador_empresa_alquiler', 'Alquileres & Eventos', 'Nombre comercial para contratos de alquiler de equipos'),
    ('prestador_dni', '71331260', 'DNI / RUC del prestador / arrendador'),
    ('prestador_telefono', '+51 993 384 626', 'Teléfono / WhatsApp visible en contratos'),
    ('prestador_email', 'georgecairampoma@gmail.com', 'Correo electrónico visible en contratos'),
    ('pago_yape_plin', '993384626 (Titular: George Cairampoma Hernandez)', 'Datos de Yape / Plin para Cláusula Tercera'),
    ('pago_banco', 'BCP - Cuenta N.° 19113753316037 / CCI: 00219111375331603759', 'Datos de transferencia bancaria para Cláusula Tercera')
ON DUPLICATE KEY UPDATE valor = VALUES(valor), descripcion = VALUES(descripcion);

-- ============================================================================
-- Plataforma Web & Gestor de Contratos - DJ Bailarín (djbailarin.com)
-- Motor: MariaDB 10.6+ / MySQL 8.0+ (Hostinger Plan Premium & XAMPP)
-- Moneda: Soles (S/ - PEN) | Zona Horaria: America/Lima (-05:00)
-- Regla de agenda: Múltiples eventos por día permitidos si no chocan
--                  y mantienen mínimo 2 horas (120 min) de margen logístico.
-- ============================================================================

SET NAMES utf8mb4;
SET time_zone = '-05:00';

-- ----------------------------------------------------------------------------
-- 1. Tabla: usuarios (Acceso exclusivo al Panel Administrativo)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(150) NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    rol ENUM('admin', 'asistente') NOT NULL DEFAULT 'admin',
    activo TINYINT(1) NOT NULL DEFAULT 1,
    ultimo_login DATETIME NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_usuarios_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Tabla: clientes
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS clientes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nombre_completo VARCHAR(150) NOT NULL,
    documento_identidad VARCHAR(30) NULL COMMENT 'DNI, RUC o CE para el contrato',
    telefono VARCHAR(30) NOT NULL,
    email VARCHAR(150) NULL,
    domicilio VARCHAR(255) NULL COMMENT 'Domicilio legal del cliente / arrendatario',
    representante_firma VARCHAR(150) NULL COMMENT 'Persona que firma si el cliente es razón social',
    notas TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_clientes_nombre (nombre_completo),
    INDEX idx_clientes_telefono (telefono)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2B. Tabla catálogo: tipos_contrato
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 2C. Tabla catálogo: estados_contrato
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 3. Tabla: eventos_contratos
--    Soporta varios eventos en una misma fecha.
--    inicio_dt y fin_dt contemplan eventos que cruzan medianoche (ej. 21:00 a 03:00)
--    para validar con exactitud el margen mínimo de 2 horas entre eventos.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS eventos_contratos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    codigo_contrato VARCHAR(24) NOT NULL COMMENT 'Ej: DJB-2027-001',
    tipo_contrato_id TINYINT UNSIGNED NOT NULL,
    cliente_id INT UNSIGNED NOT NULL,
    fecha_evento DATE NOT NULL,
    fecha_emision DATE NULL COMMENT 'Fecha de emisión del documento de contrato',
    hora_inicio TIME NOT NULL,
    hora_fin TIME NOT NULL,
    inicio_dt DATETIME NOT NULL COMMENT 'Fecha y hora exacta de inicio',
    fin_dt DATETIME NOT NULL COMMENT 'Fecha y hora exacta de fin (puede ser día siguiente)',
    hora_entrega_montaje VARCHAR(80) NULL COMMENT 'Hora llegada/montaje (DJ) o entrega (Alquiler)',
    hora_recojo VARCHAR(80) NULL COMMENT 'Hora de recojo (Alquiler)',
    dia_completo TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = bloquea toda la fecha para otros eventos',
    tipo_evento VARCHAR(80) NOT NULL COMMENT 'Boda, XV Años, Corporativo, Fiesta Privada, etc.',
    lugar_nombre VARCHAR(150) NOT NULL,
    lugar_direccion VARCHAR(255) NULL,
    monto_servicio DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Servicios musicales o renta de equipos (S/)',
    monto_transporte DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Movilidad del DJ o transporte de equipos (S/)',
    monto_total DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Monto total en Soles (S/)',
    monto_adelanto DECIMAL(10,2) NOT NULL DEFAULT 0.00 COMMENT 'Seña o adelanto en Soles (S/)',
    tarifa_hora_extra DECIMAL(10,2) NOT NULL DEFAULT 40.00 COMMENT 'Recargo por hora adicional (S/)',
    equipamiento_incluido TEXT NULL COMMENT 'Lista de equipos incluidos (una línea por ítem)',
    forma_pago_texto TEXT NULL COMMENT 'Detalle personalizado de forma de pago (opcional)',
    saldo_pendiente DECIMAL(10,2) GENERATED ALWAYS AS (monto_total - monto_adelanto) STORED,
    estado_id TINYINT UNSIGNED NOT NULL,
    contrato_pdf_nombre VARCHAR(255) NULL COMMENT 'Nombre original del PDF subido',
    contrato_pdf_ruta VARCHAR(255) NULL COMMENT 'Nombre seguro dentro de storage/contratos/',
    observaciones TEXT NULL,
    creado_por INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_codigo_contrato (codigo_contrato),
    INDEX idx_eventos_fecha (fecha_evento),
    INDEX idx_eventos_rango_estado (estado_id, inicio_dt, fin_dt),
    INDEX idx_eventos_tipo_contrato (tipo_contrato_id),
    INDEX idx_eventos_cliente (cliente_id),

    CONSTRAINT chk_montos_no_negativos CHECK (monto_total >= 0 AND monto_adelanto >= 0),
    CONSTRAINT chk_rango_horario CHECK (fin_dt > inicio_dt),
    CONSTRAINT fk_eventos_tipo_contrato
        FOREIGN KEY (tipo_contrato_id) REFERENCES tipos_contrato(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_eventos_estado_contrato
        FOREIGN KEY (estado_id) REFERENCES estados_contrato(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_eventos_cliente
        FOREIGN KEY (cliente_id) REFERENCES clientes(id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_eventos_usuario
        FOREIGN KEY (creado_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Tabla: fechas_bloqueadas (Días completos no laborales / bloqueados)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS fechas_bloqueadas (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    fecha DATE NOT NULL,
    motivo VARCHAR(150) NOT NULL DEFAULT 'No disponible',
    notas TEXT NULL,
    creado_por INT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    UNIQUE KEY uq_fecha_bloqueada (fecha),
    CONSTRAINT fk_bloqueos_usuario
        FOREIGN KEY (creado_por) REFERENCES usuarios(id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Tabla: configuracion (Ajustes generales editables desde Backoffice)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS configuracion (
    clave VARCHAR(60) PRIMARY KEY,
    valor TEXT NOT NULL,
    descripcion VARCHAR(200) NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Tabla: login_intentos (Protección contra fuerza bruta en /admin/login)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_intentos (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip_address VARCHAR(45) NOT NULL,
    email VARCHAR(150) NOT NULL,
    intentos TINYINT UNSIGNED NOT NULL DEFAULT 1,
    bloqueado_hasta DATETIME NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_login_ip_email (ip_address, email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Datos iniciales de catálogos (tipos_contrato y estados_contrato)
-- ----------------------------------------------------------------------------
INSERT INTO tipos_contrato (codigo, nombre, nombre_corto, equipamiento_defecto, activo) VALUES
    ('servicios_dj', 'Contrato de Prestación de Servicios Musicales (DJ)', 'Servicios Musicales (DJ)', 'Controladora DJ profesional y laptop de respaldo musical.\nCableado de audio y conexión hacia el sistema de sonido.', 1),
    ('alquiler', 'Contrato de Alquiler de Equipos', 'Alquiler de Equipos', 'Sistema de sonido profesional con cableado completo y soportes.\nConsola de mezcla y micrófonos inalámbricos.', 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), nombre_corto = VALUES(nombre_corto);

INSERT INTO estados_contrato (codigo, nombre, clase_badge, ocupa_agenda, cuenta_ingresos, orden, activo) VALUES
    ('pendiente',  'Pendiente',  'bg-label-warning', 1, 1, 1, 1),
    ('confirmado', 'Confirmado', 'bg-label-info',    1, 1, 2, 1),
    ('pagado',     'Pagado',     'bg-label-success', 1, 1, 3, 1),
    ('finalizado', 'Finalizado', 'badge-finalizado', 1, 1, 4, 1),
    ('cancelado',  'Cancelado',  'bg-label-danger',  0, 0, 5, 1)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), clase_badge = VALUES(clase_badge);

-- ----------------------------------------------------------------------------
-- Datos iniciales de configuración (Lima, Perú - Soles S/)
-- ----------------------------------------------------------------------------
INSERT INTO configuracion (clave, valor, descripcion) VALUES
    ('nombre_marca', 'DJ George "El DJ Bailarín"', 'Nombre comercial mostrado en la web'),
    ('subtitulo_marca', 'Productora Musical, DJ Solista & Alquiler de Equipos — Lima, Perú', 'Bajada comercial en la portada y encabezados'),
    ('whatsapp_numero', '51993384626', 'Número de WhatsApp Perú en formato internacional sin + ni espacios'),
    ('whatsapp_mensaje', 'Hola, vi en djbailarin.com que el {FECHA} tiene disponibilidad y quisiera cotizar un evento.', 'Plantilla de mensaje WhatsApp ({FECHA} se reemplaza por DD/MM/YYYY)'),
    ('moneda_simbolo', 'S/', 'Símbolo monetario (Soles Peruanos)'),
    ('anio_calendario', '2027', 'Año por defecto mostrado en el calendario público'),
    ('margen_horas', '2', 'Horas mínimas de separación entre eventos para traslado y armado'),
    ('prestador_nombre', 'George Cairampoma Hernandez', 'Nombre completo del prestador / arrendador'),
    ('prestador_artistico', 'Dj George "El dj Bailarin"', 'Nombre artístico para contratos de servicios musicales (DJ)'),
    ('prestador_empresa_alquiler', 'Alquileres & Eventos', 'Nombre comercial para contratos de alquiler de equipos'),
    ('prestador_dni', '71331260', 'DNI / RUC del prestador / arrendador'),
    ('prestador_telefono', '+51 993 384 626', 'Teléfono / WhatsApp visible en contratos'),
    ('prestador_email', 'georgecairampoma@gmail.com', 'Correo electrónico visible en contratos'),
    ('pago_yape_plin', '993384626 (Titular: George Cairampoma Hernandez)', 'Medios de pago Yape / Plin'),
    ('pago_banco', 'BCP - Cuenta N.° 19113753316037 / CCI: 00219111375331603759', 'Datos de transferencia bancaria')
ON DUPLICATE KEY UPDATE clave = clave;

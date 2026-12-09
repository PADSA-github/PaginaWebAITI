-- ==========================================================
-- ESTRUCTURA DE TABLA PARA PAGOS OPENPAY (TARJETA + SPEI)
-- AI-TI (Aplicaciones Integrales en TI)
-- ==========================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE TABLE IF NOT EXISTS `pagos_openpay` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` VARCHAR(64) NOT NULL UNIQUE COMMENT 'Folio único de orden interno AI-TI',
    `openpay_charge_id` VARCHAR(64) NULL COMMENT 'ID de transacción de Openpay (tr...)',
    `metodo` ENUM('tarjeta', 'spei') NOT NULL COMMENT 'Método de pago utilizado',
    `monto` DECIMAL(10,2) NOT NULL COMMENT 'Monto total pagado o por pagar',
    `moneda` VARCHAR(5) DEFAULT 'MXN' COMMENT 'Moneda de la transacción',
    `concepto` VARCHAR(255) NOT NULL COMMENT 'Descripción o concepto del pago',
    `cliente_nombre` VARCHAR(150) NOT NULL COMMENT 'Nombre completo del pagador',
    `cliente_email` VARCHAR(150) NOT NULL COMMENT 'Correo electrónico del pagador',
    `cliente_telefono` VARCHAR(30) NULL COMMENT 'Teléfono de contacto',
    `estado` ENUM('pendiente', 'completado', 'fallido', 'cancelado') DEFAULT 'pendiente' COMMENT 'Estatus del pago',
    `tarjeta_tipo` VARCHAR(30) NULL COMMENT 'debit / credit',
    `tarjeta_marca` VARCHAR(30) NULL COMMENT 'visa, mastercard, american_express',
    `tarjeta_ultimos4` VARCHAR(4) NULL COMMENT 'Últimos 4 dígitos de la tarjeta',
    `tarjeta_banco` VARCHAR(50) NULL COMMENT 'Banco emisor de la tarjeta',
    `auth_code` VARCHAR(50) NULL COMMENT 'Código de autorización bancaria',
    `spei_clabe` VARCHAR(30) NULL COMMENT 'CLABE interbancaria única STP de 18 dígitos',
    `spei_banco` VARCHAR(50) NULL COMMENT 'Banco receptor para SPEI (STP)',
    `spei_referencia` VARCHAR(50) NULL COMMENT 'Referencia numérica del SPEI',
    `spei_fecha_limite` DATETIME NULL COMMENT 'Fecha y hora límite para pagar el SPEI',
    `raw_response` TEXT NULL COMMENT 'Respuesta JSON completa de Openpay',
    `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP COMMENT 'Fecha de creación',
    `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP COMMENT 'Fecha de última actualización',
    INDEX `idx_order_id` (`order_id`),
    INDEX `idx_charge_id` (`openpay_charge_id`),
    INDEX `idx_estado` (`estado`),
    INDEX `idx_metodo` (`metodo`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COMMENT='Registro de transacciones de pasarela Openpay';


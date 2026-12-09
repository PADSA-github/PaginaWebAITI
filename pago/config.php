<?php
/**
 * ============================================================================
 * CONFIGURACIÓN Y SEGURIDAD DE PASARELA DE PAGOS OPENPAY (AI-TI)
 * ============================================================================
 * Soporta Cobro con Tarjeta (Crédito/Débito) con 3D Secure y Transferencia SPEI.
 * Compatible con modo Sandbox (pruebas) y Producción.
 * Incluye blindaje contra SQL Injection, XSS, SSRF y manipulación de datos.
 */

// Cargar configuración de base de datos de la plataforma si existe
$db_config_path = dirname(__DIR__) . '/config/database.php';
if (file_exists($db_config_path)) {
    require_once $db_config_path;
}

// Asegurar inicio de sesión PHP solo si no fue iniciada previamente
if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// ----------------------------------------------------------------------------
// 1. CABECERAS DE SEGURIDAD HTTP GLOBALES (ANTI-XSS, ANTI-CLICKJACKING, NOSNIFF)
// ----------------------------------------------------------------------------
function openpay_set_security_headers() {
    if (!headers_sent()) {
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: SAMEORIGIN');
        header('X-XSS-Protection: 1; mode=block');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
openpay_set_security_headers();

// ----------------------------------------------------------------------------
// 2. CREDENCIALES DE OPENPAY
// ----------------------------------------------------------------------------
// NOTA: Reemplazar con las credenciales de tu panel de Openpay (Dashboard -> Ajustes de Negocio -> Credenciales de API)

// Modo de operación: false = Sandbox (pruebas), true = Producción
if (!defined('OPENPAY_IS_PRODUCTION')) {
    define('OPENPAY_IS_PRODUCTION', false);
}

// ID de Afiliado (Merchant ID)
if (!defined('OPENPAY_MERCHANT_ID')) {
    define('OPENPAY_MERCHANT_ID', 'mzdtln0bmtms6o3kck8f');
}

// Llave Privada (Secret Key - solo para el servidor backend)
if (!defined('OPENPAY_PRIVATE_KEY')) {
    define('OPENPAY_PRIVATE_KEY', 'sk_e564c78114674753966555ef12ff937d');
}

// Llave Pública (Public Key - para el frontend JS, tokenización y antifraude)
if (!defined('OPENPAY_PUBLIC_KEY')) {
    define('OPENPAY_PUBLIC_KEY', 'pk_e564c78114674753966555ef12ff937d');
}

// Moneda predeterminada
if (!defined('OPENPAY_CURRENCY')) {
    define('OPENPAY_CURRENCY', 'MXN');
}

// Activar 3D Secure para cobros con tarjeta
if (!defined('OPENPAY_USE_3D_SECURE')) {
    define('OPENPAY_USE_3D_SECURE', true);
}

// Horas de vigencia para órdenes SPEI antes de expirar (ej: 48 horas)
if (!defined('OPENPAY_SPEI_DUE_HOURS')) {
    define('OPENPAY_SPEI_DUE_HOURS', 48);
}

// URL base de la aplicación
if (!defined('APP_ROOT_URL')) {
    if (defined('ROOT_URL')) {
        define('APP_ROOT_URL', rtrim(ROOT_URL, '/') . '/');
    } else {
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https://' : 'http://';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        define('APP_ROOT_URL', $protocol . $host . '/');
    }
}

// URL absoluta del módulo de pagos
define('PAGO_MODULE_URL', APP_ROOT_URL . 'pago/');

// ----------------------------------------------------------------------------
// 3. PROTECCIÓN CSRF (CROSS-SITE REQUEST FORGERY)
// ----------------------------------------------------------------------------
function openpay_generate_csrf_token() {
    if (empty($_SESSION['openpay_csrf_token'])) {
        $_SESSION['openpay_csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['openpay_csrf_token'];
}

function openpay_validate_csrf_token($token) {
    if (empty($_SESSION['openpay_csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['openpay_csrf_token'], (string)$token);
}

// ----------------------------------------------------------------------------
// 4. SANITIZACIÓN Y VALIDACIÓN ESTRICTA DE ENTRADAS (ANTI-SQLI, ANTI-XSS)
// ----------------------------------------------------------------------------

/**
 * Sanitiza textos generales eliminando etiquetas HTML, bytes nulos y caracteres de control
 */
function openpay_clean_string($input, $max_len = 150) {
    if (!is_string($input)) return '';
    // Eliminar bytes nulos
    $clean = str_replace(chr(0), '', $input);
    // Eliminar etiquetas HTML y PHP
    $clean = strip_tags($clean);
    // Normalizar espacios y saltos
    $clean = preg_replace('/\s+/', ' ', $clean);
    $clean = trim($clean);
    if (mb_strlen($clean) > $max_len) {
        $clean = mb_substr($clean, 0, $max_len);
    }
    return $clean;
}

/**
 * Valida y formatea un correo electrónico
 */
function openpay_clean_email($email) {
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return false;
    }
    return (strlen($email) <= 100) ? $email : false;
}

/**
 * Sanitiza teléfono asegurando que solo contenga dígitos numéricos (exactamente 10 dígitos)
 */
function openpay_clean_phone($phone) {
    $digits = preg_replace('/[^0-9]/', '', (string)$phone);
    if (strlen($digits) > 10) {
        $digits = substr($digits, 0, 10);
    }
    return $digits;
}

/**
 * Sanitiza y valida un monto en pesos mexicanos (MXN)
 * Previene números negativos, exponenciales, NaN o valores fuera de rango
 */
function openpay_clean_amount($amount, $min = 1.0, $max = 1000000.0) {
    if (!is_numeric($amount)) {
        return false;
    }
    $val = round((float)$amount, 2);
    if ($val < $min || $val > $max || is_nan($val) || is_infinite($val)) {
        return false;
    }
    return $val;
}

/**
 * Valida un Folio de Orden interno contra patrón seguro
 * Ejemplo: AITI-CC-20261123-A1B2C3 o AITI-SPEI-20261123-A1B2C3
 */
function openpay_clean_order_id($order_id) {
    if (!is_string($order_id)) return false;
    $order_id = trim($order_id);
    if (preg_match('/^AITI-(CC|SPEI)-[0-9]{8}-[A-F0-9]{6,12}$/i', $order_id)) {
        return strtoupper($order_id);
    }
    // Permitir folios de prueba alfanuméricos seguros
    if (preg_match('/^[A-Za-z0-9\-_]{6,40}$/', $order_id)) {
        return $order_id;
    }
    return false;
}

/**
 * Valida un Device Session ID de Openpay
 */
function openpay_clean_device_session_id($device_id) {
    if (!is_string($device_id)) return '';
    $clean = trim($device_id);
    if (preg_match('/^[a-zA-Z0-9_\-\.]{5,120}$/', $clean)) {
        return $clean;
    }
    return '';
}

/**
 * Valida un Token ID de Tarjeta de Openpay
 */
function openpay_clean_token_id($token_id) {
    if (!is_string($token_id)) return false;
    $clean = trim($token_id);
    if (preg_match('/^[a-zA-Z0-9]{10,60}$/', $clean)) {
        return $clean;
    }
    return false;
}

/**
 * Valida URLs seguras para redirección 3D Secure (Previene SSRF y Open Redirect)
 */
function openpay_is_safe_redirect_url($url) {
    if (!filter_var($url, FILTER_VALIDATE_URL)) {
        return false;
    }
    $parsed = parse_url($url);
    if (($parsed['scheme'] ?? '') !== 'https') {
        return false;
    }
    // Host debe pertenecer a openpay o al dominio actual
    $host = strtolower($parsed['host'] ?? '');
    if (substr($host, -11) === 'openpay.mx' || substr($host, -12) === 'ai-ti.com.mx' || $host === 'localhost') {
        return true;
    }
    return false;
}

// ----------------------------------------------------------------------------
// 5. MAPA DE ERRORES OPENPAY EN ESPAÑOL
// ----------------------------------------------------------------------------
function openpay_translate_error($error_code, $default_message = '') {
    $errors = [
        '1000' => 'Servicio no disponible temporalmente. Por favor intente más tarde.',
        '1001' => 'Los campos de la transacción no cumplen con el formato requerido.',
        '1002' => 'La llamada no se encuentra autenticada o las llaves son incorrectas.',
        '1003' => 'La transacción no pudo ser completada por el sistema.',
        '1004' => 'Un servicio requerido de Openpay no se encuentra disponible.',
        '1005' => 'Uno de los recursos requeridos no existe.',
        '1006' => 'Ya existe una transacción con el mismo identificador de orden.',
        '1009' => 'El cuerpo de la petición excede el tamaño permitido.',
        '1010' => 'La llave pública o privada no tiene los permisos suficientes.',
        '1011' => 'La cuenta de comercio se encuentra suspendida o inactiva.',
        '1012' => 'El monto de la transacción excede el límite permitido para la cuenta.',
        '2001' => 'La cuenta bancaria con esta CLABE ya se encuentra registrada.',
        '2003' => 'El nombre del cliente no coincide con el titular de la cuenta.',
        '2004' => 'El número de tarjeta es inválido.',
        '2005' => 'La fecha de expiración de la tarjeta es anterior a la fecha actual.',
        '2006' => 'El código de seguridad CVV no coincide con el número de tarjeta.',
        '2007' => 'El número de tarjeta no es válido para pruebas (en modo sandbox).',
        '2008' => 'La tarjeta no es soportada para este tipo de transacción.',
        '2009' => 'El código de seguridad CVV es inválido.',
        '2010' => 'El sistema antifraude de 3D Secure no se encuentra disponible.',
        '3001' => 'La tarjeta fue rechazada por el banco emisor. Por favor contacte a su banco o intente con otra tarjeta.',
        '3002' => 'La tarjeta se encuentra expirada. Por favor verifique la fecha de vencimiento.',
        '3003' => 'La tarjeta no cuenta con fondos suficientes para cubrir el monto.',
        '3004' => 'La tarjeta fue rechazada por sospecha de reporte de robo o extravío.',
        '3005' => 'La tarjeta fue rechazada por el sistema de prevención de fraudes del banco.',
        '3006' => 'La transacción no fue aceptada por exceder el límite diario o mensual del titular.',
        '3007' => 'La tarjeta se encuentra bloqueada por el banco emisor.',
        '3008' => 'La tarjeta no soporta transacciones por comercio electrónico.',
        '3009' => 'La tarjeta fue reportada como extraviada.',
        '3010' => 'El banco emisor ha restringido el uso de esta tarjeta.',
        '3011' => 'El banco emisor requiere que el titular se comunique directamente para autorizar.',
        '3012' => 'El banco no autorizó la transacción por no cumplir con la autenticación 3D Secure.',
        '4001' => 'La cuenta de Openpay no tiene saldo suficiente para realizar la operación.',
    ];

    $code_str = (string)$error_code;
    return $errors[$code_str] ?? ($default_message ?: "Error en el procesamiento del pago (Código: {$error_code}).");
}

// ----------------------------------------------------------------------------
// 6. INICIALIZADOR AUTOMÁTICO DE BASE DE DATOS
// ----------------------------------------------------------------------------
function openpay_ensure_table_exists() {
    global $conecction;
    if (!isset($conecction) || !$conecction || $conecction->connect_error) {
        return false;
    }

    $sql = "CREATE TABLE IF NOT EXISTS `pagos_openpay` (
        `id` INT AUTO_INCREMENT PRIMARY KEY,
        `order_id` VARCHAR(64) NOT NULL UNIQUE,
        `openpay_charge_id` VARCHAR(64) NULL,
        `metodo` ENUM('tarjeta', 'spei') NOT NULL,
        `monto` DECIMAL(10,2) NOT NULL,
        `moneda` VARCHAR(5) DEFAULT 'MXN',
        `concepto` VARCHAR(255) NOT NULL,
        `cliente_nombre` VARCHAR(150) NOT NULL,
        `cliente_email` VARCHAR(150) NOT NULL,
        `cliente_telefono` VARCHAR(30) NULL,
        `estado` ENUM('pendiente', 'completado', 'fallido', 'cancelado') DEFAULT 'pendiente',
        `tarjeta_tipo` VARCHAR(30) NULL,
        `tarjeta_marca` VARCHAR(30) NULL,
        `tarjeta_ultimos4` VARCHAR(4) NULL,
        `tarjeta_banco` VARCHAR(50) NULL,
        `auth_code` VARCHAR(50) NULL,
        `spei_clabe` VARCHAR(30) NULL,
        `spei_banco` VARCHAR(50) NULL,
        `spei_referencia` VARCHAR(50) NULL,
        `spei_fecha_limite` DATETIME NULL,
        `raw_response` TEXT NULL,
        `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP,
        `updated_at` DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX `idx_order_id` (`order_id`),
        INDEX `idx_charge_id` (`openpay_charge_id`),
        INDEX `idx_estado` (`estado`),
        INDEX `idx_metodo` (`metodo`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;";

    return @$conecction->query($sql);
}

openpay_ensure_table_exists();

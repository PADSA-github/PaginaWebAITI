<?php
/**
 * ============================================================================
 * PROCESADOR DE ORDEN DE PAGO POR TRANSFERENCIA SPEI
 * Blindado contra SQL Injection, CSRF, XSS y manipulación de datos.
 * ============================================================================
 */

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => 'error', 'message' => 'Método no permitido']);
    exit;
}

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/OpenpayClient.php';

// 1. Validación de Token CSRF (Anti-CSRF)
$csrf_token = $_POST['csrf_token'] ?? '';
if (!openpay_validate_csrf_token($csrf_token)) {
    http_response_code(403);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Token de seguridad inválido o sesión expirada. Por favor recarga la página.'
    ]);
    exit;
}

// 2. Sanitización y validación estricta de campos (Anti-XSS, Anti-SQLi)
$nombre = openpay_clean_string($_POST['nombre'] ?? '', 80);
$apellido = openpay_clean_string($_POST['apellido'] ?? '', 80);
$email = openpay_clean_email($_POST['email'] ?? '');
$telefono = openpay_clean_phone($_POST['telefono'] ?? '');
$monto = openpay_clean_amount($_POST['monto'] ?? 0);
$concepto = openpay_clean_string($_POST['concepto'] ?? 'Pago de Servicios AI-TI (SPEI)', 150);

if (!$email) {
    echo json_encode(['status' => 'error', 'message' => 'La dirección de correo electrónico no es válida.']);
    exit;
}

if (empty($nombre)) {
    echo json_encode(['status' => 'error', 'message' => 'El nombre del cliente es obligatorio.']);
    exit;
}

if ($monto === false || $monto <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'El monto del pago es inválido (mínimo $1.00 MXN).']);
    exit;
}

// 3. Generar Folio Único de Orden SPEI
$order_id = 'AITI-SPEI-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

// 4. Registrar transacción pendiente en MySQL usando Sentencia Preparada (Anti-SQLi)
global $conecction;
$nombre_completo = trim($nombre . ' ' . $apellido);
$moneda = OPENPAY_CURRENCY;
$metodo = 'spei';
$estado_inicial = 'pendiente';

if (isset($conecction) && $conecction && !$conecction->connect_error) {
    $stmt = $conecction->prepare(
        "INSERT INTO `pagos_openpay` 
        (order_id, metodo, monto, moneda, concepto, cliente_nombre, cliente_email, cliente_telefono, estado) 
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)"
    );
    if ($stmt) {
        $stmt->bind_param('ssdssssss', $order_id, $metodo, $monto, $moneda, $concepto, $nombre_completo, $email, $telefono, $estado_inicial);
        $stmt->execute();
        $stmt->close();
    }
}

// 5. Crear el cargo SPEI con Openpay
$client = new OpenpayClient();

try {
    $spei_params = [
        'amount'             => $monto,
        'currency'           => $moneda,
        'description'        => $concepto,
        'order_id'           => $order_id,
        'customer_name'      => $nombre,
        'customer_last_name' => $apellido,
        'customer_email'     => $email,
        'customer_phone'     => $telefono,
        'due_hours'          => OPENPAY_SPEI_DUE_HOURS
    ];

    $charge = $client->createSpeiCharge($spei_params);
    $charge_id = $charge['id'] ?? null;
    $payment_method = $charge['payment_method'] ?? [];

    $spei_clabe = openpay_clean_string($payment_method['clabe'] ?? '', 30);
    $spei_banco = openpay_clean_string($payment_method['bank'] ?? 'STP', 50);
    $spei_referencia = openpay_clean_string($payment_method['reference'] ?? '', 50);
    $due_date_str = isset($charge['due_date']) ? date('Y-m-d H:i:s', strtotime($charge['due_date'])) : null;
    $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);

    // 6. Actualizar registro con la CLABE y datos de transferencia en BD
    if (isset($conecction) && $conecction && !$conecction->connect_error) {
        $stmt_up = $conecction->prepare(
            "UPDATE `pagos_openpay` SET 
            openpay_charge_id = ?, 
            spei_clabe = ?, 
            spei_banco = ?, 
            spei_referencia = ?, 
            spei_fecha_limite = ?, 
            raw_response = ? 
            WHERE order_id = ?"
        );
        if ($stmt_up) {
            $stmt_up->bind_param('sssssss', $charge_id, $spei_clabe, $spei_banco, $spei_referencia, $due_date_str, $raw_json, $order_id);
            $stmt_up->execute();
            $stmt_up->close();
        }
    }

    echo json_encode([
        'status' => 'success',
        'message' => '¡Orden SPEI generada exitosamente!',
        'order_id' => $order_id,
        'charge_id' => $charge_id,
        'clabe' => $spei_clabe,
        'redirect_url' => PAGO_MODULE_URL . 'ficha_spei.php?order_id=' . urlencode($order_id)
    ]);

} catch (OpenpayException $e) {
    if (isset($conecction) && $conecction && !$conecction->connect_error) {
        $raw_err = json_encode($e->getRawData(), JSON_UNESCAPED_UNICODE);
        $stmt_err = $conecction->prepare("UPDATE `pagos_openpay` SET estado = 'fallido', raw_response = ? WHERE order_id = ?");
        if ($stmt_err) {
            $stmt_err->bind_param('ss', $raw_err, $order_id);
            $stmt_err->execute();
            $stmt_err->close();
        }
    }

    echo json_encode([
        'status' => 'error',
        'error_code' => $e->getErrorCode(),
        'message' => $e->getUserMessage(),
        'order_id' => $order_id
    ]);
} catch (\Throwable $t) {
    echo json_encode([
        'status' => 'error',
        'message' => 'Ocurrió un error inesperado al generar la orden SPEI: ' . htmlspecialchars($t->getMessage(), ENT_QUOTES, 'UTF-8'),
        'order_id' => $order_id
    ]);
}

<?php
/**
 * ============================================================================
 * PROCESADOR DE COBRO CON TARJETA (CRÉDITO / DÉBITO)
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
$token_id = openpay_clean_token_id($_POST['token_id'] ?? '');
$device_session_id = openpay_clean_device_session_id($_POST['device_session_id'] ?? '');
$nombre = openpay_clean_string($_POST['nombre'] ?? '', 80);
$apellido = openpay_clean_string($_POST['apellido'] ?? '', 80);
$email = openpay_clean_email($_POST['email'] ?? '');
$telefono = openpay_clean_phone($_POST['telefono'] ?? '');
$monto = openpay_clean_amount($_POST['monto'] ?? 0);
$concepto = openpay_clean_string($_POST['concepto'] ?? 'Pago de Servicios AI-TI', 150);

if (!$token_id) {
    echo json_encode(['status' => 'error', 'message' => 'Token de tarjeta no proporcionado o inválido.']);
    exit;
}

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

// 3. Generar Folio Único de Orden AI-TI (patrón seguro)
$order_id = 'AITI-CC-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

// 4. Registrar transacción pendiente en MySQL usando Sentencia Preparada (Anti-SQLi)
global $conecction;
$nombre_completo = trim($nombre . ' ' . $apellido);
$moneda = OPENPAY_CURRENCY;
$metodo = 'tarjeta';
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

// 5. Procesar el cargo con Openpay
$client = new OpenpayClient();

try {
    $redirect_url = PAGO_MODULE_URL . '3dsecure_return.php?order_id=' . urlencode($order_id);

    $charge_params = [
        'token_id'           => $token_id,
        'device_session_id'  => $device_session_id,
        'amount'             => $monto,
        'currency'           => $moneda,
        'description'        => $concepto,
        'order_id'           => $order_id,
        'customer_name'      => $nombre,
        'customer_last_name' => $apellido,
        'customer_email'     => $email,
        'customer_phone'     => $telefono,
        'use_3d_secure'      => OPENPAY_USE_3D_SECURE,
        'redirect_url'       => $redirect_url
    ];

    $charge = $client->createCardCharge($charge_params);
    $charge_id = $charge['id'] ?? null;
    $status = $charge['status'] ?? 'unknown';

    // 6. Manejo de Respuesta: Cargo Aprobado de Inmediato
    if ($status === 'completed') {
        $auth_code = openpay_clean_string($charge['authorization'] ?? '', 50);
        $tarjeta_tipo = openpay_clean_string($charge['card']['type'] ?? '', 30);
        $tarjeta_marca = openpay_clean_string($charge['card']['brand'] ?? '', 30);
        $tarjeta_ultimos4 = substr(preg_replace('/[^0-9]/', '', $charge['card']['card_number'] ?? ''), -4);
        $tarjeta_banco = openpay_clean_string($charge['card']['bank_name'] ?? '', 50);
        $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);

        if (isset($conecction) && $conecction && !$conecction->connect_error) {
            $stmt_up = $conecction->prepare(
                "UPDATE `pagos_openpay` SET 
                openpay_charge_id = ?, 
                estado = 'completado', 
                auth_code = ?, 
                tarjeta_tipo = ?, 
                tarjeta_marca = ?, 
                tarjeta_ultimos4 = ?, 
                tarjeta_banco = ?, 
                raw_response = ? 
                WHERE order_id = ?"
            );
            if ($stmt_up) {
                $stmt_up->bind_param('ssssssss', $charge_id, $auth_code, $tarjeta_tipo, $tarjeta_marca, $tarjeta_ultimos4, $tarjeta_banco, $raw_json, $order_id);
                $stmt_up->execute();
                $stmt_up->close();
            }
        }

        echo json_encode([
            'status' => 'success',
            'message' => '¡Pago con tarjeta autorizado con éxito!',
            'order_id' => $order_id,
            'charge_id' => $charge_id,
            'redirect_url' => PAGO_MODULE_URL . 'confirmacion.php?order_id=' . urlencode($order_id)
        ]);
        exit;
    }

    // 7. Manejo de Respuesta: Requiere Autenticación 3D Secure
    if ($status === 'charge_pending' && !empty($charge['payment_method']['url'])) {
        $challenge_url = $charge['payment_method']['url'];

        // Validar URL de redirección segura (Anti-SSRF / Anti-Open Redirect)
        if (!openpay_is_safe_redirect_url($challenge_url)) {
            throw new Exception("URL de redirección 3D Secure no confiable.");
        }

        $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);

        if (isset($conecction) && $conecction && !$conecction->connect_error) {
            $stmt_up = $conecction->prepare(
                "UPDATE `pagos_openpay` SET openpay_charge_id = ?, raw_response = ? WHERE order_id = ?"
            );
            if ($stmt_up) {
                $stmt_up->bind_param('sss', $charge_id, $raw_json, $order_id);
                $stmt_up->execute();
                $stmt_up->close();
            }
        }

        echo json_encode([
            'status' => '3d_secure',
            'message' => 'Requiere autenticación 3D Secure con su banco.',
            'order_id' => $order_id,
            'redirect_url' => $challenge_url
        ]);
        exit;
    }

    // 8. Estado no completado
    echo json_encode([
        'status' => 'error',
        'message' => 'La transacción no pudo ser autorizada (Estado: ' . htmlspecialchars($status, ENT_QUOTES, 'UTF-8') . ')',
        'order_id' => $order_id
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
        'message' => 'Ocurrió un error inesperado al procesar el pago: ' . htmlspecialchars($t->getMessage(), ENT_QUOTES, 'UTF-8'),
        'order_id' => $order_id
    ]);
}

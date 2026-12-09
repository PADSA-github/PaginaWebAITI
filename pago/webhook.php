<?php
/**
 * ============================================================================
 * WEBHOOK LISTENER DE OPENPAY (NOTIFICACIONES ASÍNCRONAS)
 * ============================================================================
 * Recibe eventos de Openpay de forma asíncrona:
 * - verification (verificación del webhook en el panel de Openpay)
 * - charge.succeeded (acreditación exitosa de SPEI o confirmación de tarjeta)
 * - charge.failed
 * - charge.cancelled
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';

// Limitar tamaño de lectura del cuerpo para evitar ataques de DoS por payloads gigantes
$raw_body = file_get_contents('php://input', false, null, 0, 1024 * 512); // Máx 512 KB

if (empty($raw_body)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Cuerpo de petición vacío.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$event = json_decode($raw_body, true);

if (!$event || !is_array($event) || !isset($event['type'])) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Formato JSON inválido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

$event_type = openpay_clean_string($event['type'], 50);

// 1. Manejo del evento de verificación de webhook de Openpay
if ($event_type === 'verification') {
    $verification_code = openpay_clean_string($event['verification_code'] ?? '', 100);
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'verification_code' => $verification_code
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// 2. Manejo de eventos de cargos (charge.succeeded, charge.failed, charge.cancelled)
$transaction = $event['transaction'] ?? [];
if (!is_array($transaction)) {
    $transaction = [];
}

$charge_id = openpay_clean_string($transaction['id'] ?? '', 60);
$order_id  = openpay_clean_order_id($transaction['order_id'] ?? '');

if (empty($charge_id) && empty($order_id)) {
    http_response_code(400);
    echo json_encode(['status' => 'error', 'message' => 'Transacción sin identificador válido.'], JSON_UNESCAPED_UNICODE);
    exit;
}

global $conecction;

if ($event_type === 'charge.succeeded') {
    $auth_code = openpay_clean_string($transaction['authorization'] ?? ('SPEI-AUTH-' . date('His')), 50);
    $raw_json  = json_encode($event, JSON_UNESCAPED_UNICODE);

    if (isset($conecction) && $conecction && !$conecction->connect_error) {
        $stmt = $conecction->prepare(
            "UPDATE `pagos_openpay` SET 
            estado = 'completado', 
            auth_code = ?, 
            raw_response = ? 
            WHERE order_id = ? OR openpay_charge_id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('ssss', $auth_code, $raw_json, $order_id, $charge_id);
            $stmt->execute();
            $stmt->close();
        }
    }
} elseif ($event_type === 'charge.failed' || $event_type === 'charge.cancelled') {
    $nuevo_estado = ($event_type === 'charge.cancelled') ? 'cancelado' : 'fallido';
    $raw_json     = json_encode($event, JSON_UNESCAPED_UNICODE);

    if (isset($conecction) && $conecction && !$conecction->connect_error) {
        $stmt = $conecction->prepare(
            "UPDATE `pagos_openpay` SET 
            estado = ?, 
            raw_response = ? 
            WHERE order_id = ? OR openpay_charge_id = ?"
        );
        if ($stmt) {
            $stmt->bind_param('ssss', $nuevo_estado, $raw_json, $order_id, $charge_id);
            $stmt->execute();
            $stmt->close();
        }
    }
}

// Responder 200 OK para confirmar recepción exitosa a Openpay
http_response_code(200);
echo json_encode([
    'status' => 'ok',
    'received_event' => $event_type
], JSON_UNESCAPED_UNICODE);

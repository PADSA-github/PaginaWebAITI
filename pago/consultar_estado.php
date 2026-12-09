<?php
/**
 * ============================================================================
 * CONSULTA DE ESTADO EN TIEMPO REAL (SPEI / TARJETA)
 * ============================================================================
 * Endpoint AJAX consultado por la ficha SPEI y comprobantes.
 * Implementa sanitización estricta contra SQL Injection y respuesta JSON segura.
 */

header('Content-Type: application/json; charset=utf-8');

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/OpenpayClient.php';

$order_id = openpay_clean_order_id($_GET['order_id'] ?? '');

if (empty($order_id)) {
    http_response_code(400);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Folio de orden no especificado o con formato no válido.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

global $conecction;
$pago = null;

if (isset($conecction) && $conecction && !$conecction->connect_error) {
    $stmt = $conecction->prepare("SELECT * FROM `pagos_openpay` WHERE order_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $order_id);
        $stmt->execute();
        $res = $stmt->get_result();
        $pago = $res->fetch_assoc();
        $stmt->close();
    }
}

if (!$pago) {
    http_response_code(404);
    echo json_encode([
        'status' => 'error', 
        'message' => 'Orden de pago no encontrada en los registros.'
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

// Si la orden aún está pendiente en la BD y tiene openpay_charge_id, consultar Openpay
if ($pago['estado'] === 'pendiente' && !empty($pago['openpay_charge_id'])) {
    try {
        $client = new OpenpayClient();
        $charge = $client->getCharge($pago['openpay_charge_id']);
        $openpay_status = $charge['status'] ?? 'pending';

        if ($openpay_status === 'completed') {
            $pago['estado'] = 'completado';
            $auth_code = openpay_clean_string($charge['authorization'] ?? ('SPEI-' . date('His')), 50);
            $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);

            if (isset($conecction) && $conecction && !$conecction->connect_error) {
                $stmt_up = $conecction->prepare("UPDATE `pagos_openpay` SET estado = 'completado', auth_code = ?, raw_response = ? WHERE order_id = ?");
                if ($stmt_up) {
                    $stmt_up->bind_param('sss', $auth_code, $raw_json, $order_id);
                    $stmt_up->execute();
                    $stmt_up->close();
                }
            }
        } elseif ($openpay_status === 'failed' || $openpay_status === 'cancelled') {
            $pago['estado'] = ($openpay_status === 'cancelled') ? 'cancelado' : 'fallido';
            $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);
            if (isset($conecction) && $conecction && !$conecction->connect_error) {
                $stmt_up = $conecction->prepare("UPDATE `pagos_openpay` SET estado = ?, raw_response = ? WHERE order_id = ?");
                if ($stmt_up) {
                    $stmt_up->bind_param('sss', $pago['estado'], $raw_json, $order_id);
                    $stmt_up->execute();
                    $stmt_up->close();
                }
            }
        }
    } catch (\Throwable $t) {
        // En caso de fallo transitorio con Openpay, se reporta el estado actual en BD
    }
}

echo json_encode([
    'status' => $pago['estado'],
    'order_id' => $pago['order_id'],
    'monto' => floatval($pago['monto']),
    'metodo' => $pago['metodo'],
    'fecha_limite' => $pago['spei_fecha_limite'] ?? null
], JSON_UNESCAPED_UNICODE);

<?php
/**
 * ============================================================================
 * RETORNO DE AUTENTICACIÓN BANCARIA 3D SECURE (OPENPAY)
 * ============================================================================
 * Recibe el retorno del banco emisor tras el desafío de autenticación 3DS.
 * Valida el estado final en Openpay y actualiza de forma segura la base de datos.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/OpenpayClient.php';

// Sanitización rigurosa de parámetros de entrada
$charge_id = openpay_clean_string($_GET['id'] ?? '', 60);
if (!preg_match('/^[a-zA-Z0-9_\-]+$/', $charge_id)) {
    $charge_id = '';
}

$order_id = openpay_clean_order_id($_GET['order_id'] ?? '');

if (empty($charge_id) && empty($order_id)) {
    header('Location: ' . PAGO_MODULE_URL . 'index.php');
    exit;
}

$client = new OpenpayClient();

try {
    // Si no tenemos charge_id directo en la URL, buscarlo en BD mediante el order_id
    if (empty($charge_id) && !empty($order_id)) {
        global $conecction;
        if (isset($conecction) && $conecction && !$conecction->connect_error) {
            $stmt = $conecction->prepare("SELECT openpay_charge_id FROM `pagos_openpay` WHERE order_id = ? LIMIT 1");
            if ($stmt) {
                $stmt->bind_param('s', $order_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();
                $stmt->close();
                $charge_id = openpay_clean_string($row['openpay_charge_id'] ?? '', 60);
            }
        }
    }

    if (empty($charge_id)) {
        throw new Exception("No se encontró el identificador del cargo para verificar 3D Secure.");
    }

    // Consultar el estado actualizado del cargo en Openpay
    $charge = $client->getCharge($charge_id);
    $status = $charge['status'] ?? 'unknown';
    $charge_order_id = openpay_clean_order_id($charge['order_id'] ?? $order_id);
    $raw_json = json_encode($charge, JSON_UNESCAPED_UNICODE);

    global $conecction;
    if ($status === 'completed') {
        $auth_code        = openpay_clean_string($charge['authorization'] ?? '', 50);
        $tarjeta_tipo     = openpay_clean_string($charge['card']['type'] ?? '', 20);
        $tarjeta_marca    = openpay_clean_string($charge['card']['brand'] ?? '', 20);
        $tarjeta_ultimos4 = substr(preg_replace('/[^0-9]/', '', $charge['card']['card_number'] ?? ''), -4);
        $tarjeta_banco    = openpay_clean_string($charge['card']['bank_name'] ?? '', 100);

        if (isset($conecction) && $conecction && !$conecction->connect_error) {
            $stmt_up = $conecction->prepare(
                "UPDATE `pagos_openpay` SET 
                estado = 'completado', 
                auth_code = ?, 
                tarjeta_tipo = ?, 
                tarjeta_marca = ?, 
                tarjeta_ultimos4 = ?, 
                tarjeta_banco = ?, 
                raw_response = ? 
                WHERE order_id = ? OR openpay_charge_id = ?"
            );
            if ($stmt_up) {
                $stmt_up->bind_param(
                    'ssssssss', 
                    $auth_code, 
                    $tarjeta_tipo, 
                    $tarjeta_marca, 
                    $tarjeta_ultimos4, 
                    $tarjeta_banco, 
                    $raw_json, 
                    $charge_order_id, 
                    $charge_id
                );
                $stmt_up->execute();
                $stmt_up->close();
            }
        }

        header('Location: ' . PAGO_MODULE_URL . 'confirmacion.php?order_id=' . urlencode($charge_order_id));
        exit;
    } else {
        // Cargo no completado o rechazado tras 3DS
        $error_desc = openpay_clean_string($charge['error_message'] ?? 'La autenticación bancaria no fue completada exitosamente.', 300);

        if (isset($conecction) && $conecction && !$conecction->connect_error) {
            $stmt_fail = $conecction->prepare(
                "UPDATE `pagos_openpay` SET estado = 'fallido', raw_response = ? WHERE order_id = ? OR openpay_charge_id = ?"
            );
            if ($stmt_fail) {
                $stmt_fail->bind_param('sss', $raw_json, $charge_order_id, $charge_id);
                $stmt_fail->execute();
                $stmt_fail->close();
            }
        }

        header('Location: ' . PAGO_MODULE_URL . 'error.php?order_id=' . urlencode($charge_order_id) . '&msg=' . urlencode($error_desc));
        exit;
    }

} catch (\Throwable $t) {
    $safe_err = openpay_clean_string($t->getMessage(), 300);
    header('Location: ' . PAGO_MODULE_URL . 'error.php?order_id=' . urlencode($order_id) . '&msg=' . urlencode($safe_err));
    exit;
}

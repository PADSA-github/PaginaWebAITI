<?php
/**
 * ============================================================================
 * COMPROBANTE Y CONFIRMACIÓN DE PAGO EXITOSO (AI-TI)
 * Look & feel homogéneo con AI-TI. Blindado contra SQL Injection y XSS.
 * ============================================================================
 */

require_once __DIR__ . '/config.php';

$order_id = openpay_clean_order_id($_GET['order_id'] ?? '');

if (empty($order_id)) {
    header('Location: ' . PAGO_MODULE_URL . 'index.php');
    exit;
}

global $conecction;
$pago = null;

if (isset($conecction) && $conecction && !$conecction->connect_error) {
    $stmt = $conecction->prepare("SELECT * FROM `pagos_openpay` WHERE order_id = ? LIMIT 1");
    if ($stmt) {
        $stmt->bind_param('s', $order_id);
        $stmt->execute();
        $pago = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if (!$pago) {
    http_response_code(404);
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Comprobante no encontrado</title></head><body style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Comprobante de pago no encontrado</h2><p><a href='index.php'>Volver al portal de pagos</a></p></body></html>";
    exit;
}

$monto_formateado = number_format((float)$pago['monto'], 2);
$fecha_pago = date('d/m/Y H:i:s', strtotime($pago['updated_at'] ?: $pago['created_at']));
$metodo_str = ($pago['metodo'] === 'tarjeta') ? 'Tarjeta Bancaria' : 'Transferencia SPEI (STP)';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprobante de Pago &bull; AI-TI</title>
    <link rel="icon" href="../img/aiti.png" />
    
    <!-- Google Fonts idénticas a AI-TI -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Iconos -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <!-- Estilos en azules AI-TI -->
    <link rel="stylesheet" href="assets/css/pago.css">
</head>
<body class="pago-body">

    <!-- Navegación idéntica a AI-TI -->
    <nav class="pago-navbar no-print">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="<?= APP_ROOT_URL ?>" class="pago-brand">
                <img src="../img/aiti.png" alt="AI-TI Logo">
                <div class="pago-brand-text">
                    <span class="pago-brand-title">AI-TI</span>
                    <span class="pago-brand-subtitle">Pasarela de Pagos</span>
                </div>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-aiti-outline btn-sm text-white border-white">
                    <i class="bi bi-house me-1"></i> Portal AI-TI
                </a>
            </div>
        </div>
    </nav>

    <!-- Header Hero -->
    <header class="pago-hero-banner no-print">
        <div class="container text-center">
            <h1 class="pago-hero-title mb-1">Recibo Oficial de Pago</h1>
            <p class="pago-hero-desc mb-0">Transacción procesada y acreditada exitosamente</p>
        </div>
    </header>

    <!-- Comprobante Principal -->
    <div class="container mb-5" style="max-width: 720px;">
        
        <div class="pago-card p-4 p-md-5">
            
            <!-- Icono y Título de Éxito -->
            <div class="text-center mb-4">
                <div class="mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white shadow" 
                          style="width: 80px; height: 80px; background-color: var(--aiti-success); font-size: 2.5rem;">
                        <i class="bi bi-check-lg"></i>
                    </span>
                </div>
                <h3 class="fw-bold mb-1" style="color: var(--aiti-primary);">¡Pago Aprobado y Confirmado!</h3>
                <p class="text-muted small">Tu operación ha sido registrada satisfactoriamente en el sistema de AI-TI.</p>
                <div class="badge bg-light text-dark border px-3 py-2 fs-6 mt-1 font-monospace">
                    Folio: <strong style="color: var(--aiti-primary);"><?= htmlspecialchars($pago['order_id'], ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            </div>

            <!-- Recuadro del Monto en azul y verde suave -->
            <div class="text-center py-3 mb-4 rounded-3 border" style="background-color: #f0fdf4; border-color: #bbf7d0 !important;">
                <div class="text-muted small text-uppercase fw-bold">Monto Total Acreditado</div>
                <div class="display-6 fw-bold text-success my-1">
                    $<?= $monto_formateado ?> <span class="fs-4 text-muted fw-normal"><?= htmlspecialchars($pago['moneda'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php if (!empty($pago['auth_code'])): ?>
                    <div class="small text-muted mt-1 font-monospace">
                        Autorización Bancaria: <strong><?= htmlspecialchars($pago['auth_code'], ENT_QUOTES, 'UTF-8') ?></strong>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Desglose de la Transacción -->
            <h6 class="fw-bold border-bottom pb-2 mb-3" style="color: var(--aiti-primary);">
                <i class="bi bi-file-earmark-text me-2" style="color: var(--aiti-accent);"></i> Detalles de la Transacción
            </h6>

            <div class="table-responsive mb-4">
                <table class="table table-borderless table-sm">
                    <tbody>
                        <tr>
                            <td class="text-muted" style="width: 40%;">Concepto:</td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($pago['concepto'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Fecha y Hora:</td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($fecha_pago, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Método de Pago:</td>
                            <td class="fw-semibold text-dark">
                                <?= htmlspecialchars($metodo_str, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($pago['metodo'] === 'tarjeta' && !empty($pago['tarjeta_ultimos4'])): ?>
                                    <div class="small text-muted">
                                        <?= htmlspecialchars(strtoupper($pago['tarjeta_marca'] ?? 'Tarjeta'), ENT_QUOTES, 'UTF-8') ?> &bull; Terminación: <strong>•••• <?= htmlspecialchars($pago['tarjeta_ultimos4'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        <?php if (!empty($pago['tarjeta_banco'])): ?> (<?= htmlspecialchars($pago['tarjeta_banco'], ENT_QUOTES, 'UTF-8') ?>)<?php endif; ?>
                                    </div>
                                <?php elseif ($pago['metodo'] === 'spei' && !empty($pago['spei_clabe'])): ?>
                                    <div class="small text-muted font-monospace">
                                        CLABE STP: <strong><?= htmlspecialchars($pago['spei_clabe'], ENT_QUOTES, 'UTF-8') ?></strong>
                                    </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <tr>
                            <td class="text-muted">Nombre del Cliente:</td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($pago['cliente_nombre'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Correo Electrónico:</td>
                            <td class="fw-semibold text-dark"><?= htmlspecialchars($pago['cliente_email'], ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <?php if (!empty($pago['openpay_charge_id'])): ?>
                            <tr>
                                <td class="text-muted">ID Transacción Openpay:</td>
                                <td class="fw-semibold text-muted small font-monospace"><?= htmlspecialchars($pago['openpay_charge_id'], ENT_QUOTES, 'UTF-8') ?></td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Botones de Acción -->
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top no-print">
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-house-door me-1"></i> Volver al Portal AI-TI
                </a>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-aiti-outline btn-print" onclick="window.print();">
                        <i class="bi bi-printer-fill me-1"></i> Imprimir Recibo
                    </button>
                    <a href="index.php" class="btn btn-aiti">
                        <i class="bi bi-credit-card me-1"></i> Realizar Otro Pago
                    </a>
                </div>
            </div>

        </div>

        <div class="text-center text-muted small mt-4 no-print">
            &copy; <?= date('Y') ?> AI-TI (Aplicaciones Integrales en TI) &bull; Pasarela respaldada por Openpay BBVA.
        </div>

    </div>

    <!-- Scripts -->
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

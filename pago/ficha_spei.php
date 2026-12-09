<?php
/**
 * ============================================================================
 * FICHA DE PAGO SPEI INTERACTIVA E IMPRIMIBLE (AI-TI)
 * Look & feel homogéneo con AI-TI. Blindado contra SQL Injection y XSS.
 * ============================================================================
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/OpenpayClient.php';

// Validar y sanitizar folio de orden estrictamente (Anti-SQLi)
$order_id = openpay_clean_order_id($_GET['order_id'] ?? '');

if (empty($order_id)) {
    header('Location: ' . PAGO_MODULE_URL . 'index.php');
    exit;
}

// Consultar los datos de la orden en MySQL usando Sentencia Preparada (Anti-SQLi)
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
    echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Orden no encontrada</title></head><body style='font-family:sans-serif; text-align:center; padding:50px;'><h2>Folio de orden no encontrado</h2><p><a href='index.php'>Volver al portal de pagos</a></p></body></html>";
    exit;
}

// Si ya fue completado, redirigir a confirmación
if ($pago['estado'] === 'completado') {
    header('Location: ' . PAGO_MODULE_URL . 'confirmacion.php?order_id=' . urlencode($order_id));
    exit;
}

$monto_formateado = number_format((float)$pago['monto'], 2);
$fecha_limite = $pago['spei_fecha_limite'] ? date('d/m/Y H:i', strtotime($pago['spei_fecha_limite'])) : '48 horas';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ficha de Pago SPEI &bull; AI-TI</title>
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
            <h1 class="pago-hero-title mb-1">Ficha de Pago por Transferencia SPEI</h1>
            <p class="pago-hero-desc mb-0">Realiza tu transferencia desde la aplicación de cualquier banco en México</p>
        </div>
    </header>

    <!-- Contenido Principal -->
    <div class="container mb-5" style="max-width: 820px;">
        
        <!-- Ficha SPEI Principal -->
        <div class="spei-card shadow-sm mb-4">
            
            <div class="spei-header d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <span class="badge text-uppercase px-3 py-2 fw-bold text-white shadow-sm" style="background-color: var(--aiti-primary) !important;">
                        <i class="bi bi-bank2 me-1"></i> SPEI Interbancario
                    </span>
                    <span class="ms-2 text-muted small">Folio: <strong class="text-dark font-monospace"><?= htmlspecialchars($pago['order_id'], ENT_QUOTES, 'UTF-8') ?></strong></span>
                </div>
                <div>
                    <div class="live-status-pill shadow-sm" id="statusPill">
                        <span class="live-status-dot"></span>
                        <span id="statusText">Esperando Transferencia...</span>
                    </div>
                </div>
            </div>

            <div class="p-4 p-md-5">
                
                <!-- Monto Destacado -->
                <div class="text-center py-3 mb-4 rounded-3 border" style="background-color: var(--aiti-cyan-subtle); border-color: #bae6fd !important;">
                    <div class="text-muted small text-uppercase fw-bold">Monto Exacto a Transferir</div>
                    <div class="display-6 fw-bold my-1" style="color: var(--aiti-primary);">
                        $<?= $monto_formateado ?> <span class="fs-4 text-muted fw-normal"><?= htmlspecialchars($pago['moneda'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>
                    <button class="btn btn-copy mt-2" data-copy="<?= htmlspecialchars($pago['monto'], ENT_QUOTES, 'UTF-8') ?>">
                        <i class="bi bi-clipboard me-1"></i> Copiar Monto
                    </button>
                    <div class="small text-danger fw-semibold mt-2">
                        <i class="bi bi-exclamation-triangle-fill me-1"></i> Transfiere exactamente este monto para que tu pago se acredite automáticamente.
                    </div>
                </div>

                <!-- Tabla de Datos Bancarios -->
                <h5 class="fw-bold mb-3" style="color: var(--aiti-primary);">
                    <i class="bi bi-credit-card-2-front me-2" style="color: var(--aiti-accent);"></i> Datos para Realizar la Transferencia
                </h5>

                <div class="table-responsive mb-4">
                    <table class="spei-data-table">
                        <tbody>
                            <tr>
                                <td class="spei-label">CLABE Interbancaria:</td>
                                <td class="spei-value">
                                    <div class="d-flex flex-wrap align-items-center gap-2">
                                        <div class="spei-clabe-box" id="clabeBox">
                                            <?= htmlspecialchars($pago['spei_clabe'] ?? 'Pendiente', ENT_QUOTES, 'UTF-8') ?>
                                        </div>
                                        <?php if (!empty($pago['spei_clabe'])): ?>
                                            <button class="btn btn-copy" data-copy="<?= htmlspecialchars($pago['spei_clabe'], ENT_QUOTES, 'UTF-8') ?>">
                                                <i class="bi bi-clipboard me-1"></i> Copiar CLABE
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td class="spei-label">Banco Destino:</td>
                                <td class="spei-value">
                                    <strong>STP</strong> <span class="badge text-secondary border ms-1" style="background-color: var(--aiti-cyan-light); color: #0369a1 !important;">Sistema de Transferencias y Pagos</span>
                                </td>
                            </tr>
                            <tr>
                                <td class="spei-label">Beneficiario:</td>
                                <td class="spei-value">
                                    <strong>AI-TI</strong> (Aplicaciones Integrales en TI) / Openpay
                                </td>
                            </tr>
                            <tr>
                                <td class="spei-label">Concepto de Pago:</td>
                                <td class="spei-value">
                                    <?= htmlspecialchars($pago['concepto'], ENT_QUOTES, 'UTF-8') ?>
                                    <?php if (!empty($pago['spei_referencia'])): ?>
                                        <div class="small text-muted mt-1">
                                            Referencia: <strong><?= htmlspecialchars($pago['spei_referencia'], ENT_QUOTES, 'UTF-8') ?></strong>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="spei-label">Fecha y Hora Límite:</td>
                                <td class="spei-value text-danger">
                                    <i class="bi bi-clock-history me-1"></i> <?= htmlspecialchars($fecha_limite, ENT_QUOTES, 'UTF-8') ?> hrs
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Guía Paso a Paso -->
                <div class="spei-steps mb-4">
                    <h6 class="fw-bold mb-3" style="color: var(--aiti-primary);">
                        <i class="bi bi-phone-fill me-2" style="color: var(--aiti-accent);"></i> ¿Cómo realizar la transferencia desde tu banca móvil?
                    </h6>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <span class="spei-step-num">1</span>
                                <div class="small">
                                    <strong>Abre tu App Bancaria</strong><br>
                                    Entra a tu aplicación móvil (BBVA, Banorte, Santander, Citibanamex, Nu, etc.) y elige <strong>Transferir</strong>.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <span class="spei-step-num">2</span>
                                <div class="small">
                                    <strong>Registra la CLABE</strong><br>
                                    Escribe la <strong>CLABE de 18 dígitos</strong> de arriba y selecciona <strong>STP</strong> como banco destino.
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex align-items-start">
                                <span class="spei-step-num">3</span>
                                <div class="small">
                                    <strong>Transfiere y Confirma</strong><br>
                                    Ingresa el monto exacto de <strong>$<?= $monto_formateado ?> MXN</strong> y confirma la operación.
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 pt-3 border-top no-print">
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i> Generar Otra Orden
                    </a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-aiti-outline btn-print" onclick="window.print();">
                            <i class="bi bi-printer-fill me-1"></i> Imprimir Ficha
                        </button>
                        <a href="<?= APP_ROOT_URL ?>" class="btn btn-aiti">
                            <i class="bi bi-house-door-fill me-1"></i> Ir al Portal AI-TI
                        </a>
                    </div>
                </div>

            </div>
        </div>

        <!-- Banner de Ayuda -->
        <div class="text-center text-muted small no-print">
            ¿Tienes dudas con tu pago? Contáctanos a <a href="mailto:reclutamiento@ai-ti.com.mx" class="text-decoration-none fw-bold" style="color: var(--aiti-accent);">reclutamiento@ai-ti.com.mx</a> o visita <a href="<?= APP_ROOT_URL ?>" class="text-decoration-none fw-bold" style="color: var(--aiti-primary);">www.ai-ti.com.mx</a>.
        </div>

    </div>

    <!-- Scripts -->
    <script src="../js/bootstrap.min.js"></script>
    <script src="assets/js/pago.js"></script>

    <!-- Verificación en Vivo de Pago Acreditado (Polling) -->
    <script>
        const orderId = "<?= htmlspecialchars($pago['order_id'], ENT_QUOTES, 'UTF-8') ?>";
        const pollInterval = setInterval(() => {
            fetch(`consultar_estado.php?order_id=${encodeURIComponent(orderId)}`)
                .then(r => r.json())
                .then(data => {
                    if (data.status === 'completado') {
                        clearInterval(pollInterval);
                        const pill = document.getElementById('statusPill');
                        if (pill) {
                            pill.className = 'live-status-pill bg-success text-white border-0';
                            pill.innerHTML = '<i class="bi bi-check-circle-fill me-1"></i> ¡Pago Acreditado!';
                        }
                        setTimeout(() => {
                            window.location.href = `confirmacion.php?order_id=${encodeURIComponent(orderId)}`;
                        }, 1200);
                    }
                })
                .catch(e => console.log('Polling status...', e));
        }, 5000);
    </script>
</body>
</html>

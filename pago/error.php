<?php
/**
 * ============================================================================
 * PÁGINA DE ERROR Y REINTENTO DE PAGO (AI-TI)
 * ============================================================================
 * Muestra el motivo del rechazo de la transacción y permite reintentar o
 * elegir un método de pago alternativo (SPEI / otra tarjeta).
 */

require_once __DIR__ . '/config.php';

// Limpieza y sanitización estricta de parámetros GET contra XSS / Inyecciones
$order_id = openpay_clean_order_id($_GET['order_id'] ?? '');
$raw_msg  = openpay_clean_string($_GET['msg'] ?? '', 300);

$error_display = $raw_msg ?: 'La transacción no pudo ser autorizada por el banco emisor o la pasarela de pagos.';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Transacción No Autorizada &bull; AI-TI Pagos</title>
    <link rel="icon" href="../img/aiti.png" />
    
    <!-- CSS & Fuentes de Google (Montserrat) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Bootstrap & Íconos -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/pago.css">
</head>
<body class="pago-body d-flex flex-column min-vh-100">

    <!-- Navbar Corporativo AI-TI -->
    <nav class="navbar navbar-expand-lg navbar-aiti py-2">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center" href="<?= APP_ROOT_URL ?>">
                <svg width="40" height="40" viewBox="0 0 40 40" fill="none" xmlns="http://www.w3.org/2000/svg" class="me-2 flex-shrink-0">
                    <rect width="40" height="40" rx="8" fill="#073E63"/>
                    <path d="M12 28L18 12H22L28 28H24L22.5 24H17.5L16 28H12ZM18.5 21H21.5L20 16.5L18.5 21Z" fill="#289CC7"/>
                    <circle cx="29" cy="13" r="3" fill="#289CC7"/>
                </svg>
                <div class="d-flex flex-column">
                    <span class="fs-5 fw-bold text-white lh-1">AI-TI</span>
                    <span class="text-white-50" style="font-size: 0.65rem; letter-spacing: 0.5px;">SOLUCIONES EN TI</span>
                </div>
            </a>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-white small d-none d-md-inline opacity-75">
                    <i class="bi bi-shield-check text-info me-1"></i> Portal Seguro de Pagos
                </span>
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                    <i class="bi bi-arrow-left me-1"></i> Sitio Web
                </a>
            </div>
        </div>
    </nav>

    <!-- Header Corporativo -->
    <header class="pago-header">
        <div class="container text-center">
            <span class="badge px-3 py-2 rounded-pill text-uppercase mb-3" style="background-color: rgba(239, 68, 68, 0.25); color: #fca5a5; font-size: 0.75rem; letter-spacing: 1px; border: 1px solid rgba(239, 68, 68, 0.4);">
                <i class="bi bi-x-circle-fill me-1"></i> Transacción No Completada
            </span>
            <h1 class="h2 text-white fw-bold mb-2">Aviso de Cobro No Autorizado</h1>
            <p class="text-white-50 mb-0" style="max-width: 620px; margin: 0 auto; font-size: 0.95rem;">
                El banco emisor o la pasarela de pagos no autorizó la operación. Por favor revisa los detalles a continuación.
            </p>
        </div>
    </header>

    <!-- Contenido Principal -->
    <main class="container mb-5 flex-grow-1" style="max-width: 680px;">
        <div class="pago-card p-4 p-md-5 text-center">
            
            <div class="mb-4">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle text-white shadow-sm" 
                      style="width: 82px; height: 82px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); font-size: 2.5rem;">
                    <i class="bi bi-x-lg"></i>
                </span>
            </div>

            <h3 class="fw-bold text-dark mb-2">No fue posible completar tu pago</h3>

            <?php if (!empty($order_id)): ?>
                <div class="badge bg-light text-muted border px-3 py-2 small mb-3">
                    Folio de referencia: <strong class="text-dark font-monospace"><?= htmlspecialchars($order_id, ENT_QUOTES, 'UTF-8') ?></strong>
                </div>
            <?php endif; ?>

            <!-- Mensaje de Rechazo -->
            <div class="alert alert-danger text-start d-flex align-items-start my-4 border" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-4 me-3 mt-1 flex-shrink-0 text-danger"></i>
                <div>
                    <strong class="d-block mb-1">Motivo informado por la institución:</strong>
                    <span class="text-secondary"><?= htmlspecialchars($error_display, ENT_QUOTES, 'UTF-8') ?></span>
                </div>
            </div>

            <!-- Sugerencias de Solución -->
            <div class="text-start p-3 rounded-3 border small mb-4" style="background-color: var(--aiti-cyan-subtle); border-color: #bae6fd !important;">
                <strong style="color: var(--aiti-primary);"><i class="bi bi-lightbulb me-1" style="color: var(--aiti-accent);"></i> ¿Qué puedes hacer para solucionarlo?</strong>
                <ul class="mb-0 ps-3 mt-2 text-secondary">
                    <li>Verifica que el número de tarjeta, la fecha de vencimiento y el CVV no contengan errores.</li>
                    <li>Comprueba que tu tarjeta cuente con saldo suficiente y tenga habilitadas las compras en línea.</li>
                    <li>Si tu tarjeta utiliza <strong>3D Secure</strong>, asegúrate de haber confirmado la notificación en la aplicación móvil de tu banco.</li>
                    <li>Puedes utilizar la opción de <strong>Transferencia SPEI</strong> (CLABE interbancaria) para pagar directamente desde tu app bancaria sin usar tarjeta de crédito/débito.</li>
                </ul>
            </div>

            <!-- Botones de Acción -->
            <div class="d-flex flex-wrap justify-content-center gap-3">
                <a href="index.php" class="btn btn-aiti px-4 py-2">
                    <i class="bi bi-arrow-repeat me-1"></i> Intentar Nuevamente
                </a>
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-outline-secondary px-4 py-2">
                    <i class="bi bi-house me-1"></i> Volver al Portal AI-TI
                </a>
            </div>

        </div>
    </main>

    <!-- Footer AI-TI -->
    <footer class="footer text-center py-4 text-white mt-auto" style="background-color: var(--aiti-primary);">
        <div class="container">
            <p class="mb-1">&copy; <?= date('Y') ?> AI-TI (Aplicaciones Integrales en TI). Todos los derechos reservados.</p>
            <p class="mb-0 text-white-50" style="font-size: 0.75rem;">
                Plataforma de cobros protegida con cifrado SSL 256-Bit y certificación de seguridad bancaria PCI-DSS.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

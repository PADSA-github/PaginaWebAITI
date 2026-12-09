<?php
/**
 * ============================================================================
 * PORTAL DE PAGOS EN LÍNEA AI-TI (OPENPAY: TARJETA + SPEI)
 * Look & Feel homogéneo con los tonos azules y estilo corporativo de AI-TI.
 * Blindado contra SQL Injection, XSS, SSRF y manipulación de datos.
 * ============================================================================
 */

require_once __DIR__ . '/config.php';

// Sanitización estricta de parámetros GET iniciales
$monto_param = openpay_clean_amount($_GET['monto'] ?? 1500.00);
if ($monto_param === false) $monto_param = 1500.00;

$concepto_param = openpay_clean_string($_GET['concepto'] ?? 'Servicios de Consultoría y Desarrollo TI', 150);
$cliente_nombre_param = openpay_clean_string($_GET['nombre'] ?? '', 80);
$cliente_apellido_param = openpay_clean_string($_GET['apellido'] ?? '', 80);
$cliente_email_param = openpay_clean_email($_GET['email'] ?? '');
if ($cliente_email_param === false) $cliente_email_param = '';
$cliente_telefono_param = openpay_clean_phone($_GET['telefono'] ?? '');

$csrf_token = openpay_generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pasarela de Pagos Segura &bull; AI-TI</title>
    <link rel="icon" href="../img/aiti.png" />

    <!-- Google Fonts idénticas a AI-TI -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&family=Poppins:wght@400;600;700&display=swap" rel="stylesheet">

    <!-- Bootstrap 5 & Iconos -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    
    <!-- Estilos del Módulo de Pagos (Azules AI-TI) -->
    <link rel="stylesheet" href="assets/css/pago.css">

    <!-- Librerías Oficiales de Openpay (Tokenización y Antifraude) -->
    <script type="text/javascript" src="https://resources.openpay.mx/lib/openpay-js/1.2.38/openpay.v1.min.js"></script>
    <script type="text/javascript" src="https://resources.openpay.mx/lib/openpay-data-js/1.2.38/openpay-data.v1.min.js"></script>

    <!-- Parámetros de Configuración Frontend -->
    <script type="text/javascript">
        window.OPENPAY_CONFIG = {
            merchant_id: "<?= htmlspecialchars(OPENPAY_MERCHANT_ID, ENT_QUOTES, 'UTF-8') ?>",
            public_key: "<?= htmlspecialchars(OPENPAY_PUBLIC_KEY, ENT_QUOTES, 'UTF-8') ?>",
            sandbox_mode: <?= OPENPAY_IS_PRODUCTION ? 'false' : 'true' ?>
        };
    </script>
</head>
<body class="pago-body">

    <!-- Barra de Navegación idéntica a AI-TI -->
    <nav class="pago-navbar">
        <div class="container d-flex flex-wrap justify-content-between align-items-center gap-3">
            <a href="<?= APP_ROOT_URL ?>" class="pago-brand">
                <img src="../img/aiti.png" alt="AI-TI Logo">
                <div class="pago-brand-text">
                    <span class="pago-brand-title">AI-TI</span>
                    <span class="pago-brand-subtitle">Pasarela de Pagos</span>
                </div>
            </a>
            <div class="d-flex align-items-center gap-3">
                <a href="<?= APP_ROOT_URL ?>conocenos.php" class="pago-nav-link d-none d-md-inline-block">Conoce AI-TI</a>
                <a href="<?= APP_ROOT_URL ?>soluciones.php" class="pago-nav-link d-none d-md-inline-block">Soluciones</a>
                <a href="<?= APP_ROOT_URL ?>examen/" class="pago-nav-link d-none d-md-inline-block">Evaluación Técnica</a>
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-aiti-outline btn-sm ms-2 text-white border-white">
                    <i class="bi bi-house me-1"></i> Portal AI-TI
                </a>
            </div>
        </div>
    </nav>

    <!-- Hero Header en tonos azules de AI-TI -->
    <header class="pago-hero-banner">
        <div class="container">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <h1 class="pago-hero-title mb-1">Pasarela de Pagos Segura</h1>
                    <p class="pago-hero-desc mb-0">Aplicaciones Integrales en TI &bull; Cobro con Tarjeta y Transferencia SPEI</p>
                </div>
                <div>
                    <?php if (!OPENPAY_IS_PRODUCTION): ?>
                        <span class="badge bg-warning text-dark px-3 py-2 fw-bold shadow-sm">
                            <i class="bi bi-cone-striped me-1"></i> Modo Sandbox (Pruebas)
                        </span>
                    <?php else: ?>
                        <span class="badge bg-success text-white px-3 py-2 fw-bold shadow-sm">
                            <i class="bi bi-shield-check me-1"></i> Conexión Segura SSL
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </header>

    <!-- Contenedor Principal de Cobro -->
    <main class="container mb-5">
        <div class="row g-4">
            
            <!-- Columna Izquierda: Formularios de Pago -->
            <div class="col-lg-8">
                <div class="pago-card">
                    
                    <!-- Pestañas de Selección de Método -->
                    <ul class="nav nav-pago" id="paymentTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="tab-tarjeta" data-bs-toggle="tab" data-bs-target="#panel-tarjeta" type="button" role="tab" aria-controls="panel-tarjeta" aria-selected="true">
                                <i class="bi bi-credit-card-2-front-fill fs-5" style="color: var(--aiti-accent);"></i>
                                <span>Tarjeta Bancaria</span>
                                <span class="badge-method">Débito / Crédito</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="tab-spei" data-bs-toggle="tab" data-bs-target="#panel-spei" type="button" role="tab" aria-controls="panel-spei" aria-selected="false">
                                <i class="bi bi-bank2 fs-5" style="color: var(--aiti-accent);"></i>
                                <span>Transferencia SPEI</span>
                                <span class="badge-method">CLABE STP</span>
                            </button>
                        </li>
                    </ul>

                    <div class="p-4 p-md-5">
                        
                        <div class="tab-content" id="paymentTabsContent">
                            
                            <!-- ============================================== -->
                            <!-- PANEL 1: PAGO CON TARJETA                     -->
                            <!-- ============================================== -->
                            <div class="tab-pane fade show active" id="panel-tarjeta" role="tabpanel" aria-labelledby="tab-tarjeta">
                                
                                <form id="formTarjeta" novalidate autocomplete="off">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="device_session_id" id="device_session_id">
                                    <input type="hidden" name="monto" id="tarjeta_monto" value="<?= $monto_param ?>">
                                    <input type="hidden" name="concepto" id="tarjeta_concepto" value="<?= htmlspecialchars($concepto_param, ENT_QUOTES, 'UTF-8') ?>">

                                    <!-- Tarjeta Virtual Interactiva en Azul AI-TI -->
                                    <div class="credit-card-preview mx-auto" style="max-width: 420px;">
                                        <div class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="card-chip"></div>
                                            <div id="previewCardBrand" class="card-brand-logo">
                                                <i class="bi bi-credit-card"></i>
                                            </div>
                                        </div>
                                        <div class="card-number-display" id="previewCardNumber">•••• •••• •••• ••••</div>
                                        <div class="d-flex justify-content-between align-items-end">
                                            <div>
                                                <div class="small opacity-75" style="font-size: 0.65rem;">TITULAR DE LA TARJETA</div>
                                                <div class="card-holder-display" id="previewCardHolder">
                                                    <?= htmlspecialchars(strtoupper(trim($cliente_nombre_param . ' ' . $cliente_apellido_param)) ?: 'NOMBRE DEL TITULAR', ENT_QUOTES, 'UTF-8') ?>
                                                </div>
                                            </div>
                                            <div class="text-end">
                                                <div class="small opacity-75" style="font-size: 0.65rem;">VENCE</div>
                                                <div class="card-expiry-display" id="previewCardExpiry">MM/AA</div>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Datos del Pagador / Facturación -->
                                    <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--aiti-primary);">
                                        <i class="bi bi-person-circle me-2" style="color: var(--aiti-accent);"></i> Datos del Titular / Facturación
                                    </h6>

                                    <div class="row g-3 mb-4">
                                        <div class="col-md-6">
                                            <label for="nombre" class="form-label small fw-bold text-secondary">Nombre(s) *</label>
                                            <input type="text" class="form-control" id="nombre" name="nombre" maxlength="80"
                                                   value="<?= htmlspecialchars($cliente_nombre_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Juan Carlos" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="apellido" class="form-label small fw-bold text-secondary">Apellidos *</label>
                                            <input type="text" class="form-control" id="apellido" name="apellido" maxlength="80"
                                                   value="<?= htmlspecialchars($cliente_apellido_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Pérez Gómez" required>
                                        </div>
                                        <div class="col-md-7">
                                            <label for="email" class="form-label small fw-bold text-secondary">Correo Electrónico *</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                                <input type="email" class="form-control" id="email" name="email" maxlength="100"
                                                       value="<?= htmlspecialchars($cliente_email_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="correo@ejemplo.com" required>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="telefono" class="form-label small fw-bold text-secondary">Teléfono (10 dígitos)</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                                                <input type="tel" class="form-control" id="telefono" name="telefono" 
                                                       inputmode="numeric" pattern="[0-9]*" maxlength="10"
                                                       value="<?= htmlspecialchars($cliente_telefono_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="5512345678">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Datos de la Tarjeta (Campos estrictamente numéricos bloqueados a letras) -->
                                    <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--aiti-primary);">
                                        <i class="bi bi-credit-card-fill me-2" style="color: var(--aiti-accent);"></i> Información de la Tarjeta
                                    </h6>

                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label for="holder_name" class="form-label small fw-bold text-secondary">Nombre en la tarjeta *</label>
                                            <input type="text" class="form-control text-uppercase" id="holder_name" maxlength="80"
                                                   placeholder="JUAN C PEREZ GOMEZ" autocomplete="cc-name" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="card_number" class="form-label small fw-bold text-secondary">Número de Tarjeta (Solo Números) *</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-credit-card"></i></span>
                                                <input type="text" class="form-control font-monospace" id="card_number" 
                                                       inputmode="numeric" pattern="[0-9 ]*" maxlength="19" 
                                                       placeholder="4152 3130 0000 0000" autocomplete="cc-number" required>
                                            </div>
                                            <div class="form-text small text-muted">Aceptamos Visa, Mastercard, American Express y Carnet. Letras deshabilitadas.</div>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="card_expiry" class="form-label small fw-bold text-secondary">Vencimiento (MM / AA) *</label>
                                            <input type="text" class="form-control font-monospace text-center" id="card_expiry" 
                                                   inputmode="numeric" pattern="[0-9\/ ]*" maxlength="7" 
                                                   placeholder="MM / AA" autocomplete="cc-exp" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="cvv2" class="form-label small fw-bold text-secondary">
                                                Código de Seguridad (CVV) *
                                                <i class="bi bi-question-circle text-muted" data-bs-toggle="tooltip" title="3 dígitos al reverso (4 al frente para AMEX)"></i>
                                            </label>
                                            <div class="input-group">
                                                <input type="password" class="form-control font-monospace text-center" id="cvv2" 
                                                       inputmode="numeric" pattern="[0-9]*" maxlength="4" 
                                                       placeholder="123" autocomplete="cc-csc" required>
                                                <span class="input-group-text bg-light"><i class="bi bi-shield-lock"></i></span>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Alerta dinámica -->
                                    <div id="alertTarjeta" class="d-none"></div>

                                    <!-- Botón de Pago AI-TI -->
                                    <div class="mt-4 pt-2">
                                        <button type="submit" class="btn btn-aiti w-100 py-3 fs-5" id="btnSubmitTarjeta">
                                            <i class="bi bi-lock-fill me-2"></i> Pagar $<span class="span-monto-total"><?= number_format($monto_param, 2) ?></span> MXN
                                        </button>
                                    </div>

                                </form>
                            </div>

                            <!-- ============================================== -->
                            <!-- PANEL 2: PAGO CON SPEI                        -->
                            <!-- ============================================== -->
                            <div class="tab-pane fade" id="panel-spei" role="tabpanel" aria-labelledby="tab-spei">
                                
                                <form id="formSpei" novalidate autocomplete="off">
                                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                                    <input type="hidden" name="monto" id="spei_monto" value="<?= $monto_param ?>">
                                    <input type="hidden" name="concepto" id="spei_concepto" value="<?= htmlspecialchars($concepto_param, ENT_QUOTES, 'UTF-8') ?>">

                                    <div class="alert d-flex align-items-center mb-4 border" style="background-color: var(--aiti-cyan-subtle); border-color: #bae6fd !important;">
                                        <i class="bi bi-info-circle-fill fs-3 me-3 flex-shrink-0" style="color: var(--aiti-primary);"></i>
                                        <div class="small text-secondary">
                                            <strong class="text-dark">¿Cómo funciona la transferencia SPEI?</strong><br>
                                            Al dar clic en generar se creará una <strong>CLABE interbancaria única STP de 18 dígitos</strong>. Podrás transferir desde la aplicación móvil de cualquier banco (BBVA, Banorte, Santander, Citibanamex, Nu, etc.) y tu pago se acreditará de forma automática en pocos minutos sin comisiones.
                                        </div>
                                    </div>

                                    <!-- Datos del Cliente para SPEI -->
                                    <h6 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--aiti-primary);">
                                        <i class="bi bi-person-lines-fill me-2" style="color: var(--aiti-accent);"></i> Datos para Registrar la Ficha SPEI
                                    </h6>

                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="spei_nombre" class="form-label small fw-bold text-secondary">Nombre(s) *</label>
                                            <input type="text" class="form-control" id="spei_nombre" name="nombre" maxlength="80"
                                                   value="<?= htmlspecialchars($cliente_nombre_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Juan Carlos" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="spei_apellido" class="form-label small fw-bold text-secondary">Apellidos *</label>
                                            <input type="text" class="form-control" id="spei_apellido" name="apellido" maxlength="80"
                                                   value="<?= htmlspecialchars($cliente_apellido_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="Ej. Pérez Gómez" required>
                                        </div>
                                        <div class="col-md-7">
                                            <label for="spei_email" class="form-label small fw-bold text-secondary">Correo Electrónico (para recibir la ficha) *</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-envelope"></i></span>
                                                <input type="email" class="form-control" id="spei_email" name="email" maxlength="100"
                                                       value="<?= htmlspecialchars($cliente_email_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="correo@ejemplo.com" required>
                                            </div>
                                        </div>
                                        <div class="col-md-5">
                                            <label for="spei_telefono" class="form-label small fw-bold text-secondary">Teléfono (10 dígitos)</label>
                                            <div class="input-group">
                                                <span class="input-group-text bg-light"><i class="bi bi-telephone"></i></span>
                                                <input type="tel" class="form-control" id="spei_telefono" name="telefono" 
                                                       inputmode="numeric" pattern="[0-9]*" maxlength="10"
                                                       value="<?= htmlspecialchars($cliente_telefono_param, ENT_QUOTES, 'UTF-8') ?>" placeholder="5512345678">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Alerta dinámica de SPEI -->
                                    <div id="alertSpei" class="d-none"></div>

                                    <!-- Botón de Generar SPEI AI-TI -->
                                    <div class="mt-4 pt-2">
                                        <button type="submit" class="btn btn-aiti w-100 py-3 fs-5" id="btnSubmitSpei">
                                            <i class="bi bi-qr-code me-2"></i> Generar Ficha SPEI ($<span class="span-monto-total"><?= number_format($monto_param, 2) ?></span> MXN)
                                        </button>
                                    </div>

                                </form>
                            </div>

                        </div>

                        <!-- Badges de Seguridad Inferiores -->
                        <div class="d-flex flex-wrap justify-content-center align-items-center gap-4 mt-4 pt-4 border-top">
                            <div class="security-badge-item">
                                <i class="bi bi-shield-check"></i>
                                <span>Cifrado SSL 256-Bit</span>
                            </div>
                            <div class="security-badge-item">
                                <i class="bi bi-patch-check"></i>
                                <span>Certificación PCI-DSS</span>
                            </div>
                            <div class="security-badge-item">
                                <i class="bi bi-lock"></i>
                                <span>Autenticación 3D Secure</span>
                            </div>
                            <div class="security-badge-item">
                                <i class="bi bi-bank"></i>
                                <span>Respaldado por Openpay BBVA</span>
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Columna Derecha: Resumen de la Orden -->
            <div class="col-lg-4">
                <div class="pago-card p-4 sticky-top" style="top: 2rem;">
                    
                    <h5 class="fw-bold mb-3 border-bottom pb-2" style="color: var(--aiti-primary);">
                        <i class="bi bi-receipt me-2" style="color: var(--aiti-accent);"></i> Resumen de Pago
                    </h5>

                    <!-- Selector / Personalizador de Concepto y Monto -->
                    <div class="mb-3">
                        <label for="input_concepto" class="form-label small fw-bold text-muted">Concepto del Servicio:</label>
                        <input type="text" class="form-control form-control-sm" id="input_concepto" maxlength="150"
                               value="<?= htmlspecialchars($concepto_param, ENT_QUOTES, 'UTF-8') ?>">
                    </div>

                    <div class="mb-4">
                        <label for="input_monto" class="form-label small fw-bold text-muted">Monto a Pagar (MXN) [Solo Números]:</label>
                        <div class="input-group input-group-sm">
                            <span class="input-group-text">$</span>
                            <input type="text" inputmode="decimal" class="form-control fw-bold font-monospace" id="input_monto" 
                                   value="<?= number_format($monto_param, 2, '.', '') ?>" maxlength="10">
                            <span class="input-group-text">MXN</span>
                        </div>
                    </div>

                    <div class="resumen-box mb-4">
                        <div class="d-flex justify-content-between text-muted small mb-2">
                            <span>Subtotal:</span>
                            <span id="resumenSubtotal">$<?= number_format($monto_param / 1.16, 2) ?></span>
                        </div>
                        <div class="d-flex justify-content-between text-muted small mb-2">
                            <span>IVA (16% Trasladado):</span>
                            <span id="resumenIva">$<?= number_format($monto_param - ($monto_param / 1.16), 2) ?></span>
                        </div>
                        <hr class="my-2 border-secondary opacity-25">
                        <div class="d-flex justify-content-between align-items-baseline">
                            <span class="fw-bold" style="color: var(--aiti-primary);">Total:</span>
                            <div class="resumen-total">
                                $<span id="resumenTotal"><?= number_format($monto_param, 2) ?></span>
                                <span class="fs-6 text-muted fw-normal">MXN</span>
                            </div>
                        </div>
                    </div>

                    <!-- Presets Rápidos en gama AI-TI -->
                    <div class="mb-3">
                        <div class="small fw-bold text-muted mb-2">Servicios Frecuentes AI-TI:</div>
                        <div class="d-flex flex-column gap-2">
                            <button type="button" class="btn btn-preset btn-sm text-start py-2" 
                                    data-monto="1500.00" data-concepto="Evaluación Técnica Especializada">
                                <div class="d-flex justify-content-between">
                                    <span>Evaluación Técnica</span>
                                    <strong>$1,500.00</strong>
                                </div>
                            </button>
                            <button type="button" class="btn btn-preset btn-sm text-start py-2" 
                                    data-monto="3500.00" data-concepto="Consultoría SAP Retail & CAR (Paquete Inicial)">
                                <div class="d-flex justify-content-between">
                                    <span>Consultoría SAP Retail</span>
                                    <strong>$3,500.00</strong>
                                </div>
                            </button>
                            <button type="button" class="btn btn-preset btn-sm text-start py-2" 
                                    data-monto="5000.00" data-concepto="Desarrollo de Software a Medida (Anticipo)">
                                <div class="d-flex justify-content-between">
                                    <span>Desarrollo de Software</span>
                                    <strong>$5,000.00</strong>
                                </div>
                            </button>
                        </div>
                    </div>

                    <div class="text-center pt-3 border-top small text-muted">
                        <i class="bi bi-shield-lock-fill text-success me-1"></i> Transacciones protegidas por Openpay.
                        <div class="mt-2">
                            <a href="test_conexion.php" class="text-decoration-none text-muted small">
                                <i class="bi bi-gear me-1"></i> Diagnóstico de Pasarela
                            </a>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </main>

    <!-- Footer Homogéneo al sitio AI-TI -->
    <footer class="footer text-center py-4 text-white mt-auto" style="background-color: var(--aiti-primary);">
        <div class="container">
            <p class="mb-1">&copy; <?= date('Y') ?> AI-TI (Aplicaciones Integrales en TI). Todos los derechos reservados.</p>
            <p class="mb-0 text-white-50" style="font-size: 0.75rem;">
                AI-TI no almacena números de tarjeta ni códigos CVV en sus servidores; todas las transacciones con tarjeta son tokenizadas directamente por Openpay bajo la certificación PCI-DSS Nivel 1.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="../js/bootstrap.min.js"></script>

    <!-- Controlador JS de Pagos -->
    <script src="assets/js/pago.js"></script>

    <!-- Sincronización Interactiva de Montos -->
    <script>
        const inputMonto = document.getElementById('input_monto');
        const inputConcepto = document.getElementById('input_concepto');
        const tarjetaMonto = document.getElementById('tarjeta_monto');
        const tarjetaConcepto = document.getElementById('tarjeta_concepto');
        const speiMonto = document.getElementById('spei_monto');
        const speiConcepto = document.getElementById('spei_concepto');
        const spanMontos = document.querySelectorAll('.span-monto-total');
        const resumenSubtotal = document.getElementById('resumenSubtotal');
        const resumenIva = document.getElementById('resumenIva');
        const resumenTotal = document.getElementById('resumenTotal');

        function updateTotals(val) {
            let num = parseFloat(val) || 0;
            if (num < 0) num = 0;
            
            let formatted = num.toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let subtotal = (num / 1.16).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            let iva = (num - (num / 1.16)).toLocaleString('es-MX', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            if (resumenTotal) resumenTotal.textContent = formatted;
            if (resumenSubtotal) resumenSubtotal.textContent = `$${subtotal}`;
            if (resumenIva) resumenIva.textContent = `$${iva}`;

            spanMontos.forEach(s => s.textContent = formatted);
            if (tarjetaMonto) tarjetaMonto.value = num.toFixed(2);
            if (speiMonto) speiMonto.value = num.toFixed(2);
        }

        if (inputMonto) {
            inputMonto.addEventListener('input', (e) => updateTotals(e.target.value));
        }

        if (inputConcepto) {
            inputConcepto.addEventListener('input', (e) => {
                const c = e.target.value.substring(0, 150);
                if (tarjetaConcepto) tarjetaConcepto.value = c;
                if (speiConcepto) speiConcepto.value = c;
            });
        }

        document.querySelectorAll('.btn-preset').forEach(btn => {
            btn.addEventListener('click', () => {
                const m = btn.getAttribute('data-monto');
                const c = btn.getAttribute('data-concepto');
                if (inputMonto) inputMonto.value = parseFloat(m).toFixed(2);
                if (inputConcepto) inputConcepto.value = c;
                if (tarjetaConcepto) tarjetaConcepto.value = c;
                if (speiConcepto) speiConcepto.value = c;
                updateTotals(m);
            });
        });
    </script>
</body>
</html>

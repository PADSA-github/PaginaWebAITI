<?php
/**
 * ============================================================================
 * DIAGNÓSTICO Y PRUEBA DE CONEXIÓN CON OPENPAY (AI-TI)
 * ============================================================================
 * Herramienta técnica para verificar credenciales de Openpay, certificados
 * cURL SSL y conectividad con la base de datos MySQL local/productiva.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/OpenpayClient.php';

$client = new OpenpayClient();
$test_res = $client->testConnection();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diagnóstico Openpay &bull; AI-TI</title>
    <link rel="icon" href="../img/aiti.png" />

    <!-- Tipografía Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <!-- CSS Bootstrap & Íconos -->
    <link rel="stylesheet" href="../css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/pago.css">

    <style>
        .diag-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 20px rgba(7, 62, 99, 0.08);
            border-top: 4px solid var(--aiti-primary);
        }
        pre {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 15px;
            font-size: 13px;
        }
    </style>
</head>
<body class="pago-body d-flex flex-column min-vh-100">

    <!-- Navbar AI-TI -->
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
                <a href="index.php" class="btn btn-outline-light btn-sm px-3 rounded-pill">
                    <i class="bi bi-cart-check me-1"></i> Ir al Formulario de Cobro
                </a>
            </div>
        </div>
    </nav>

    <!-- Header Corporativo -->
    <header class="pago-header">
        <div class="container text-center">
            <span class="badge px-3 py-2 rounded-pill text-uppercase mb-3" style="background-color: rgba(40, 156, 199, 0.25); color: #bae6fd; font-size: 0.75rem; letter-spacing: 1px; border: 1px solid rgba(40, 156, 199, 0.4);">
                <i class="bi bi-cpu-fill me-1"></i> Herramienta Técnica
            </span>
            <h1 class="h2 text-white fw-bold mb-2">Diagnóstico de Pasarela Openpay</h1>
            <p class="text-white-50 mb-0" style="max-width: 620px; margin: 0 auto; font-size: 0.95rem;">
                Verificación de conectividad con la API de Openpay BBVA, certificados SSL y base de datos local.
            </p>
        </div>
    </header>

    <!-- Contenido del Diagnóstico -->
    <main class="container my-5 flex-grow-1" style="max-width: 860px;">
        <div class="diag-card p-4 p-md-5">

            <!-- 1. Estado de Conexión API -->
            <div class="card mb-4 border-0 shadow-sm" style="background-color: #f8fafc;">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3" style="color: var(--aiti-primary);">
                        <i class="bi bi-cloud-check-fill me-2" style="color: var(--aiti-accent);"></i> 1. Conectividad con la API de Openpay
                    </h6>
                    <?php if ($test_res['success']): ?>
                        <div class="alert alert-success d-flex align-items-center mb-0">
                            <i class="bi bi-check-circle-fill fs-3 me-3 text-success"></i>
                            <div>
                                <strong class="fs-6">¡Conexión Exitosa con los Servidores de Openpay!</strong><br>
                                <span class="text-secondary"><?= htmlspecialchars($test_res['message'], ENT_QUOTES, 'UTF-8') ?></span><br>
                                <span class="small text-muted">
                                    Modo: <strong class="text-dark"><?= htmlspecialchars($test_res['mode'], ENT_QUOTES, 'UTF-8') ?></strong> &bull; 
                                    Merchant ID: <strong class="text-dark font-monospace"><?= htmlspecialchars($test_res['merchant_id'], ENT_QUOTES, 'UTF-8') ?></strong>
                                </span>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning d-flex align-items-center mb-0">
                            <i class="bi bi-exclamation-triangle-fill fs-3 me-3 text-warning"></i>
                            <div>
                                <strong>Aviso de Conexión:</strong><br>
                                <span><?= htmlspecialchars($test_res['message'], ENT_QUOTES, 'UTF-8') ?></span><br>
                                <span class="small">
                                    Código de Error: <?= htmlspecialchars($test_res['error_code'] ?? 'N/A', ENT_QUOTES, 'UTF-8') ?> &bull; 
                                    HTTP: <?= htmlspecialchars(strval($test_res['http_code'] ?? 'N/A'), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- 2. Parámetros de Configuración -->
            <div class="card mb-4 border-0 shadow-sm" style="background-color: #f8fafc;">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3" style="color: var(--aiti-primary);">
                        <i class="bi bi-sliders me-2" style="color: var(--aiti-accent);"></i> 2. Parámetros Actuales (pago/config.php)
                    </h6>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-0">
                            <tbody>
                                <tr>
                                    <td class="bg-light fw-bold" style="width:35%;">Entorno:</td>
                                    <td><?= OPENPAY_IS_PRODUCTION ? '<span class="badge bg-danger">Producción</span>' : '<span class="badge" style="background-color: var(--aiti-accent);">Sandbox (Pruebas)</span>' ?></td>
                                </tr>
                                <tr>
                                    <td class="bg-light fw-bold">Merchant ID:</td>
                                    <td><code class="text-dark"><?= htmlspecialchars(OPENPAY_MERCHANT_ID, ENT_QUOTES, 'UTF-8') ?></code></td>
                                </tr>
                                <tr>
                                    <td class="bg-light fw-bold">Llave Pública (PK):</td>
                                    <td><code><?= htmlspecialchars(substr(OPENPAY_PUBLIC_KEY, 0, 10), ENT_QUOTES, 'UTF-8') ?>...</code></td>
                                </tr>
                                <tr>
                                    <td class="bg-light fw-bold">Llave Privada (SK):</td>
                                    <td><code><?= htmlspecialchars(substr(OPENPAY_PRIVATE_KEY, 0, 10), ENT_QUOTES, 'UTF-8') ?>... (protegida)</code></td>
                                </tr>
                                <tr>
                                    <td class="bg-light fw-bold">Moneda:</td>
                                    <td><code><?= htmlspecialchars(OPENPAY_CURRENCY, ENT_QUOTES, 'UTF-8') ?></code></td>
                                </tr>
                                <tr>
                                    <td class="bg-light fw-bold">Protocolo 3D Secure:</td>
                                    <td><?= OPENPAY_USE_3D_SECURE ? '<span class="text-success fw-bold"><i class="bi bi-check-circle me-1"></i>Habilitado</span>' : '<span class="text-muted">Deshabilitado</span>' ?></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- 3. Base de Datos -->
            <div class="card border-0 shadow-sm mb-4" style="background-color: #f8fafc;">
                <div class="card-body p-4">
                    <h6 class="fw-bold mb-3" style="color: var(--aiti-primary);">
                        <i class="bi bi-database-check me-2" style="color: var(--aiti-accent);"></i> 3. Base de Datos Local (`pagos_openpay`)
                    </h6>
                    <?php
                    global $conecction;
                    if (isset($conecction) && $conecction && !$conecction->connect_error) {
                        $cnt_res = $conecction->query("SELECT COUNT(*) as c FROM `pagos_openpay`");
                        $cnt = $cnt_res ? $cnt_res->fetch_assoc()['c'] : 0;
                        echo "<p class='text-success fw-bold mb-3'><i class='bi bi-check2-circle me-1'></i> Conectado a MySQL: " . htmlspecialchars(DB_NAME, ENT_QUOTES, 'UTF-8') . " (Total transacciones: {$cnt})</p>";
                        
                        $ultimos = $conecction->query("SELECT order_id, metodo, monto, estado, cliente_nombre, created_at FROM `pagos_openpay` ORDER BY id DESC LIMIT 5");
                        if ($ultimos && $ultimos->num_rows > 0) {
                            echo "<div class='table-responsive'><table class='table table-sm table-hover bg-white small border mb-0'><thead><tr class='table-light'><th>Folio</th><th>Método</th><th>Monto</th><th>Estado</th><th>Cliente</th><th>Fecha</th></tr></thead><tbody>";
                            while ($r = $ultimos->fetch_assoc()) {
                                $badge = ($r['estado'] === 'completado') ? 'bg-success' : (($r['estado'] === 'pendiente') ? 'bg-warning text-dark' : 'bg-danger');
                                $order_safe = htmlspecialchars($r['order_id'], ENT_QUOTES, 'UTF-8');
                                $metodo_safe = htmlspecialchars(strtoupper($r['metodo']), ENT_QUOTES, 'UTF-8');
                                $monto_safe = number_format(floatval($r['monto']), 2);
                                $estado_safe = htmlspecialchars($r['estado'], ENT_QUOTES, 'UTF-8');
                                $cliente_safe = htmlspecialchars($r['cliente_nombre'], ENT_QUOTES, 'UTF-8');
                                $fecha_safe = htmlspecialchars($r['created_at'], ENT_QUOTES, 'UTF-8');

                                echo "<tr><td><code class='text-dark'>{$order_safe}</code></td><td>{$metodo_safe}</td><td>\${$monto_safe}</td><td><span class='badge {$badge}'>{$estado_safe}</span></td><td>{$cliente_safe}</td><td>{$fecha_safe}</td></tr>";
                            }
                            echo "</tbody></table></div>";
                        } else {
                            echo "<p class='text-muted small mb-0'>No hay transacciones registradas aún en esta base de datos.</p>";
                        }
                    } else {
                        echo "<p class='text-danger fw-bold'><i class='bi bi-x-circle me-1'></i> No hay conexión con la base de datos MySQL.</p>";
                    }
                    ?>
                </div>
            </div>

            <!-- Acciones -->
            <div class="d-flex justify-content-center gap-3 pt-2">
                <a href="index.php" class="btn btn-aiti px-4 py-2">
                    <i class="bi bi-cart-check me-1"></i> Ir al Formulario de Cobro
                </a>
                <a href="<?= APP_ROOT_URL ?>" class="btn btn-outline-secondary px-4 py-2">
                    <i class="bi bi-house me-1"></i> Volver a AI-TI
                </a>
            </div>

        </div>
    </main>

    <!-- Footer AI-TI -->
    <footer class="footer text-center py-4 text-white mt-auto" style="background-color: var(--aiti-primary);">
        <div class="container">
            <p class="mb-1">&copy; <?= date('Y') ?> AI-TI (Aplicaciones Integrales en TI). Todos los derechos reservados.</p>
            <p class="mb-0 text-white-50" style="font-size: 0.75rem;">
                AI-TI Pasarela de Pagos &bull; Módulo de Integración con Openpay BBVA.
            </p>
        </div>
    </footer>

    <!-- Bootstrap JS -->
    <script src="../js/bootstrap.min.js"></script>
</body>
</html>

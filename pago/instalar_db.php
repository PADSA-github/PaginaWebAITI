<?php
/**
 * ============================================================================
 * INSTALADOR DE BASE DE DATOS PARA MÓDULO DE PAGOS OPENPAY (AI-TI)
 * ============================================================================
 */

header('Content-Type: text/html; charset=utf-8');
require_once __DIR__ . '/config.php';

echo "<!DOCTYPE html><html lang='es'><head><meta charset='UTF-8'><title>Instalador DB Pagos AI-TI</title>";
echo "<style>body{font-family:'Segoe UI',sans-serif; background:#f4f7fb; padding:30px; color:#2C3E50;} .card{max-width:650px; margin:0 auto; background:#fff; padding:30px; border-radius:12px; box-shadow:0 4px 15px rgba(0,0,0,0.08); border-top:5px solid #073E63;} h2{color:#073E63; margin-top:0;} pre{background:#f8fafc; padding:15px; border-radius:8px; border:1px solid #e2e8f0; font-size:13px;} .btn{display:inline-block; background:#073E63; color:#fff; text-decoration:none; padding:10px 20px; border-radius:6px; font-weight:bold; margin-top:15px;}</style></head><body>";
echo "<div class='card'>";
echo "<h2><i class='bi bi-database-check'></i> Inicializador de Tabla de Pagos Openpay</h2>";

if (!isset($conecction) || !$conecction || $conecction->connect_error) {
    echo "<p style='color:#dc2626; font-weight:bold;'>Error: No se pudo conectar a la base de datos MySQL.</p>";
    if (isset($conecction)) echo "<pre>" . htmlspecialchars($conecction->connect_error) . "</pre>";
    echo "</div></body></html>";
    exit;
}

$ok = openpay_ensure_table_exists();

if ($ok) {
    echo "<p style='color:#16a34a; font-weight:bold;'>✓ ¡La tabla <code>pagos_openpay</code> existe y está lista para operar!</p>";
    
    // Contar registros
    $count_res = $conecction->query("SELECT COUNT(*) as total FROM `pagos_openpay`");
    $total = $count_res ? $count_res->fetch_assoc()['total'] : 0;
    echo "<p>Transacciones registradas actualmente: <strong>{$total}</strong></p>";

    echo "<pre>Estructura de pagos_openpay:\n";
    $cols = $conecction->query("DESCRIBE `pagos_openpay`");
    while ($c = $cols->fetch_assoc()) {
        printf("%-20s %-20s %s\n", $c['Field'], $c['Type'], $c['Null'] == 'YES' ? 'NULL' : 'NOT NULL');
    }
    echo "</pre>";

    echo "<a href='index.php' class='btn'>Ir al Portal de Pagos &rarr;</a>";
} else {
    echo "<p style='color:#dc2626; font-weight:bold;'>Error al crear o verificar la tabla:</p>";
    echo "<pre>" . htmlspecialchars($conecction->error) . "</pre>";
}

echo "</div></body></html>";


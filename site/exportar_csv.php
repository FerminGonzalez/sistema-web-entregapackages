<?php
/**
 * exportar_csv.php — Exportación de camioneros a CSV
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   - Control de acceso (RBAC: admin/operador) + expiración de sesión.
 *   - Filtro de búsqueda `q` saneado con limpieza().
 *   - Prepared statements en la consulta (SQLi prevention).
 *   - No se imprime HTML; únicamente se emiten cabeceras CSV y el archivo.
 *   - BOM UTF-8 para apertura correcta en Excel.
 *   - Escapado nativo de CSV mediante fputcsv().
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';

$idioma = obtener_idioma();

// Control de acceso (con conservación del idioma en la redirección)
if (!autenticado()) {
    header('Location: login.php?lang=' . $idioma);
    exit;
}
if (!in_array($_SESSION['rol'] ?? null, ['admin', 'operador'], true)) {
    log_seguridad('acceso_denegado_rol', $_SESSION['usuario'] ?? null);
    session_destroy();
    header('Location: login.php?lang=' . $idioma);
    exit;
}
if (sesion_expirada()) {
    session_destroy();
    header('Location: login.php?lang=' . $idioma);
    exit;
}

// Filtro de búsqueda opcional
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$q = limpieza($q, 100);

$columnas = [
    'cedula', 'pnombre', 'snombre', 'papellido', 'sapellido',
    'telef', 'provincia', 'distrito', 'corregim', 'calleave',
    'numcasa', 'salario',
];

$sql = 'SELECT ' . implode(', ', $columnas) . ' FROM camionero';

if ($q !== '') {
    $like = '%' . $q . '%';
    $sql .= ' WHERE cedula LIKE ? OR pnombre LIKE ? OR papellido LIKE ?';
    $sql .= ' ORDER BY cedula';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$like, $like, $like]);
} else {
    $sql .= ' ORDER BY cedula';
    $stmt = $pdo->query($sql);
}

$camioneros = $stmt->fetchAll();

// M6: auditoría de la exportación (contiene PII)
log_seguridad('exportacion_csv', $_SESSION['usuario'] ?? null, 'filas=' . count($camioneros) . ', q=' . ($q !== '' ? $q : '-'));

// Cabeceras HTTP para descarga de CSV
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="camioneros.csv"');

// Limpiar cualquier buffer de salida para evitar contenido extraño
while (ob_get_level() > 0) {
    ob_end_clean();
}

$out = fopen('php://output', 'w');

// BOM UTF-8 para Excel
fwrite($out, "\xEF\xBB\xBF");

// Encabezados del CSV
fputcsv($out, $columnas);

// Registros
foreach ($camioneros as $c) {
    $fila = [];
    foreach ($columnas as $col) {
        $v = (string)($c[$col] ?? '');
        // M1: neutralizar inyección de fórmulas CSV (= + - @ tab CR)
        if ($v !== '' && preg_match('/^[=+\-@\t\r]/', $v)) {
            $v = "'" . $v;
        }
        $fila[] = $v;
    }
    fputcsv($out, $fila);
}

fclose($out);
exit;

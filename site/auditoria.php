<?php
/**
 * auditoria.php — Bitácora de seguridad (solo administrador)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   - Control de acceso (RBAC: solo rol admin) + expiración de sesión.
 *   - prepared statements en todas las consultas (SQLi prevention).
 *   - Codificación de salida (h() = htmlspecialchars ENT_QUOTES) en cada dato impreso.
 *   - Filtros por evento y búsqueda por usuario/IP con parámetros vinculados.
 *   - Paginación con LIMIT/OFFSET vinculado como entero.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';

$idioma = obtener_idioma();
$t = t($idioma);

if (sesion_expirada()) { session_destroy(); header('Location: login.php?lang=' . $idioma); exit; }
if (!autenticado()) { header('Location: login.php?lang=' . $idioma); exit; }
    rotar_sesion_periodica();

// SOLO ADMIN
if (($_SESSION['rol'] ?? '') !== 'admin') {
    log_seguridad('acceso_denegado_rol', $_SESSION['usuario'] ?? null, 'auditoria.php');
    header('Location: login.php?lang=' . $idioma);
    exit;
}

// ---------------------------------------------------------------------------
// Parámetros de filtro y paginación
// ---------------------------------------------------------------------------
$eventoFiltro = isset($_GET['evento']) ? limpieza($_GET['evento'], 100) : '';
$q = isset($_GET['q']) ? limpieza($_GET['q'], 100) : '';
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT);
$page = ($page !== false && $page !== null && $page >= 1) ? $page : 1;
$perPage = 25;

// Parámetros base para conservar filtros al paginar/cambiar idioma
$baseParams = ['lang' => $idioma];
if ($eventoFiltro !== '') {
    $baseParams['evento'] = $eventoFiltro;
}
if ($q !== '') {
    $baseParams['q'] = $q;
}

function enlace_pagina(int $pagina, array $baseParams): string {
    $params = $baseParams;
    if ($pagina > 1) {
        $params['page'] = $pagina;
    }
    return 'auditoria.php?' . http_build_query($params);
}

function truncar_detalle($texto, int $max = 80): string {
    $texto = (string)$texto;
    if (function_exists('mb_strimwidth')) {
        return mb_strimwidth($texto, 0, $max, '…', 'UTF-8');
    }
    return strlen($texto) > $max ? substr($texto, 0, $max) . '…' : $texto;
}

// ---------------------------------------------------------------------------
// Construcción dinámica de WHERE (siempre con placeholders)
// ---------------------------------------------------------------------------
$where = [];
$params = [];

if ($eventoFiltro !== '') {
    $where[] = 'evento = ?';
    $params[] = $eventoFiltro;
}
if ($q !== '') {
    $where[] = '(usuario LIKE ? OR ip LIKE ?)';
    $params[] = '%' . $q . '%';
    $params[] = '%' . $q . '%';
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$error = null;
$logs = [];
$total = 0;
$eventos = [];

try {
    // Eventos distintos para el filtro
    $eventos = $pdo
        ->query('SELECT DISTINCT evento FROM seguridad_log ORDER BY evento')
        ->fetchAll(PDO::FETCH_COLUMN);

    // Conteo total con los mismos filtros
    $countStmt = $pdo->prepare('SELECT COUNT(*) FROM seguridad_log ' . $whereSql);
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    // Registros paginados
    $totalPages = (int)ceil($total / $perPage);
    if ($totalPages > 0 && $page > $totalPages) {
        $page = $totalPages;
    }
    $offset = ($page - 1) * $perPage;

    $fetchSql = 'SELECT id, evento, usuario, ip, detalle, creado_at
                 FROM seguridad_log ' . $whereSql . '
                 ORDER BY id DESC
                 LIMIT ? OFFSET ?';
    $stmt = $pdo->prepare($fetchSql);

    $pos = 1;
    foreach ($params as $p) {
        $stmt->bindValue($pos++, $p);
    }
    $stmt->bindValue($pos++, $perPage, PDO::PARAM_INT);
    $stmt->bindValue($pos++, $offset, PDO::PARAM_INT);
    $stmt->execute();
    $logs = $stmt->fetchAll();
} catch (PDOException $e) {
    error_log('[EntregaWeb] auditoria.php: ' . $e->getMessage());
    $error = $t['audit_load_error'] ?? 'Error';
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['audit_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['audit_title'] ?></small></h1>
    </header>

    <section class="card">
        <h2 class="card-title"><?= $t['audit_title'] ?></h2>

        <?php if ($error !== null): ?>
            <div class="alert alert-error" role="alert">
                <?= h($error) ?>
            </div>
        <?php endif; ?>

        <form method="get" action="auditoria.php" class="form" style="max-width: 100%; margin-bottom: 1.5rem;">
            <input type="hidden" name="lang" value="<?= h($idioma) ?>">
            <div style="display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); align-items: end;">
                <label class="field">
                    <span><?= $t['filter_event_label'] ?></span>
                    <select name="evento">
                        <option value="" <?= $eventoFiltro === '' ? 'selected' : '' ?>><?= $t['filter_all_events'] ?></option>
                        <?php foreach ($eventos as $ev): ?>
                            <option value="<?= h($ev) ?>" <?= $eventoFiltro === $ev ? 'selected' : '' ?>><?= h($ev) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="field">
                    <span><?= $t['filter_search_label'] ?></span>
                    <input type="text" name="q" value="<?= h($q) ?>" placeholder="<?= $t['filter_search_ph'] ?>">
                </label>

                <div>
                    <button type="submit" class="btn btn-primary"><?= $t['filter_apply'] ?></button>
                </div>
            </div>
        </form>

        <p class="muted" style="margin-bottom: 1rem;"><?= __f('audit_result_count', (string)$total) ?></p>

        <?php if (empty($logs)): ?>
            <div class="alert alert-info">
                <p><?= $t['no_records'] ?></p>
            </div>
        <?php else: ?>
            <div class="table-container">
                <table class="table">
                    <thead>
                        <tr>
                            <th><?= $t['col_date'] ?></th>
                            <th><?= $t['col_event'] ?></th>
                            <th><?= $t['col_user'] ?></th>
                            <th><?= $t['col_ip'] ?></th>
                            <th><?= $t['col_detail'] ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td><?= h($log['creado_at'] ?? '') ?></td>
                                <td><?= h($log['evento'] ?? '') ?></td>
                                <td><?= h($log['usuario'] ?? '') ?></td>
                                <td><?= h($log['ip'] ?? '') ?></td>
                                <td title="<?= h((string)($log['detalle'] ?? '')) ?>"><?= h(truncar_detalle($log['detalle'] ?? '', 80)) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php
            $totalPages = (int)ceil($total / $perPage);
            if ($totalPages > 1):
            ?>
                <nav style="display: flex; justify-content: space-between; align-items: center; margin-top: 1.5rem; flex-wrap: wrap; gap: 0.75rem;">
                    <div>
                        <?php if ($page > 1): ?>
                            <a href="<?= h(enlace_pagina($page - 1, $baseParams)) ?>" class="btn btn-secondary btn-sm"><?= $t['page_prev'] ?></a>
                        <?php else: ?>
                            <span class="btn btn-secondary btn-sm" style="opacity: 0.5; cursor: not-allowed;"><?= $t['page_prev'] ?></span>
                        <?php endif; ?>
                    </div>

                    <p class="muted"><?= __f('page_info', $page, $totalPages) ?></p>

                    <div>
                        <?php if ($page < $totalPages): ?>
                            <a href="<?= h(enlace_pagina($page + 1, $baseParams)) ?>" class="btn btn-secondary btn-sm"><?= $t['page_next'] ?></a>
                        <?php else: ?>
                            <span class="btn btn-secondary btn-sm" style="opacity: 0.5; cursor: not-allowed;"><?= $t['page_next'] ?></span>
                        <?php endif; ?>
                    </div>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </section>

    <footer class="page-footer">
        <a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a>
    </footer>
</main>
</body>
</html>

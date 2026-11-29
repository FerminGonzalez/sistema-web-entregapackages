<?php
/**
 * mantenimiento.php — Módulo de Mantenimiento (Tabla CAMIONERO)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas (ver insertar.php, modificar.php,
 * eliminar.php, seguridad.php y Manual_de_Programación.docx):
 *   - Control de acceso (RBAC: admin/operador) + expiración de sesión.
 *   - Control de expiración de sesión (sesion_expirada, 25 min de inactividad).
 *   - Validación estricta de entrada (validar_cedula, validate_telef, ...).
 *   - prepared statements en las lecturas (SQLi prevention).
 *   - Codificación de salida (h() = htmlspecialchars ENT_QUOTES) en todos los datos impresos.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';
require 'flash.php';

// Mantener idioma en sesión o usar parámetro URL
$idioma = obtener_idioma();
$t = t($idioma);

// Control de acceso
requerir_autenticado();
requerir_rol_valido();
if (sesion_expirada()) {
    session_destroy();
    header('Location: login.php?lang=' . $idioma);
    exit;
}

// ---------------------------------------------------------------------------
// Búsqueda y paginación
// ---------------------------------------------------------------------------
$q = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
$q = limpieza($q, 100);

$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) {
    $page = 1;
}

$per_page = 25;

if ($q !== '') {
    $like = '%' . $q . '%';

    $countStmt = $pdo->prepare(
        'SELECT COUNT(*) FROM camionero
         WHERE cedula LIKE ? OR pnombre LIKE ? OR papellido LIKE ?'
    );
    $countStmt->execute([$like, $like, $like]);
    $total = (int)$countStmt->fetchColumn();
} else {
    $total = (int)$pdo->query('SELECT COUNT(*) FROM camionero')->fetchColumn();
}

$total_pages = $total > 0 ? (int)ceil($total / $per_page) : 0;
$page = min(max($page, 1), max($total_pages, 1));
$offset = ($page - 1) * $per_page;

if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare(
        'SELECT cedula, pnombre, snombre, papellido, sapellido, telef, provincia,
                distrito, corregim, calleave, numcasa, salario
         FROM camionero
         WHERE cedula LIKE ? OR pnombre LIKE ? OR papellido LIKE ?
         ORDER BY cedula
         LIMIT ? OFFSET ?'
    );
    $stmt->bindValue(1, $like, PDO::PARAM_STR);
    $stmt->bindValue(2, $like, PDO::PARAM_STR);
    $stmt->bindValue(3, $like, PDO::PARAM_STR);
    $stmt->bindValue(4, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(5, $offset, PDO::PARAM_INT);
    $stmt->execute();
} else {
    $stmt = $pdo->prepare(
        'SELECT cedula, pnombre, snombre, papellido, sapellido, telef, provincia,
                distrito, corregim, calleave, numcasa, salario
         FROM camionero
         ORDER BY cedula
         LIMIT ? OFFSET ?'
    );
    $stmt->bindValue(1, $per_page, PDO::PARAM_INT);
    $stmt->bindValue(2, $offset, PDO::PARAM_INT);
    $stmt->execute();
}

$camioneros = $stmt->fetchAll();

function page_url(int $page_num, string $q, string $idioma): string
{
    $params = ['page' => $page_num, 'lang' => $idioma];
    if ($q !== '') {
        $params['q'] = $q;
    }
    return 'mantenimiento.php?' . http_build_query($params);
}

$export_params = ['lang' => $idioma];
if ($q !== '') {
    $export_params['q'] = $q;
}
$export_url = 'exportar_csv.php?' . http_build_query($export_params);
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['maint_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['maint_header'] ?></small></h1>
    </header>

    <?= flash_render() ?>

    <div class="toolbar">
        <h2><?= $t['maint_title'] ?></h2>
        <div>
            <a href="insertar.php?lang=<?= h($idioma) ?>" class="btn btn-primary"><?= $t['new_driver'] ?></a>
            <?php if (($_SESSION['rol'] ?? '') === 'admin'): ?>
                <a href="usuarios.php?lang=<?= h($idioma) ?>" class="btn btn-secondary"><?= $t['nav_users'] ?></a>
                <a href="auditoria.php?lang=<?= h($idioma) ?>" class="btn btn-secondary"><?= $t['nav_audit'] ?></a>
            <?php endif; ?>
            <a href="cambiar_password.php?lang=<?= h($idioma) ?>" class="btn btn-secondary"><?= $t['change_password_title'] ?></a>
            <a href="logout.php?lang=<?= h($idioma) ?>" class="btn btn-secondary"><?= $t['logout_btn'] ?></a>
        </div>
    </div>

    <div class="hint" style="margin-bottom: 1.5rem;">
        <p><?= $t['data_protected'] ?></p>
    </div>

    <form method="get" action="mantenimiento.php" class="form" style="margin-bottom: 1.5rem; max-width: 100%;">
        <input type="hidden" name="lang" value="<?= h($idioma) ?>">
        <div class="field" style="display: flex; flex-direction: row; gap: 0.75rem; align-items: flex-end;">
            <label style="flex: 1;">
                <span class="muted"><?= $t['search_label'] ?></span>
                <input type="search" name="q" value="<?= h($q) ?>" placeholder="<?= $t['search_placeholder'] ?>" maxlength="100" style="width: 100%;">
            </label>
            <button type="submit" class="btn btn-primary"><?= $t['search_btn'] ?></button>
            <a href="<?= h($export_url) ?>" class="btn btn-secondary"><?= $t['export_csv'] ?></a>
        </div>
    </form>

    <?php if (empty($camioneros)): ?>
        <div class="alert alert-info">
            <p><?= $q !== '' ? $t['no_results'] : $t['no_drivers'] ?></p>
        </div>
    <?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th style="width: 100px;"><?= $t['col_actions'] ?></th>
                    <th><?= $t['col_cedula'] ?></th>
                    <th><?= $t['col_name'] ?></th>
                    <th><?= $t['col_phone'] ?></th>
                    <th><?= $t['col_location'] ?></th>
                    <th><?= $t['col_address'] ?></th>
                    <th style="width: 100px;"><?= $t['col_salary'] ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($camioneros as $c): ?>
                <tr>
                    <td>
                        <div class="btn-group">
                            <a href="modificar.php?cedula=<?= h($c['cedula']) ?>&lang=<?= h($idioma) ?>" class="btn btn-primary btn-sm"><?= $t['edit'] ?></a>
                            <a href="eliminar.php?cedula=<?= h($c['cedula']) ?>&lang=<?= h($idioma) ?>" class="btn btn-danger btn-sm"><?= $t['delete'] ?></a>
                        </div>
                    </td>
                    <td><?= h($c['cedula']) ?></td>
                    <td><?= h($c['pnombre'] . ' ' . ($c['snombre'] ?? '') . ' ' . $c['papellido'] . ' ' . ($c['sapellido'] ?? '')) ?></td>
                    <td><?= h($c['telef']) ?></td>
                    <td><?= h($c['provincia'] . '/' . $c['distrito']) ?></td>
                    <td><?= h($c['calleave'] . ' #' . $c['numcasa']) ?></td>
                    <td><?= h(number_format($c['salario'], 2)) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="toolbar" style="justify-content: center; margin-top: 1.5rem;">
        <?php if ($page > 1): ?>
            <a href="<?= h(page_url($page - 1, $q, $idioma)) ?>" class="btn btn-secondary"><?= $t['pagination_prev'] ?></a>
        <?php else: ?>
            <span class="btn btn-secondary" style="opacity: 0.6; cursor: not-allowed;" aria-disabled="true"><?= $t['pagination_prev'] ?></span>
        <?php endif; ?>

        <span class="muted">
            <?= h(__f('pagination_info', $offset + 1, min($offset + $per_page, $total), $total)) ?>
        </span>

        <?php if ($page < $total_pages): ?>
            <a href="<?= h(page_url($page + 1, $q, $idioma)) ?>" class="btn btn-secondary"><?= $t['pagination_next'] ?></a>
        <?php else: ?>
            <span class="btn btn-secondary" style="opacity: 0.6; cursor: not-allowed;" aria-disabled="true"><?= $t['pagination_next'] ?></span>
        <?php endif; ?>
    </div>
    <?php endif; ?>
    <?php endif; ?>

    <footer class="page-footer">
        <a href="index.php?lang=<?= h($idioma) ?>"><?= $t['back_home'] ?></a>
    </footer>
</main>
</body>
</html>

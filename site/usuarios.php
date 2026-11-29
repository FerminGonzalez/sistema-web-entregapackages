<?php
/**
 * usuarios.php — Gestión de usuarios (solo administradores)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC: solo admin) + expiración de sesión.
 *   2. prepared statements en la lectura (SQLi prevention).
 *   3. Codificación de salida (h() = htmlspecialchars ENT_QUOTES) en todos los datos impresos.
 *   4. Auditoría: log_seguridad('acceso_denegado_rol') si un no-admin intenta entrar.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';

$idioma = obtener_idioma();
$t = t($idioma);

if (sesion_expirada()) { session_destroy(); header('Location: login.php?lang='.$idioma); exit; }
if (!autenticado()) { header('Location: login.php?lang='.$idioma); exit; }
    rotar_sesion_periodica();
if (($_SESSION['rol'] ?? '') !== 'admin') {
    log_seguridad('acceso_denegado_rol', $_SESSION['usuario'] ?? null);
    header('Location: login.php?lang='.$idioma);
    exit;
}

$usuarios = $pdo->query(
    'SELECT id, username, rol, email, created_at FROM usuarios ORDER BY username'
)->fetchAll();
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['user_management'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['user_management'] ?></small></h1>
    </header>

    <div class="toolbar">
        <h2><?= $t['user_management'] ?></h2>
        <div>
            <a href="usuario_guardar.php?lang=<?= $idioma ?>" class="btn btn-primary"><?= $t['new_user'] ?></a>
            <a href="logout.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['logout_btn'] ?></a>
        </div>
    </div>

    <?php if (empty($usuarios)): ?>
        <div class="alert alert-info">
            <p><?= $t['no_users'] ?></p>
        </div>
    <?php else: ?>
    <div class="table-container">
        <table class="table">
            <thead>
                <tr>
                    <th><?= $t['col_username'] ?></th>
                    <th><?= $t['col_role'] ?></th>
                    <th><?= $t['col_email'] ?></th>
                    <th><?= $t['col_created_at'] ?></th>
                    <th style="width: 140px;"><?= $t['col_actions'] ?></th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $u): ?>
                <tr>
                    <td><?= h($u['username']) ?></td>
                    <td><?= h($u['rol'] === 'admin' ? $t['role_admin'] : $t['role_operator']) ?></td>
                    <td><?= h($u['email'] ?? '') ?></td>
                    <td><?= h($u['created_at'] ?? '') ?></td>
                    <td>
                        <div class="btn-group">
                            <a href="usuario_guardar.php?id=<?= h((int)$u['id']) ?>&lang=<?= $idioma ?>" class="btn btn-primary btn-sm"><?= $t['edit'] ?></a>
                            <a href="usuario_eliminar.php?id=<?= h((int)$u['id']) ?>&lang=<?= $idioma ?>" class="btn btn-danger btn-sm"><?= $t['delete'] ?></a>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>

    <footer class="page-footer">
        <a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a>
    </footer>
</main>
</body>
</html>

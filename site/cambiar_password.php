<?php
/**
 * cambiar_password.php — Cambiar la contraseña del usuario autenticado
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (autenticado) + expiración de sesión.
 *   2. CSRF: validar_csrf() en el POST.
 *   3. Verificación de la contraseña actual con password_verify.
 *   4. Validación de fortaleza de la nueva contraseña.
 *   5. La nueva contraseña no puede ser igual a la actual.
 *   6. prepared statement UPDATE con password_hash (PASSWORD_BCRYPT).
 *   7. Auditoría: log_seguridad('cambio_password').
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';
require 'flash.php';

$idioma = obtener_idioma();
$t = t($idioma);

if (sesion_expirada()) { session_destroy(); header('Location: login.php?lang='.$idioma); exit; }
if (!autenticado()) { header('Location: login.php?lang='.$idioma); exit; }
    rotar_sesion_periodica();

function validar_fortaleza_password(string $p): bool {
    if (strlen($p) < 8) return false;
    if (!preg_match('/[A-Z]/', $p)) return false;
    if (!preg_match('/[a-z]/', $p)) return false;
    if (!preg_match('/[0-9]/', $p)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $p)) return false;
    return true;
}

$errores = [];
$exito = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    }

    $actual   = (string)($_POST['current_password'] ?? '');
    $nueva    = (string)($_POST['new_password'] ?? '');
    $confirmar = (string)($_POST['confirm_password'] ?? '');

    $stmt = $pdo->prepare('SELECT id, password_hash FROM usuarios WHERE id = ?');
    $stmt->execute([(int)$_SESSION['id_usuario']]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$fila || !password_verify($actual, $fila['password_hash'])) {
        $errores[] = $t['err_current_password'];
    }

    if ($nueva !== $confirmar) {
        $errores[] = $t['err_passwords_dont_match'];
    }

    if ($actual !== '' && $nueva !== '' && $nueva === $actual) {
        $errores[] = $t['err_password_same_as_current'];
    }

    if ($nueva !== '' && !validar_fortaleza_password($nueva)) {
        $errores[] = $t['err_password_weak'];
    }

    if (empty($errores)) {
        try {
            $stmtU = $pdo->prepare('UPDATE usuarios SET password_hash = ?, updated_at = NOW() WHERE id = ?');
            $stmtU->execute([
                password_hash($nueva, PASSWORD_BCRYPT),
                (int)$_SESSION['id_usuario'],
            ]);
            log_seguridad('cambio_password', $_SESSION['usuario'] ?? null, 'id=' . $_SESSION['id_usuario']);
            // Invalidar otras sesiones / rotar id tras cambiar la contraseña
            session_regenerate_id(true);
            $_SESSION['_rotacion'] = time();
            flash_set('success', $t['msg_password_changed']);
            header('Location: mantenimiento.php?lang=' . $idioma);
            exit;
        } catch (PDOException $e) {
            $errores[] = $t['err_save_user'];
            error_log('[EntregaWeb] cambiar_password: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['change_password_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['change_password_header'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 500px; margin: 0 auto;">
        <h2 class="card-title"><?= $t['change_password_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <p><?= $t['error_insert_title'] ?></p>
                <ul style="margin-top: 0.5rem;">
                    <?php foreach ($errores as $err): ?><li><?= h($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="cambiar_password.php?lang=<?= $idioma ?>" class="form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">

            <label class="field">
                <span><?= $t['form_current_password'] ?> <small class="muted">(<?= $t['required'] ?>)</small></span>
                <input name="current_password" type="password" autocomplete="current-password" required>
            </label>

            <label class="field">
                <span><?= $t['form_new_password'] ?> <small class="muted">(<?= $t['required'] ?>)</small></span>
                <input name="new_password" type="password" autocomplete="new-password" required>
            </label>

            <label class="field">
                <span><?= $t['form_confirm_password'] ?> <small class="muted">(<?= $t['required'] ?>)</small></span>
                <input name="confirm_password" type="password" autocomplete="new-password" required>
            </label>

            <div class="hint">
                <p><?= $t['err_password_weak'] ?></p>
            </div>

            <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                <button type="submit" class="btn btn-primary"><?= $t['save'] ?></button>
                <a href="mantenimiento.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['cancel'] ?></a>
            </div>
        </form>
    </section>

    <footer class="page-footer"><a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a></footer>
</main>
</body>
</html>

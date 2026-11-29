<?php
/**
 * usuario_eliminar.php — Eliminar usuario (solo administradores)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC: solo admin) + expiración de sesión.
 *   2. CSRF: validar_csrf() en el POST.
 *   3. Impide la auto-eliminación del usuario en sesión.
 *   4. Impide eliminar el último administrador restante.
 *   5. prepared statement DELETE (SQLi prevention).
 *   6. Confirmación visual antes de ejecutar el DELETE.
 *   7. Auditoría: log_seguridad('usuario_eliminado').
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

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT)
    ?? filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
if ($id === false || $id === null) {
    header('Location: usuarios.php?lang='.$idioma);
    exit;
}

$stmt = $pdo->prepare('SELECT id, username, rol FROM usuarios WHERE id = ?');
$stmt->execute([$id]);
$usuario = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$usuario) {
    header('Location: usuarios.php?lang='.$idioma);
    exit;
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    } else {
        $idPost = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($idPost === false || $idPost === null) {
            header('Location: usuarios.php?lang='.$idioma);
            exit;
        }
        $id = $idPost;

        // Re-fetch la fila con el id del POST (fuente única) para validar sobre la fila correcta
        $stmt = $pdo->prepare('SELECT id, username, rol FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $usuario = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$usuario) {
            header('Location: usuarios.php?lang='.$idioma);
            exit;
        }

        if ($id === (int)($_SESSION['id_usuario'] ?? 0)) {
            $errores[] = $t['err_delete_self'];
        }

        if (empty($errores) && $usuario['rol'] === 'admin') {
            $stmtAdmin = $pdo->prepare("SELECT COUNT(*) AS c FROM usuarios WHERE rol = 'admin'");
            $stmtAdmin->execute();
            if ((int)$stmtAdmin->fetch(PDO::FETCH_ASSOC)['c'] <= 1) {
                $errores[] = $t['err_delete_last_admin'];
            }
        }

        if (empty($errores)) {
            $stmtDel = $pdo->prepare('DELETE FROM usuarios WHERE id = ?');
            try {
                $stmtDel->execute([$id]);
                if ($stmtDel->rowCount() === 1) {
                    log_seguridad('usuario_eliminado', $_SESSION['usuario'] ?? null, 'id=' . $id . ',username=' . $usuario['username']);
                    header('Location: usuarios.php?lang='.$idioma);
                    exit;
                } else {
                    $errores[] = $t['err_delete_generic'];
                }
            } catch (PDOException $e) {
                $errores[] = $t['err_delete_generic'];
                error_log('[EntregaWeb] usuario_eliminar: ' . $e->getMessage());
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['user_delete_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['user_delete_header'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 450px; margin: 0 auto; text-align: center;">
        <h2 class="card-title"><?= $t['user_delete_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <?= h($errores[0]) ?>
            </div>
        <?php endif; ?>

        <p style="color: var(--color-text-muted); margin-bottom: 1rem; font-size: 1rem;">
            <?= __f('user_delete_confirm', h($usuario['username'])) ?>
        </p>

        <p style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">
            <?= $t['delete_warning'] ?>
        </p>

        <form method="post" action="usuario_eliminar.php?id=<?= h((int)$id) ?>&lang=<?= $idioma ?>" class="form">
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">
            <input type="hidden" name="id" value="<?= h((int)$id) ?>">
            <div style="display: flex; gap: 0.75rem; justify-content: center;">
                <button type="submit" class="btn btn-danger"><?= $t['delete_yes'] ?></button>
                <a href="usuarios.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['delete_no'] ?></a>
            </div>
        </form>
    </section>

    <footer class="page-footer"><a href="usuarios.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a></footer>
</main>
</body>
</html>

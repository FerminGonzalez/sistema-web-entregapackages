<?php
/**
 * eliminar.php — Eliminar camionero (Módulo de Mantenimiento)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC: admin/operador) + expiración de sesión.
 *   2. CSRF: validar_csrf() en el POST (previene CSRF en eliminación).
 *   3. Validación de la cédula (validar_cedula).
 *   4. prepared statement DELETE (previene SQLi).
 *   5. Confirmación visual del usuario antes de ejecutar el DELETE.
 *   6. Auditoría: log_seguridad('eliminar_cami', usuario, cedula).
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';
require 'flash.php';

$idioma = obtener_idioma();
$t = t($idioma);

if (sesion_expirada()) { session_destroy(); header('Location: login.php?lang=' . $idioma); exit; }
if (!autenticado()) { header('Location: login.php?lang=' . $idioma); exit; }
    rotar_sesion_periodica();

$cedula = isset($_GET['cedula']) ? limpieza($_GET['cedula'], 13) : (isset($_POST['cedula']) ? limpieza($_POST['cedula'], 13) : '');
if (!validar_cedula($cedula)) {
    header('Location: mantenimiento.php?lang=' . $idioma);
    exit;
}

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Medida 2: CSRF
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    } else {
        // Medida 4: DELETE con prepared statement
        $stmt = $pdo->prepare('DELETE FROM camionero WHERE cedula = ?');
        try {
            $stmt->execute([$cedula]);
            if ($stmt->rowCount() === 1) {
                // Medida 6: auditoría
                log_seguridad('eliminar_cami', $_SESSION['usuario'], 'cedula=' . $cedula);
                flash_set('success', $t['msg_driver_deleted']);
                header('Location: mantenimiento.php?lang=' . $idioma);
                exit;
            } else {
                $errores[] = $t['err_delete_generic'];
            }
        } catch (PDOException $e) {
            $errores[] = $t['err_delete_generic'];
            error_log('[EntregaWeb] eliminar_cami: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['delete_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['delete_header'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 450px; margin: 0 auto; text-align: center;">
        <h2 class="card-title"><?= $t['delete_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <?= h($errores[0]) ?>
            </div>
        <?php endif; ?>

        <p style="color: var(--color-text-muted); margin-bottom: 1rem; font-size: 1rem;">
            <?= __f('delete_confirm', h($cedula)) ?>
        </p>

        <p style="font-size: 0.9rem; color: var(--color-text-muted); margin-bottom: 1.5rem;">
            <?= $t['delete_warning'] ?>
        </p>

        <form method="post" action="eliminar.php?cedula=<?= h($cedula) ?>&lang=<?= $idioma ?>" class="form">
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">
            <input type="hidden" name="cedula" value="<?= h($cedula) ?>">
            <div style="display: flex; gap: 0.75rem; justify-content: center;">
                <button type="submit" class="btn btn-danger"><?= $t['delete_yes'] ?></button>
                <a href="mantenimiento.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['delete_no'] ?></a>
            </div>
        </form>
    </section>

    <footer class="page-footer"><a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a></footer>
</main>
</body>
</html>
<?php
/**
 * configurar_2fa.php
 * Configuración de autenticación de dos factores (TOTP) para usuarios autenticados.
 *
 * Flujo:
 *   - GET: si no tiene 2FA, genera secreto y muestra URI otpauth://totp/...
 *          junto a un campo para verificar el código.
 *          Si ya tiene 2FA, muestra estado activo y botón para desactivar.
 *   - POST (CSRF):
 *          accion=activar: verifica el código TOTP y guarda totp_secret en BD.
 *          accion=desactivar: elimina totp_secret de la BD.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';
require 'totp.php';

$idioma = obtener_idioma();
$t = t($idioma);

requerir_autenticado();
requerir_rol_valido();

if (sesion_expirada()) {
    session_destroy();
    header('Location: login.php?lang=' . $idioma);
    exit;
}

// Obtener datos actuales del usuario
$stmt = $pdo->prepare('SELECT username, totp_secret FROM usuarios WHERE id = ?');
$stmt->execute([$_SESSION['id_usuario']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    session_destroy();
    header('Location: login.php?lang=' . $idioma);
    exit;
}

$mensaje = '';
$tipo_mensaje = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf()) {
        log_seguridad('csrf_invalido', $_SESSION['usuario'] ?? null);
        header('Location: configurar_2fa.php?error=csrf&lang=' . $idioma);
        exit;
    }

    $accion = (string)($_POST['accion'] ?? '');

    if ($accion === 'activar') {
        $codigo = preg_replace('/\s+/', '', (string)($_POST['totp_code'] ?? ''));
        // A1: el secreto NUNCA viene del cliente; se usa el pendiente de sesión
        $secreto = (string)($_SESSION['_totp_pendiente'] ?? '');

        if ($secreto === '' || strlen($secreto) < 16) {
            $mensaje = $t['2fa_invalid_code'];
            $tipo_mensaje = 'error';
        } elseif (!verificar_totp($secreto, $codigo)) {
            log_seguridad('2fa_activacion_fallida', $_SESSION['usuario'] ?? null, 'codigo_invalido');
            $mensaje = $t['2fa_invalid_code'];
            $tipo_mensaje = 'error';
        } else {
            try {
                $stmtU = $pdo->prepare('UPDATE usuarios SET totp_secret = ? WHERE id = ?');
                $stmtU->execute([$secreto, $_SESSION['id_usuario']]);
                $user['totp_secret'] = $secreto;
                unset($_SESSION['_totp_pendiente']);
                log_seguridad('2fa_activada', $_SESSION['usuario'] ?? null);
                $mensaje = $t['2fa_activated_ok'];
                $tipo_mensaje = 'success';
            } catch (Exception $e) {
                error_log('[EntregaWeb] configurar_2fa activacion error: ' . $e->getMessage());
                $mensaje = $t['2fa_activation_error'];
                $tipo_mensaje = 'error';
            }
        }
    } elseif ($accion === 'desactivar') {
        // A2: reautenticación con contraseña antes de desactivar 2FA
        $password = (string)($_POST['password'] ?? '');
        $stmtPass = $pdo->prepare('SELECT password_hash FROM usuarios WHERE id = ?');
        $stmtPass->execute([$_SESSION['id_usuario']]);
        $hashActual = $stmtPass->fetchColumn();

        if (!$hashActual || !password_verify($password, $hashActual)) {
            log_seguridad('2fa_desactivacion_fallida', $_SESSION['usuario'] ?? null, 'password_invalida');
            $mensaje = $t['err_current_password'];
            $tipo_mensaje = 'error';
        } else {
            try {
                $stmtU = $pdo->prepare('UPDATE usuarios SET totp_secret = NULL WHERE id = ?');
                $stmtU->execute([$_SESSION['id_usuario']]);
                $user['totp_secret'] = null;
                log_seguridad('2fa_desactivada', $_SESSION['usuario'] ?? null);
                $mensaje = $t['2fa_deactivated_ok'];
                $tipo_mensaje = 'success';
            } catch (Exception $e) {
                error_log('[EntregaWeb] configurar_2fa desactivacion error: ' . $e->getMessage());
                $mensaje = $t['2fa_deactivation_error'];
                $tipo_mensaje = 'error';
            }
        }
    }
}

$tiene_2fa = !empty($user['totp_secret']);
$secreto_nuevo = '';
$otpauth_uri = '';

if (!$tiene_2fa) {
    // Secreto pendiente persistido en sesión (no se regenera en cada render)
    if (empty($_SESSION['_totp_pendiente'])) {
        $_SESSION['_totp_pendiente'] = generar_totp_secret();
    }
    $secreto_nuevo = $_SESSION['_totp_pendiente'];
    $otpauth_uri = generar_otpauth_uri($user['username'], $secreto_nuevo);
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['2fa_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <section class="card card--narrow card--center">
        <h2 class="card-title"><?= $t['2fa_title'] ?></h2>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= h($tipo_mensaje) ?>" role="alert"><?= h($mensaje) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'csrf'): ?>
            <div class="alert alert-error" role="alert"><?= h($t['err_csrf']) ?></div>
        <?php endif; ?>

        <p>
            <?php if ($tiene_2fa): ?>
                <span class="badge badge-success"><?= $t['2fa_status_active'] ?></span>
            <?php else: ?>
                <span class="badge badge-secondary"><?= $t['2fa_status_inactive'] ?></span>
            <?php endif; ?>
        </p>

        <?php if (!$tiene_2fa): ?>
            <div class="hint">
                <p><?= $t['2fa_instructions'] ?></p>
                <p><strong><?= $t['2fa_warning_save'] ?></strong></p>
            </div>

            <form method="post" action="configurar_2fa.php?lang=<?= h($idioma) ?>" class="form">
                <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">
                <input type="hidden" name="accion" value="activar">

                <div class="field">
                    <span><?= $t['2fa_secret_label'] ?></span>
                    <code><?= h(chunk_split($secreto_nuevo, 4, ' ')) ?></code>
                </div>

                <div class="field">
                    <span><?= $t['2fa_qr_uri_label'] ?></span>
                    <code style="word-break: break-all;"><?= h($otpauth_uri) ?></code>
                </div>

                <label class="field">
                    <span><?= $t['2fa_verify_label'] ?></span>
                    <input name="totp_code" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code"
                           placeholder="000000" maxlength="6" required autofocus>
                </label>

                <button type="submit" class="btn btn-primary"><?= $t['2fa_activate_btn'] ?></button>
            </form>
        <?php else: ?>
            <form method="post" action="configurar_2fa.php?lang=<?= h($idioma) ?>" class="form">
                <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">
                <input type="hidden" name="accion" value="desactivar">
                <label class="field">
                    <span><?= $t['form_current_password'] ?></span>
                    <input name="password" type="password" autocomplete="current-password" required>
                </label>
                <button type="submit" class="btn btn-danger"><?= $t['2fa_deactivate_btn'] ?></button>
            </form>
        <?php endif; ?>
    </section>

    <footer class="page-footer">
        <a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a>
    </footer>
</main>
</body>
</html>

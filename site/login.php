<?php
/**
 * login.php
 * Formulario de inicio de sesión (Módulo de Login).
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas (ver seguridad.php y Manual_de_Programación.docx):
 *   - Token CSRF: $_SESSION['csrf_token'] oculto en el formulario; comparación constante
 *     con hash_equals en login_post.php (evita CSRF).
 *   - Saneamiento de usuario/contraseña (limpieza/trim, sin impresión en el formulario).
 *   - Hash falso para usuarios desconocidos (en login_post.php): el tiempo de respuesta
 *     es muy parecido sea el usuario o no (evita oráculos de enumeración).
 *   - Rate limiting basado en intentos fallidos + lockout por cuenta.
 *   - Retardos artificiales entre intentos (min(intentos,6) x 0.25 s).
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'idioma.php';

$idioma = obtener_idioma();
$t = t($idioma);

if (sesion_expirada()) {
    session_destroy();
}

$pendiente_2fa = !empty($_SESSION['pendiente_2fa']) && !empty($_SESSION['pendiente_2fa_usuario']);
$usuario_2fa = $pendiente_2fa ? $_SESSION['pendiente_2fa_usuario'] : '';
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $idioma === 'es' ? 'Acceso' : 'Access' ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <section class="card card--narrow card--center">
        <div class="hero-container">
            <div class="hero-icon">📦</div>
            <h1 class="hero-title"><?= $t['app_name'] ?></h1>
            <p class="hero-subtitle"><?= $t['app_subtitle'] ?></p>
        </div>

        <h2 class="card-title"><?= $t['login_title'] ?></h2>

        <?php
        $err = isset($_GET['error']) ? $_GET['error'] : null;
        $errores = [
            '1'     => $t['err_invalid_cred'],
            'bloqueado' => $t['err_blocked'],
            'csrf'  => $t['err_csrf'],
            'vacio' => $t['err_empty_user'],
            '2fa_invalido' => $t['err_2fa_invalid'],
            '2fa_requerido' => $t['err_2fa_required'],
        ];
        if ($err && array_key_exists((string)$err, $errores)) {
            echo '<div class="alert alert-error" role="alert">' . h($errores[(string)$err]) . '</div>';
        }
        ?>

        <form method="post" action="login_post.php?lang=<?= h($idioma) ?>" class="form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">

            <?php if ($pendiente_2fa): ?>
                <input type="hidden" name="usuario" value="<?= h($usuario_2fa) ?>">

                <div class="field">
                    <span><?= $t['username_label'] ?></span>
                    <strong><?= h($usuario_2fa) ?></strong>
                </div>

                <label class="field">
                    <span><?= $t['totp_code_label'] ?></span>
                    <input name="totp_code" type="text" inputmode="numeric" pattern="[0-9]*" autocomplete="one-time-code"
                           placeholder="<?= $t['totp_code_placeholder'] ?>" maxlength="6" required autofocus>
                    <small><?= $t['totp_code_help'] ?></small>
                </label>
            <?php else: ?>
                <label class="field">
                    <span><?= $t['username_label'] ?></span>
                    <input name="usuario" type="text" autocomplete="username"
                           placeholder="<?= $t['username_placeholder'] ?>" maxlength="60" required autofocus>
                </label>

                <label class="field">
                    <span><?= $t['password_label'] ?></span>
                    <input name="password" type="password" autocomplete="current-password"
                           placeholder="<?= $t['password_placeholder'] ?>" maxlength="100" required>
                </label>
            <?php endif; ?>

            <button type="submit" class="btn btn-primary"><?= $t['login_btn'] ?></button>
        </form>

        <div class="hint">
            <p><?= $t['security_active'] ?></p>
        </div>
    </section>

    <footer class="page-footer">
        <a href="index.php?lang=<?= h($idioma) ?>"><?= $t['back_home'] ?></a>
    </footer>
</main>
</body>
</html>
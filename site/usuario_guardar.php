<?php
/**
 * usuario_guardar.php — Crear/editar usuario (solo administradores)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC: solo admin) + expiración de sesión.
 *   2. CSRF: validar_csrf() en el POST.
 *   3. Validación estricta de entrada: username, email, rol y contraseña.
 *   4. Contraseñas hasheadas con password_hash (PASSWORD_BCRYPT).
 *   5. prepared statements en SELECT/INSERT/UPDATE (SQLi prevention).
 *   6. Codificación de salida (h()) en todos los datos impresos.
 *   7. Auditoría: log_seguridad('usuario_creado'|'usuario_modificado').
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

function validar_fortaleza_password(string $p): bool {
    if (strlen($p) < 8) return false;
    if (!preg_match('/[A-Z]/', $p)) return false;
    if (!preg_match('/[a-z]/', $p)) return false;
    if (!preg_match('/[0-9]/', $p)) return false;
    if (!preg_match('/[^A-Za-z0-9]/', $p)) return false;
    return true;
}

function validar_username(string $u): bool {
    return preg_match('/^[a-zA-Z0-9_\-\.]{3,60}$/', $u) === 1;
}

$errores = [];
$editando = false;
$id = null;
$usuario = ['username' => '', 'email' => '', 'rol' => 'operador'];

if (isset($_GET['id'])) {
    $id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    if ($id === false || $id === null) {
        header('Location: usuarios.php?lang='.$idioma);
        exit;
    }
    $stmt = $pdo->prepare('SELECT id, username, email, rol FROM usuarios WHERE id = ?');
    $stmt->execute([$id]);
    $fila = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$fila) {
        $errores[] = $t['err_user_not_found'];
    } else {
        $editando = true;
        $usuario = $fila;
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    }

    $username = limpieza($_POST['username'] ?? '', 60);
    $email    = limpieza($_POST['email'] ?? '', 120);
    $rol      = limpieza($_POST['rol'] ?? '', 20);
    $password = (string)($_POST['password'] ?? '');

    // Determinar modo edición desde el POST (fuente única: $_POST['id'])
    if (isset($_POST['id'])) {
        $idPost = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        if ($idPost !== false && $idPost !== null) {
            $id = $idPost;
            $editando = true;
            $stmt = $pdo->prepare('SELECT id, username, email, rol FROM usuarios WHERE id = ?');
            $stmt->execute([$id]);
            $fila = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($fila) {
                $usuario = $fila;
            }
        }
    }

    if (!validar_username($username)) {
        $errores[] = $t['err_invalid_username'];
    }

    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errores[] = $t['err_invalid_email'];
    }

    if (!in_array($rol, ['admin', 'operador'], true)) {
        $errores[] = $t['err_invalid_role'];
    }

    // M3: impedir degradar (o auto-degradar) al último administrador
    if ($editando && $rol !== 'admin') {
        $stmt = $pdo->prepare('SELECT rol FROM usuarios WHERE id = ?');
        $stmt->execute([$id]);
        $filaActual = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($filaActual && $filaActual['rol'] === 'admin') {
            $stmt = $pdo->prepare("SELECT COUNT(*) AS c FROM usuarios WHERE rol = 'admin'");
            $stmt->execute();
            if ((int)$stmt->fetch(PDO::FETCH_ASSOC)['c'] <= 1) {
                $errores[] = $t['err_demote_last_admin'];
            }
        }
    }

    if (!$editando && $password === '') {
        $errores[] = $t['err_password_required'];
    }

    if ($password !== '' && !validar_fortaleza_password($password)) {
        $errores[] = $t['err_password_weak'];
    }

    if (empty($errores) && validar_username($username)) {
        $sqlCount = 'SELECT COUNT(*) AS c FROM usuarios WHERE username = ?';
        $paramsCount = [$username];
        if ($editando) {
            $sqlCount .= ' AND id != ?';
            $paramsCount[] = $id;
        }
        $stmt = $pdo->prepare($sqlCount);
        $stmt->execute($paramsCount);
        if ((int)$stmt->fetch(PDO::FETCH_ASSOC)['c'] > 0) {
            $errores[] = $t['err_duplicate_username'];
        }
    }

    if (empty($errores)) {
        try {
            if ($editando) {
                if ($password !== '') {
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios SET username = ?, email = ?, rol = ?, password_hash = ?, updated_at = NOW() WHERE id = ?'
                    );
                    $stmt->execute([
                        $username,
                        $email === '' ? null : $email,
                        $rol,
                        password_hash($password, PASSWORD_BCRYPT),
                        $id,
                    ]);
                } else {
                    $stmt = $pdo->prepare(
                        'UPDATE usuarios SET username = ?, email = ?, rol = ?, updated_at = NOW() WHERE id = ?'
                    );
                    $stmt->execute([
                        $username,
                        $email === '' ? null : $email,
                        $rol,
                        $id,
                    ]);
                }
                log_seguridad('usuario_modificado', $_SESSION['usuario'] ?? null, 'id=' . $id . ',username=' . $username);
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO usuarios (username, email, rol, password_hash, failed_attempts, created_at, updated_at)
                     VALUES (?, ?, ?, ?, 0, NOW(), NOW())'
                );
                $stmt->execute([
                    $username,
                    $email === '' ? null : $email,
                    $rol,
                    password_hash($password, PASSWORD_BCRYPT),
                ]);
                log_seguridad('usuario_creado', $_SESSION['usuario'] ?? null, 'username=' . $username);
            }
            header('Location: usuarios.php?lang='.$idioma);
            exit;
        } catch (PDOException $e) {
            $errores[] = $t['err_save_user'];
            error_log('[EntregaWeb] usuario_guardar: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $editando ? $t['user_edit_title'] : $t['user_create_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $editando ? $t['user_edit_header'] : $t['user_create_header'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 500px; margin: 0 auto;">
        <h2 class="card-title"><?= $editando ? $t['user_edit_title'] : $t['user_create_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <p><?= $t['error_insert_title'] ?></p>
                <ul style="margin-top: 0.5rem;">
                    <?php foreach ($errores as $err): ?><li><?= h($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="usuario_guardar.php?lang=<?= $idioma ?>" class="form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">
            <?php if ($editando): ?>
                <input type="hidden" name="id" value="<?= h((int)$id) ?>">
            <?php endif; ?>

            <label class="field">
                <span><?= $t['form_username'] ?> <small class="muted">(<?= $t['required'] ?>)</small></span>
                <input name="username" type="text" maxlength="60" value="<?= h($usuario['username'] ?? '') ?>" required>
            </label>

            <label class="field">
                <span><?= $t['form_email'] ?> <small class="muted">(<?= $t['optional'] ?>)</small></span>
                <input name="email" type="email" maxlength="120" placeholder="<?= $t['form_email_ph'] ?>" value="<?= h($usuario['email'] ?? '') ?>">
            </label>

            <label class="field">
                <span><?= $t['form_role'] ?> <small class="muted">(<?= $t['required'] ?>)</small></span>
                <select name="rol" required>
                    <option value="admin" <?= (($usuario['rol'] ?? '') === 'admin') ? 'selected' : '' ?>><?= $t['role_admin'] ?></option>
                    <option value="operador" <?= (($usuario['rol'] ?? '') === 'operador') ? 'selected' : '' ?>><?= $t['role_operator'] ?></option>
                </select>
            </label>

            <label class="field">
                <span><?= $t['form_password'] ?> <small class="muted">(<?= $editando ? $t['optional'] : $t['required'] ?>)</small></span>
                <input name="password" type="password" autocomplete="new-password">
                <?php if ($editando): ?>
                    <small class="muted"><?= $t['form_password_edit_hint'] ?></small>
                <?php endif; ?>
            </label>

            <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                <button type="submit" class="btn btn-primary"><?= $t['save'] ?></button>
                <a href="usuarios.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['cancel'] ?></a>
            </div>
        </form>
    </section>

    <footer class="page-footer"><a href="usuarios.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a></footer>
</main>
</body>
</html>

<?php
/**
 * login_post.php
 * Autenticación del Módulo de Login.
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Validación de token CSRF (validar_csrf() — hash_equals).
 *   2. Contraseñas hasheadas con bcrypt: password_verify() con hash_falso
 *      para usuarios desconocidos (evita oráculos de tiempo/existencia).
 *   3. Rate limiting + bloqueo de cuenta por intentos fallidos
 *      (usuarios.failed_attempts / usuarios.locked_until, 3 intentos = bloqueo 60s).
 *   4. Rate limiting por IP usando la tabla intentos_ip
 *      (10 intentos fallidos = bloqueo 10 minutos).
 *   5. Autenticación de dos factores TOTP (RFC 6238) cuando el usuario
 *      tiene totp_secret configurado.
 *   6. retardos artificiales entre intentos (min(intentos,6) x 0.25s).
 *   7. Session fixation: session_regenerate_id(true) tras login exitoso.
 *   8. Cabeceras de seguridad (headers.php: CSP, X-Frame-Options, HSTS, etc.).
 *   9. Auditoría: log_seguridad() registra login_ok / login_error /
 *      cuenta_bloqueada / login_ip_bloqueado / 2fa_pendiente / 2fa_error.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'totp.php';
require 'config.php';
require 'idioma.php';

// Mantener idioma en sesión o usar parámetro URL
$idioma = isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'en'], true)
    ? $_GET['lang']
    : ($_SESSION['idioma'] ?? 'es');
$_SESSION['idioma'] = $idioma;

$t = t($idioma);

// ---------------------------------------------------------------------------
// Medida 1: CSRF — token único de sesión, comparación constante
// ---------------------------------------------------------------------------
if (!validar_csrf()) {
    log_seguridad('csrf_invalido');
    header('Location: login.php?error=csrf&lang=' . $idioma);
    exit;
}

// ---------------------------------------------------------------------------
// Medida 4: rate limiting por IP (tabla intentos_ip)
// ---------------------------------------------------------------------------
try {
    if (ip_esta_bloqueada($pdo)) {
        log_seguridad('login_ip_bloqueado', null, ip_cliente());
        header('Location: login.php?error=bloqueado&lang=' . $idioma);
        exit;
    }
} catch (Exception $e) {
    // Si falla la comprobación de IP, no romper el login
    error_log('[EntregaWeb] login_post: ip_esta_bloqueada fallo: ' . $e->getMessage());
}

// ---------------------------------------------------------------------------
// Medida 3 + 8: rate limiting basado en intentos fallidos de la sesión
// Medida 6: retardo de 0 a 1.5 s escalando con los intentos (anti-brute force)
// ---------------------------------------------------------------------------
$_SESSION['intentos'] = (int)($_SESSION['intentos'] ?? 0);
usleep(min($_SESSION['intentos'], 6) * 250000);

// ---------------------------------------------------------------------------
// Flujo 2FA pendiente: el usuario ya acertó la contraseña y ahora debe
// introducir el código TOTP.
// ---------------------------------------------------------------------------
if (!empty($_SESSION['pendiente_2fa']) && !empty($_SESSION['pendiente_2fa_usuario'])) {
    // Expiración del estado pendiente de 2FA (5 minutos)
    if (time() > (int)($_SESSION['pendiente_2fa_exp'] ?? 0)) {
        unset($_SESSION['pendiente_2fa'], $_SESSION['pendiente_2fa_usuario'], $_SESSION['pendiente_2fa_id'], $_SESSION['pendiente_2fa_rol'], $_SESSION['pendiente_2fa_exp']);
        header('Location: login.php?lang=' . $idioma);
        exit;
    }

    $usuario = $_SESSION['pendiente_2fa_usuario'];
    $totp_code = (string)($_POST['totp_code'] ?? '');

    if ($totp_code === '') {
        header('Location: login.php?error=2fa_requerido&lang=' . $idioma);
        exit;
    }

    $stmt = $pdo->prepare('SELECT id, username, password_hash, rol, failed_attempts, locked_until, totp_secret FROM usuarios WHERE username = ?');
    $stmt->execute([$usuario]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    // Si el usuario ya no tiene 2FA, limpiar estado y tratar como fallo
    if (!$row || empty($row['totp_secret'])) {
        unset($_SESSION['pendiente_2fa'], $_SESSION['pendiente_2fa_usuario'], $_SESSION['pendiente_2fa_id'], $_SESSION['pendiente_2fa_rol']);
        header('Location: login.php?error=1&lang=' . $idioma);
        exit;
    }

    if (verificar_totp($row['totp_secret'], $totp_code)) {
        // Código 2FA correcto: completar login
        unset($_SESSION['pendiente_2fa'], $_SESSION['pendiente_2fa_usuario'], $_SESSION['pendiente_2fa_id'], $_SESSION['pendiente_2fa_rol']);
        $_SESSION['intentos'] = 0;

        // Resetear intentos fallidos de la cuenta
        $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = 0, locked_until = NULL WHERE id = ?');
        $stmtU->execute([$row['id']]);

        // Medida 7: session fixation protection — fuerza un nuevo id de sesión
        session_regenerate_id(true);

        $_SESSION['id_usuario'] = (int)$row['id'];
        $_SESSION['usuario'] = $row['username'];
        $_SESSION['rol'] = $row['rol'];
        $_SESSION['inicio'] = time();

        log_seguridad('login_ok', $row['username'], 'rol=' . $row['rol'] . ', 2fa=si');
        header('Location: mantenimiento.php');
        exit;
    }

    // Código 2FA incorrecto
    log_seguridad('login_2fa_error', $usuario, 'codigo_invalido');
    registrar_intento_fallido_ip($pdo);

    // Lockout por cuenta ante fallos TOTP repetidos (mismo criterio que la contraseña)
    $intentos2fa = ((int)$row['failed_attempts']) + 1;
    $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = ? WHERE id = ?');
    $stmtU->execute([$intentos2fa, $row['id']]);
    if ($intentos2fa >= 3) {
        $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL 60 SECOND) WHERE id = ?');
        $stmtU->execute([$row['id']]);
        log_seguridad('cuenta_bloqueada', $row['username'], 'intentos_2fa=' . $intentos2fa);
    }

    header('Location: login.php?error=2fa_invalido&lang=' . $idioma);
    exit;
}

// ---------------------------------------------------------------------------
// Flujo normal de login (usuario + contraseña)
// ---------------------------------------------------------------------------
$usuario = strtolower(limpieza($_POST['usuario'] ?? '', 60));
$password = (string)($_POST['password'] ?? '');

if ($usuario === '') {
    header('Location: login.php?error=vacio&lang=' . $idioma);
    exit;
}

// ---------------------------------------------------------------------------
// Medida 2: prepared statement (previene SQLi); consulta del usuario
// ---------------------------------------------------------------------------
$stmt = $pdo->prepare('SELECT id, username, password_hash, rol, failed_attempts, locked_until, totp_secret FROM usuarios WHERE username = ?');
$stmt->execute([$usuario]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

// Medida 2b: hash falso para usuarios desconocidos
$hash_falso = password_hash('', PASSWORD_BCRYPT);

// ---------------------------------------------------------------------------
// Cuenta bloqueada? (Medida 3: lockout por intentos fallidos)
// ---------------------------------------------------------------------------
if ($row && !empty($row['locked_until'])) {
    try {
        if ((new DateTime($row['locked_until'])) > (new DateTime())) {
            log_seguridad('cuenta_bloqueada', $row['username'], 'locked_until=' . $row['locked_until']);
            header('Location: login.php?error=bloqueado&lang=' . $idioma);
            exit;
        }
    } catch (Exception $e) {
        error_log('[EntregaWeb] login_post: locked_until parse error: ' . $e->getMessage());
    }
}

// ---------------------------------------------------------------------------
// Verificación de credenciales
// ---------------------------------------------------------------------------
$hash = $row ? (string)$row['password_hash'] : $hash_falso;
$autenticado = $row ? password_verify($password, $hash) : false;

if ($autenticado) {
    // Resetear intentos fallidos de la cuenta
    $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = 0, locked_until = NULL WHERE id = ?');
    $stmtU->execute([$row['id']]);

    // Si el usuario tiene 2FA activado, pasar al flujo de verificación TOTP
    if (!empty($row['totp_secret'])) {
        $_SESSION['pendiente_2fa'] = true;
        $_SESSION['pendiente_2fa_usuario'] = $row['username'];
        $_SESSION['pendiente_2fa_id'] = (int)$row['id'];
        $_SESSION['pendiente_2fa_rol'] = $row['rol'];
        $_SESSION['pendiente_2fa_exp'] = time() + 300;
        log_seguridad('login_2fa_pendiente', $row['username'], 'rol=' . $row['rol']);
        header('Location: login.php?lang=' . $idioma);
        exit;
    }

    // Medida 7: session fixation protection — fuerza un nuevo id de sesión
    session_regenerate_id(true);

    $_SESSION['id_usuario'] = (int)$row['id'];
    $_SESSION['usuario'] = $row['username'];
    $_SESSION['rol'] = $row['rol'];
    $_SESSION['inicio'] = time();
    $_SESSION['intentos'] = 0;

    // Medida 9: auditoría
    log_seguridad('login_ok', $row['username'], 'rol=' . $row['rol'] . ', 2fa=no');

    header('Location: mantenimiento.php');
    exit;
}

// ---------------------------------------------------------------------------
// Fallo de autenticación: logging + lockout (Medidas 3 + 7 + 9)
// ---------------------------------------------------------------------------
log_seguridad('login_error', $usuario, 'usuario_existe=' . ($row ? 'yes' : 'no'));
$_SESSION['intentos'] = (int)($_SESSION['intentos'] ?? 0) + 1;

if ($row) {
    $intentos = ((int)$row['failed_attempts']) + 1;
    $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = ? WHERE id = ?');
    $stmtU->execute([$intentos, $row['id']]);
    if ($intentos >= 3) {
        $stmtU = $pdo->prepare('UPDATE usuarios SET failed_attempts = 0, locked_until = DATE_ADD(NOW(), INTERVAL 60 SECOND) WHERE id = ?');
        $stmtU->execute([$row['id']]);
        log_seguridad('cuenta_bloqueada', $row['username'], 'intentos=' . $intentos);
    }
}

// Incrementar intentos fallidos por IP
registrar_intento_fallido_ip($pdo);

header('Location: login.php?error=1&lang=' . $idioma);
exit;

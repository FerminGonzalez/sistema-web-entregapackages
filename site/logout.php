<?php
/**
 * logout.php
 * Cerrar sesión.
 * Sistema dual: Español / Inglés
 *
 * Medidas implementadas:
 *   - Auditoría: log_seguridad('logout', usuario).
 *   - Destrucción de la sesión + invalidación de la cookie de sesión.
 *   - Cookie de sesión con parámetros Secure, HttpOnly, SameSite.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'config.php';
require 'idioma.php';

// Mantener idioma antes de destruir sesión
$idioma = isset($_GET['lang']) && in_array($_GET['lang'], ['es', 'en'], true)
    ? $_GET['lang']
    : ($_SESSION['idioma'] ?? 'es');

$usuario = $_SESSION['usuario'] ?? null;
log_seguridad('logout', $usuario);

// Configurar parámetros de cookie de sesión seguros
$cookieParams = session_get_cookie_params();
$secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
          (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

session_destroy();

// Invalidar cookie de sesión con parámetros seguros (Secure, HttpOnly, SameSite=Strict)
if (isset($_COOKIE[session_name()])) {
    setcookie(
        session_name(),
        '',
        [
            'expires' => time() - 42000,
            'path' => '/',
            'domain' => $cookieParams['domain'] ?? '',
            'secure' => $secure,           // Solo HTTPS cuando la conexión lo es
            'httponly' => true,            // No accesible vía JavaScript
            'samesite' => 'Strict'         // Previene CSRF
        ]
    );
}
header('Location: login.php?lang=' . $idioma);
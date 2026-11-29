<?php
/**
 * session_config.php
 * Configuración de sesión segura para todo el sitio.
 *
 * Medidas de seguridad:
 *   - HttpOnly: Cookie no accesible vía JavaScript (previene XSS robando session ID)
 *   - Secure: Cookie solo se envía por HTTPS
 *   - SameSite=Strict: Previene CSRF
 *   - Path=/: Cookie solo válida para este dominio
 */

// Determinar si la conexión es HTTPS (considerando proxies)
$secure = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ||
          (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https');

// Configurar parámetros de cookie de sesión
session_set_cookie_params([
    'lifetime' => 0,                          // Cookie de sesión (se borra al cerrar browser)
    'path' => '/',
    'domain' => '',
    'secure' => $secure,                      // Solo HTTPS cuando la conexión lo es
    'httponly' => true,                       // No accesible vía JS
    'samesite' => 'Strict'                    // Previene CSRF
]);

// Otras configuraciones de sesión recomendadas
ini_set('session.use_strict_mode', '1');      // Rechazar session IDs no generados por el servidor
ini_set('session.cookie_lifetime', '0');      // Cookie de sesión, no persistente
ini_set('session.use_only_cookies', '1');     // Solo usar cookies, no URLs

// Iniciar sesión después de configurar parámetros
session_start();
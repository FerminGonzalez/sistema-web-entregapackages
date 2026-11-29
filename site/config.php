<?php
/**
 * config.php
 * Conexión a la base de datos del sistema Entrega de Paquetes (Web).
 *
 * Medidas de seguridad implementadas en el sitio:
 *   - PDO con prepared statements reales: PDO::ATTR_EMULATE_PREPARES => false.
 *     Previene inyecciones SQL en todos los inserts/updates/deletes.
 *   - Credenciales cargadas desde archivo .env o hardcodeadas como fallback.
 *   - Errores de conexión: mensaje genérico al usuario; detalle en el log de errores.
 *   - Conexión desde 127.0.0.1 (el bind-address del servidor portátil ya está restringido a loopback).
 *   - Transacciones y excepciones activadas; todo el logging de seguridad va a seguridad_log.
 *
 * Ver Manual_de_Programación.docx para la guía completa de cada medida.
 */

// Cargar variables de entorno desde archivo .env si existe
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        // Ignorar comentarios
        if (strpos(trim($line), '#') === 0) continue;

        // Parsear líneas clave=valor
        list($key, $value) = array_map('trim', explode('=', $line, 2));
        if (!array_key_exists($key, $_SERVER) && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

try {
    // Cargar credenciales desde variables de entorno (sin fallbacks hardcodeados)
    $dbHost = $_ENV['DB_HOST'] ?? $_SERVER['DB_HOST'] ?? '127.0.0.1';
    $dbPort = $_ENV['DB_PORT'] ?? $_SERVER['DB_PORT'] ?? '3306';
    $dbName = $_ENV['DB_NAME'] ?? $_SERVER['DB_NAME'] ?? 'EntregaPaquetes';
    $dbUser = $_ENV['DB_USER'] ?? $_SERVER['DB_USER'] ?? null;
    $dbPass = $_ENV['DB_PASS'] ?? $_SERVER['DB_PASS'] ?? null;

    if ($dbUser === null || $dbUser === '' || $dbPass === null || $dbPass === '') {
        error_log('[EntregaWeb] Faltan credenciales DB_USER/DB_PASS en el archivo .env');
        die('Error de configuración del servidor.');
    }

    $pdo = new PDO(
        "mysql:host={$dbHost};port={$dbPort};dbname={$dbName};charset=utf8mb4",
        $dbUser,
        $dbPass,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false, // prepared statements reales (previene SQLi)
            PDO::ATTR_STRINGIFY_FETCHES => false, // tipos de datos fieles a la BD
        ]
    );
} catch (PDOException $e) {
    // Detalle del error solo en el log; al usuario se le muestra algo genérico
    error_log('[EntregaWeb] Fallo de conexión a la BD: ' . $e->getMessage());
    die('Error de conexión a la base de datos.');
}
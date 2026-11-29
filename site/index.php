<?php
/**
 * index.php — Página de inicio del sistema web Entrega de Paquetes.
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad:
 *   - session_start() para mantener sesiones autenticadas.
 *   - headers.php (CSP, X-Frame-Options, etc.).
 *   - h() en los datos impresos.
 */

require 'session_config.php';
require 'headers.php';
require 'seguridad.php';
require 'idioma.php';

// Mantener idioma en sesión o usar parámetro URL
$idioma = obtener_idioma();
$t = t($idioma);
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['app_subtitle'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['app_subtitle'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 600px; margin: 0 auto 2rem;">
        <div class="hero-container" style="margin-bottom: 1.5rem;">
            <div class="hero-icon" style="background: var(--color-primary); margin: 0 auto 1rem;">📦</div>
            <h1 style="font-size: 1.75rem; margin-bottom: 0.5rem;"><?= $t['app_name'] ?></h1>
            <p style="color: var(--color-text-muted); font-size: 1rem;"><?= $t['data_protected'] ?? 'Gestión profesional con medidas de seguridad avanzadas' ?></p>
        </div>

        <div style="display: grid; gap: 1rem; margin-bottom: 2rem;">
            <div class="feature-card">
                <strong>✓ <?= $t['feature_auth'] ?></strong>
                <p><?= $t['feature_auth_desc'] ?></p>
            </div>
            <div class="feature-card">
                <strong>✓ <?= $t['feature_threats'] ?></strong>
                <p><?= $t['feature_threats_desc'] ?></p>
            </div>
            <div class="feature-card">
                <strong>✓ <?= $t['feature_audit'] ?></strong>
                <p><?= $t['feature_audit_desc'] ?></p>
            </div>
        </div>

        <div style="text-align: center;">
            <a href="login.php?lang=<?= $idioma ?>" class="btn btn-primary" style="font-size: 1.1rem; padding: 0.75rem 2rem;">
                <?= $t['login_title'] ?> →
            </a>
        </div>
    </section>

    <footer class="page-footer">
        <p style="font-size: 0.9rem; color: var(--color-text-muted);">
            <?= $t['app_name'] ?> &copy; 2026
        </p>
    </footer>
</main>
</body>
</html>
<?php
/**
 * flash.php — Mensajes flash de sesión.
 *
 * Feedback de éxito/error tras una redirección (patrón PRG):
 *   flash_set('success', 'Registro guardado');
 *   header('Location: mantenimiento.php');
 * Luego, en la página de destino: <?= flash_render() ?>
 *
 * Debe incluirse DESPUÉS de seguridad.php (usa h()).
 */

/**
 * Agrega un mensaje flash a la sesión.
 * @param string $tipo    'success' | 'error' | 'info'
 * @param string $mensaje Texto del mensaje
 */
function flash_set(string $tipo, string $mensaje): void
{
    if (!isset($_SESSION['_flash'])) {
        $_SESSION['_flash'] = [];
    }
    $_SESSION['_flash'][] = ['tipo' => $tipo, 'mensaje' => $mensaje];
}

/**
 * Devuelve (y limpia) los mensajes flash pendientes.
 * @return array<int, array{tipo:string, mensaje:string}>
 */
function flash_get(): array
{
    $flashes = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $flashes;
}

/**
 * Renderiza los mensajes flash pendientes como HTML.
 */
function flash_render(): string
{
    $html = '';
    foreach (flash_get() as $f) {
        $tipo = $f['tipo'] ?? 'info';
        $clase = $tipo === 'error' ? 'alert-error' : ($tipo === 'success' ? 'alert-success' : 'alert-info');
        $html .= '<div class="alert ' . $clase . '" role="alert">' . h($f['mensaje'] ?? '') . '</div>' . "\n";
    }
    return $html;
}

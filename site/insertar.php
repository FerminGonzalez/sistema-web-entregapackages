<?php
/**
 * insertar.php — Insertar camionero (Módulo de Mantenimiento)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC: admin/operador) + expiración de sesión.
 *   2. CSRF: validar_csrf() (token de sesión con hash_equals).
 *   3. Validación estricta de entrada: validar_cedula (formato d-XXX-XXXX),
 *      validar_telef, validar_provincia (contra provincia table),
 *      validar_numerico (numcasa), validar_salario (decimal).
 *   4. Saneamiento: limpieza() (trim + strip_tags + longitud máxima) para los
 *      campos de texto; preg_replace de control chars invisibles.
 *   5. prepared statement INSERT (previene SQLi).
 *   6. catch PDOException: mensaje genérico + error_log.
 *   7. Auditoría: log_seguridad('insertar_cami', usuario, cedula) en seguridad_log.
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

$errores = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // ------------------------------------------------------------------
    // Medida 2: validación de token CSRF
    // ------------------------------------------------------------------
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    }

    // ------------------------------------------------------------------
    // Medidas 3 + 4: validación y saneamiento de entrada
    // ------------------------------------------------------------------
    $cedula    = limpieza($_POST['cedula'] ?? '', 13);
    $pnombre   = limpieza($_POST['pnombre'] ?? '', 10);
    $snombre   = limpieza($_POST['snombre'] ?? '', 10);
    $papellido = limpieza($_POST['papellido'] ?? '', 12);
    $sapellido = limpieza($_POST['sapellido'] ?? '', 12);
    $telef     = limpieza($_POST['telef'] ?? '', 15);
    $provincia = limpieza($_POST['provincia'] ?? '', 15);
    $distrito  = limpieza($_POST['distrito'] ?? '', 15);
    $corregim  = limpieza($_POST['corregim'] ?? '', 15);
    $calleave  = limpieza($_POST['calleave'] ?? '', 15);
    $numcasa   = limpieza($_POST['numcasa'] ?? '', 4);
    $salario   = limpieza($_POST['salario'] ?? '', 8);

    if (!validar_cedula($cedula)) {
        $errores[] = $t['err_invalid_cedula'];
    }
    if (!preg_match('/^[A-Za-z ]{2,10}$/', $pnombre) && $pnombre !== '') {
        $errores[] = $t['err_invalid_pnombre'];
    }
    if (!preg_match('/^[A-Za-z ]{2,10}$/', $snombre) && $snombre !== '') {
        $errores[] = $t['err_invalid_snombre'];
    }
    if (!preg_match('/^[A-Za-z ]{2,12}$/', $papellido) && $papellido !== '') {
        $errores[] = $t['err_invalid_papellido'];
    }
    if (!preg_match('/^[A-Za-z ]{2,12}$/', $sapellido) && $sapellido !== '') {
        $errores[] = $t['err_invalid_sapellido'];
    }
    if (!validar_telef($telef)) {
        $errores[] = $t['err_invalid_phone'];
    }
    if (!validar_provincia($pdo, $provincia)) {
        $errores[] = $t['err_invalid_province'];
    }
    if ($distrito === '' || $corregim === '' || $calleave === '') {
        $errores[] = $t['err_missing_fields'];
    }
    if (!validar_numerico($numcasa)) {
        $errores[] = $t['err_invalid_numcasa'];
    }
    if (!validar_salario($salario)) {
        $errores[] = $t['err_invalid_salary'];
    }

    if (empty($errores)) {
        // ------------------------------------------------------------------
        // Medida 5: prepared statement INSERT
        // ------------------------------------------------------------------
        $stmt = $pdo->prepare(
            'INSERT INTO camionero (cedula, pnombre, snombre, papellido, sapellido, telef, provincia, distrito, corregim, calleave, numcasa, salario)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        try {
            $stmt->execute([
                $cedula, $pnombre, $snombre, $papellido, $sapellido,
                $telef, $provincia, $distrito, $corregim, $calleave,
                (int)$numcasa, (float)$salario,
            ]);

            // ----------------------------------------------------------------
            // Medida 7: auditoría
            // ----------------------------------------------------------------
            log_seguridad('insertar_cami', $_SESSION['usuario'], 'cedula=' . $cedula);

            flash_set('success', $t['msg_driver_inserted']);
            header('Location: mantenimiento.php?lang=' . $idioma);
            exit;
        } catch (PDOException $e) {
            // ----------------------------------------------------------------
            // Medida 6: mensaje genérico + log detallado en el servidor
            // ----------------------------------------------------------------
            $errores[] = $t['err_duplicate'];
            error_log('[EntregaWeb] insertar_cami: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['insert_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['insert_header'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 500px; margin: 0 auto;">
        <h2 class="card-title"><?= $t['insert_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <p><?= $t['error_insert_title'] ?></p>
                <ul style="margin-top: 0.5rem;">
                    <?php foreach ($errores as $err): ?><li><?= h($err) ?></li><?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="post" action="insertar.php?lang=<?= $idioma ?>" class="form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">

            <div style="display: grid; gap: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_cedula'] ?></span>
                        <input name="cedula" type="text" placeholder="<?= $t['form_cedula_ph'] ?>" maxlength="13" value="<?= h($cedula ?? '') ?>" required>
                    </label>
                    <label class="field">
                        <span><?= $t['form_pnombre'] ?></span>
                        <input name="pnombre" type="text" maxlength="10" value="<?= h($pnombre ?? '') ?>" required>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_snombre'] ?></span>
                        <input name="snombre" type="text" maxlength="10" value="<?= h($snombre ?? '') ?>">
                    </label>
                    <label class="field">
                        <span><?= $t['form_papellido'] ?></span>
                        <input name="papellido" type="text" maxlength="12" value="<?= h($papellido ?? '') ?>" required>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_sapellido'] ?></span>
                        <input name="sapellido" type="text" maxlength="12" value="<?= h($sapellido ?? '') ?>">
                    </label>
                    <label class="field">
                        <span><?= $t['form_phone'] ?></span>
                        <input name="telef" type="text" placeholder="<?= $t['form_phone_ph'] ?>" maxlength="15" value="<?= h($telef ?? '') ?>" required>
                    </label>
                </div>
            </div>

            <label class="field">
                <span><?= $t['form_province'] ?></span>
                <select name="provincia" required>
                    <option value=""><?= $t['form_province_ph'] ?></option>
                    <?php foreach ($pdo->query('SELECT nombre FROM provincia ORDER BY codprov') as $row): ?>
                        <option value="<?= h($row['nombre']) ?>" <?= (isset($provincia) && $provincia === $row['nombre']) ? 'selected' : '' ?>>
                            <?= h($row['nombre']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="field">
                <span><?= $t['form_district'] ?></span>
                <input name="distrito" type="text" maxlength="15" value="<?= h($distrito ?? '') ?>" required>
            </label>

            <label class="field">
                <span><?= $t['form_corregim'] ?></span>
                <input name="corregim" type="text" maxlength="15" value="<?= h($corregim ?? '') ?>" required>
            </label>

            <label class="field">
                <span><?= $t['form_street'] ?></span>
                <div style="display: flex; gap: 0.5rem;">
                    <input name="calleave" type="text" maxlength="15" value="<?= h($calleave ?? '') ?>" placeholder="<?= $t['form_street_ph'] ?>" required style="flex: 1;">
                    <input name="numcasa" type="text" maxlength="4" value="<?= h($numcasa ?? '') ?>" placeholder="<?= $t['form_numcasa'] ?>" required style="width: 80px;">
                </div>
            </label>

            <label class="field">
                <span><?= $t['form_salary'] ?></span>
                <input name="salario" type="number" step="0.01" min="0" placeholder="<?= $t['form_salary_ph'] ?>" value="<?= h($salario ?? '') ?>" required>
            </label>

            <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                <button type="submit" class="btn btn-primary"><?= $t['save'] ?></button>
                <a href="mantenimiento.php?lang=<?= $idioma ?>" class="btn btn-secondary"><?= $t['cancel'] ?></a>
            </div>
        </form>
    </section>

    <footer class="page-footer"><a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a></footer>
</main>
</body>
</html>
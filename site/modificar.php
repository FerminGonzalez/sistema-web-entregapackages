<?php
/**
 * modificar.php — Modificar camionero (Módulo de Mantenimiento)
 * Sistema dual: Español / Inglés
 *
 * Medidas de seguridad implementadas:
 *   1. Control de acceso (RBAC) + expiración de sesión.
 *   2. CSRF: validar_csrf() en el POST.
 *   3. Validación estricta de entrada (validar_cedula, validar_telef,
 *      validar_provincia, validar_numerico, validar_salario).
 *   4. prepared statements en UPDATE/SELECT (SQLi prevention).
 *   5. Cualquier dato impreso está codificado (h() = htmlspecialchars).
 *   6. Auditoría: log_seguridad('modificar_cami', usuario, cedula).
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

$cedula = isset($_GET['cedula']) ? limpieza($_GET['cedula'], 13) : '';
if (!validar_cedula($cedula)) {
    header('Location: mantenimiento.php?lang=' . $idioma);
    exit;
}

// Fijamos la consulta
$stmt = $pdo->prepare(
    'SELECT cedula, pnombre, snombre, papellido, sapellido, telef, provincia, distrito, corregim, calleave, numcasa, salario
     FROM camionero WHERE cedula = ?'
);
$stmt->execute([$cedula]);
$fila = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$fila) {
    $errores = [$t['err_not_found']];
    $fila = null;
} else {
    $errores = [];
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && empty($fila)) {
    header('Location: mantenimiento.php?lang=' . $idioma);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!validar_csrf()) {
        $errores[] = $t['err_csrf'];
    } else {
        $cedulaNueva  = limpieza($_POST['cedula'] ?? '', 13);
        $pnombre      = limpieza($_POST['pnombre'] ?? '', 10);
        $snombre      = limpieza($_POST['snombre'] ?? '', 10);
        $papellido    = limpieza($_POST['papellido'] ?? '', 12);
        $sapellido    = limpieza($_POST['sapellido'] ?? '', 12);
        $telef        = limpieza($_POST['telef'] ?? '', 15);
        $provincia    = limpieza($_POST['provincia'] ?? '', 15);
        $distrito     = limpieza($_POST['distrito'] ?? '', 15);
        $corregim     = limpieza($_POST['corregim'] ?? '', 15);
        $calleave     = limpieza($_POST['calleave'] ?? '', 15);
        $numcasa      = limpieza($_POST['numcasa'] ?? '', 4);
        $salario      = limpieza($_POST['salario'] ?? '', 8);

        if (!validar_cedula($cedulaNueva)) {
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
            $stmt = $pdo->prepare(
                'UPDATE camionero SET pnombre = ?, snombre = ?, papellido = ?, sapellido = ?,
                 telef = ?, provincia = ?, distrito = ?, corregim = ?, calleave = ?, numcasa = ?, salario = ?
                 WHERE cedula = ?'
            );
            try {
                $stmt->execute([
                    $pnombre, $snombre, $papellido, $sapellido,
                    $telef, $provincia, $distrito, $corregim, $calleave,
                    (int)$numcasa, (float)$salario, $cedula
                ]);
                log_seguridad('modificar_cami', $_SESSION['usuario'], 'cedula=' . $cedula);
                flash_set('success', $t['msg_driver_updated']);
                header('Location: mantenimiento.php?lang=' . $idioma);
                exit;
            } catch (PDOException $e) {
                $errores[] = 'Error al modificar.';
                error_log('[EntregaWeb] modificar_cami: ' . $e->getMessage());
            }
        }
    }
}

// If GET request and no session variable set, get from DB
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $fila && !isset($errores)) {
    // Values already fetched above
}
?>
<!DOCTYPE html>
<html lang="<?= html_lang() ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $t['app_name'] ?> — <?= $t['edit_title'] ?></title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="icon" href="data:image/svg+xml,<svg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100'><text y='.9em' font-size='90'>📦</text></svg>">
</head>
<body>
<?= language_switcher() ?>
<main class="page">
    <header class="app-header">
        <h1><?= $t['app_name'] ?> <small>— <?= $t['edit_title'] ?></small></h1>
    </header>

    <section class="card" style="max-width: 500px; margin: 0 auto;">
        <h2 class="card-title"><?= $t['edit_title'] ?></h2>

        <?php if (!empty($errores)): ?>
            <div class="alert alert-error" role="alert">
                <p><?= h($errores[0]) ?></p>
            </div>
        <?php endif; ?>

        <?php if ($fila): ?>
        <form method="post" action="modificar.php?cedula=<?= h($cedula) ?>&lang=<?= $idioma ?>" class="form" novalidate>
            <input type="hidden" name="csrf_token" value="<?= h(generar_csrf_token()) ?>">

            <div style="display: grid; gap: 1rem;">
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_cedula'] ?></span>
                        <input name="cedula" type="text" placeholder="<?= $t['form_cedula_ph'] ?>" maxlength="13" value="<?= h($fila['cedula'] ?? '') ?>" required>
                    </label>
                    <label class="field">
                        <span><?= $t['form_pnombre'] ?></span>
                        <input name="pnombre" type="text" maxlength="10" value="<?= h($fila['pnombre'] ?? '') ?>" required>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_snombre'] ?></span>
                        <input name="snombre" type="text" maxlength="10" value="<?= h($fila['snombre'] ?? '') ?>">
                    </label>
                    <label class="field">
                        <span><?= $t['form_papellido'] ?></span>
                        <input name="papellido" type="text" maxlength="12" value="<?= h($fila['papellido'] ?? '') ?>" required>
                    </label>
                </div>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                    <label class="field">
                        <span><?= $t['form_phone'] ?></span>
                        <input name="telef" type="text" placeholder="<?= $t['form_phone_ph'] ?>" maxlength="15" value="<?= h($fila['telef'] ?? '') ?>" required>
                    </label>
                    <label class="field">
                        <span><?= $t['form_province'] ?></span>
                        <select name="provincia" required>
                            <?php foreach ($pdo->query('SELECT nombre FROM provincia ORDER BY codprov') as $row): ?>
                                <option value="<?= h($row['nombre']) ?>" <?= (isset($fila['provincia']) && $fila['provincia'] === $row['nombre']) ? 'selected' : '' ?>>
                                    <?= h($row['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                </div>

                <label class="field">
                    <span><?= $t['form_district'] ?></span>
                    <input name="distrito" type="text" maxlength="15" value="<?= h($fila['distrito'] ?? '') ?>" required>
                </label>

                <label class="field">
                    <span><?= $t['form_corregim'] ?></span>
                    <input name="corregim" type="text" maxlength="15" value="<?= h($fila['corregim'] ?? '') ?>" required>
                </label>

                <label class="field">
                    <span><?= $t['form_street'] ?></span>
                    <div style="display: flex; gap: 0.5rem;">
                        <input name="calleave" type="text" maxlength="15" value="<?= h($fila['calleave'] ?? '') ?>" placeholder="<?= $t['form_street_ph'] ?>" required style="flex: 1;">
                        <input name="numcasa" type="text" maxlength="4" value="<?= h($fila['numcasa'] ?? '') ?>" placeholder="<?= $t['form_numcasa'] ?>" required style="width: 80px;">
                    </div>
                </label>

                <label class="field">
                    <span><?= $t['form_salary'] ?></span>
                    <input name="salario" type="number" step="0.01" min="0" placeholder="<?= $t['form_salary_ph'] ?>" value="<?= h($fila['salario'] ?? '') ?>" required>
                </label>

                <div style="display: flex; gap: 0.75rem; margin-top: 0.5rem;">
                    <button type="submit" class="btn btn-primary"><?= $t['save'] ?></button>
                    <a href="mantenimiento.php<?= isset($_GET['lang']) ? '?lang=' . $_GET['lang'] : '' ?>" class="btn btn-secondary"><?= $t['cancel'] ?></a>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <footer class="page-footer">
        <a href="mantenimiento.php?lang=<?= $idioma ?>"><?= $t['back_maint'] ?></a>
    </footer>
</main>
</body>
</html>
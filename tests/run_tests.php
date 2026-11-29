<?php
/**
 * tests/run_tests.php — Pruebas unitarias ligeras (sin composer/PHPUnit).
 *
 * Cubre las funciones puras de seguridad (validación y saneamiento).
 * Ejecutar desde la raíz del proyecto:
 *     php tests/run_tests.php
 *
 * Salida: PASS/FAIL por caso + resumen. Código de salida 0 = todo OK.
 */

require __DIR__ . '/../site/seguridad.php';

$total = 0;
$pasadas = 0;
$fallidas = 0;
$fallos = [];

/**
 * @param string $desc Descripción del caso
 * @param bool   $cond Condición a comprobar
 */
function check(string $desc, bool $cond): void
{
    global $total, $pasadas, $fallidas, $fallos;
    $total++;
    if ($cond) {
        $pasadas++;
        echo "  [PASS] $desc\n";
    } else {
        $fallidas++;
        $fallos[] = $desc;
        echo "  [FAIL] $desc\n";
    }
}

echo "== h() — codificación HTML (XSS) ==\n";
check("escapa <script>", h('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;');
check("escapa comillas dobles", h('"a"') === '&quot;a&quot;');
check("escapa comillas simples", h("a'b") === 'a&#039;b');
check("cadena vacía", h('') === '');

echo "\n== limpieza() — saneamiento de entrada ==\n";
check("aplica trim", limpieza('  hola  ', 20) === 'hola');
check("elimina etiquetas", limpieza('<b>hola</b>', 20) === ' hola ');
check("trunca a longitud máxima", strlen(limpieza('abcdefghij', 5)) === 5);
check("maneja entrada no string", limpieza(null, 10) === '');

echo "\n== validar_cedula() ==\n";
check("válida 2-345-678", validar_cedula('2-345-678') === true);
check("válida 8-123-4567", validar_cedula('8-123-4567') === true);
check("inválida con letras", validar_cedula('a-123-456') === false);
check("inválida sin guiones", validar_cedula('2123456') === false);
check("inválida vacía", validar_cedula('') === false);

echo "\n== validar_telef() ==\n";
check("válido 6834-3333", validar_telef('6834-3333') === true);
check("válido 123-4567", validar_telef('123-4567') === true);
check("inválido texto", validar_telef('hola') === false);
check("inválido demasiado largo", validar_telef('12345-6789') === false);

echo "\n== validar_numerico() ==\n";
check("válido 123", validar_numerico('123') === true);
check("inválido negativo", validar_numerico('-5') === false);
check("inválido decimal", validar_numerico('1.5') === false);
check("inválido texto", validar_numerico('abc') === false);

echo "\n== validar_salario() ==\n";
check("válido 459.08", validar_salario('459.08') === true);
check("válido entero 1200", validar_salario('1200') === true);
check("inválido texto", validar_salario('abc') === false);
check("inválido 3 decimales", validar_salario('1.234') === false);

echo "\n== password_hash / password_verify (bcrypt) ==\n";
$hash = password_hash('Adm1n$EntregaWeb2026', PASSWORD_BCRYPT);
check("verify correcto", password_verify('Adm1n$EntregaWeb2026', $hash) === true);
check("verify incorrecto", password_verify('otra-clave', $hash) === false);

echo "\n=============================\n";
echo "Resultado: $pasadas / $total pasadas, $fallidas fallidas\n";
if ($fallidas > 0) {
    echo "Casos fallidos:\n";
    foreach ($fallos as $f) {
        echo "  - $f\n";
    }
    exit(1);
}
echo "TODAS LAS PRUEBAS PASARON.\n";
exit(0);

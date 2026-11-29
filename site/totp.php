<?php
/**
 * totp.php
 * Funciones TOTP (RFC 6238 / RFC 4648) con PHP puro.
 *
 * Implementación sin dependencias externas:
 *   - generar_totp_secret(): 16 bytes aleatorios codificados en base32.
 *   - base32_encode() / base32_decode(): alfabeto RFC 4648, sin padding.
 *   - verificar_totp($secret_b32, $codigo): ventana ±1 paso de 30 s.
 *   - generar_otpauth_uri($username, $secret_b32): URI otpauth://totp/...
 */

const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

/**
 * Codifica datos binarios en base32 (RFC 4648, mayúsculas, sin padding).
 */
function base32_encode($bin) {
    $len = strlen($bin);
    $out = '';
    $bits = 0;
    $val = 0;
    for ($i = 0; $i < $len; $i++) {
        $val = ($val << 8) | ord($bin[$i]);
        $bits += 8;
        while ($bits >= 5) {
            $out .= BASE32_ALPHABET[($val >> ($bits - 5)) & 31];
            $bits -= 5;
        }
    }
    if ($bits > 0) {
        $out .= BASE32_ALPHABET[($val << (5 - $bits)) & 31];
    }
    return $out;
}

/**
 * Decodifica una cadena base32 a datos binarios.
 * Devuelve false si la cadena contiene caracteres inválidos.
 */
function base32_decode($b32) {
    $b32 = strtoupper((string)$b32);
    $b32 = str_replace('=', '', $b32);
    $len = strlen($b32);
    $out = '';
    $bits = 0;
    $val = 0;
    for ($i = 0; $i < $len; $i++) {
        $pos = strpos(BASE32_ALPHABET, $b32[$i]);
        if ($pos === false) {
            return false;
        }
        $val = ($val << 5) | $pos;
        $bits += 5;
        if ($bits >= 8) {
            $out .= chr(($val >> ($bits - 8)) & 0xFF);
            $bits -= 8;
        }
    }
    return $out;
}

/**
 * Genera un secreto TOTP de 16 bytes aleatorios codificado en base32.
 */
function generar_totp_secret() {
    return base32_encode(random_bytes(16));
}

/**
 * Genera un código HOTP para un contador dado (RFC 4226).
 */
function generar_hotp($secret_bin, $counter) {
    // Contador de 64 bits big-endian
    $counter_bytes = '';
    $temp = $counter;
    for ($i = 7; $i >= 0; $i--) {
        $counter_bytes .= chr(($temp >> ($i * 8)) & 0xFF);
    }

    $hash = hash_hmac('sha1', $counter_bytes, $secret_bin, true);
    $offset = ord($hash[19]) & 0x0F;
    $binary = ((ord($hash[$offset]) & 0x7F) << 24) |
              ((ord($hash[$offset + 1]) & 0xFF) << 16) |
              ((ord($hash[$offset + 2]) & 0xFF) << 8) |
               (ord($hash[$offset + 3]) & 0xFF);
    $otp = $binary % 1000000;
    return str_pad((string)$otp, 6, '0', STR_PAD_LEFT);
}

/**
 * Verifica un código TOTP de 6 dígitos contra un secreto base32.
 * Acepta ventana de ±1 paso de 30 segundos.
 */
function verificar_totp($secret_b32, $codigo) {
    $secret_bin = base32_decode($secret_b32);
    if ($secret_bin === false || $secret_bin === '') {
        return false;
    }

    $codigo = preg_replace('/\s+/', '', (string)$codigo);
    if (!preg_match('/^\d{6}$/', $codigo)) {
        return false;
    }

    $counter = (int)floor(time() / 30);
    foreach ([-1, 0, 1] as $delta) {
        if (hash_equals(generar_hotp($secret_bin, $counter + $delta), $codigo)) {
            return true;
        }
    }
    return false;
}

/**
 * Genera el URI otpauth://totp/ para aplicaciones autenticadoras.
 */
function generar_otpauth_uri($username, $secret_b32) {
    return 'otpauth://totp/' . rawurlencode('EntregaPaquetes:' . $username)
         . '?secret=' . rawurlencode($secret_b32)
         . '&issuer=' . rawurlencode('EntregaPaquetes');
}

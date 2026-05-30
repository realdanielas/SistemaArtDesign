<?php

declare(strict_types=1);

const TFA_BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

function generateTfaSecret(int $length = 16): string
{
    if ($length < 16 || $length > 32) {
        throw InvalidArgumentException('La longitud del secreto debe estar entre 16 y 32 caracteres.');
    }

    $secret = '';
    $maxIndex = strlen(TFA_BASE32_ALPHABET) - 1;
    for ($i = 0; $i < $length; $i++) {
        $secret .= TFA_BASE32_ALPHABET[random_int(0, $maxIndex)];
    }

    return $secret;
}

function tfaBase32Decode(string $secret): string
{
    $secret = strtoupper(preg_replace('/\s+/', '', $secret) ?? '');
    if ($secret === '' || !preg_match('/^[A-Z2-7]+$/', $secret)) {
        throw InvalidArgumentException('Secreto Base32 invalido.');
    }

    $buffer = 0;
    $bitsLeft = 0;
    $decoded = '';

    foreach (str_split($secret) as $char) {
        $value = strpos(TFA_BASE32_ALPHABET, $char);
        if ($value === false) {
            throw InvalidArgumentException('Caracter Base32 no valido.');
        }

        $buffer = ($buffer << 5) | $value;
        $bitsLeft += 5;

        if ($bitsLeft >= 8) {
            $bitsLeft -= 8;
            $decoded .= chr(($buffer >> $bitsLeft) & 0xFF);
        }
    }

    return $decoded;
}

function getTotpCode(string $secret, ?int $timestamp = null, int $period = 30, int $digits = 6): string
{
    $timestamp ??= time();
    $counter = intdiv($timestamp, $period);
    $key = tfaBase32Decode($secret);
    $binaryCounter = pack('N*', 0, $counter);
    $hash = hash_hmac('sha1', $binaryCounter, $key, true);

    $offset = ord($hash[strlen($hash) - 1]) & 0x0F;
    $truncated = (
        ((ord($hash[$offset]) & 0x7F) << 24)
        | ((ord($hash[$offset + 1]) & 0xFF) << 16)
        | ((ord($hash[$offset + 2]) & 0xFF) << 8)
        | (ord($hash[$offset + 3]) & 0xFF)
    );

    $modulo = 10 ** $digits;

    return str_pad((string) ($truncated % $modulo), $digits, '0', STR_PAD_LEFT);
}

function verifyTotpCode(string $secret, string $code, int $window = 1, int $period = 30, int $digits = 6): bool
{
    $code = preg_replace('/\D/', '', $code) ?? '';
    if (strlen($code) !== $digits) {
        return false;
    }

    $timestamp = time();
    for ($i = -$window; $i <= $window; $i++) {
        $sliceTime = $timestamp + ($i * $period);
        if (hash_equals(getTotpCode($secret, $sliceTime, $period, $digits), $code)) {
            return true;
        }
    }

    return false;
}

function buildGoogleAuthenticatorOtpauthUrl(string $correo, string $secret, string $issuer = 'ArtDesign'): string
{
    $label = rawurlencode($issuer . ':' . $correo);
    $issuerParam = rawurlencode($issuer);
    $secretParam = rawurlencode($secret);

    return "otpauth://totp/{$label}?secret={$secretParam}&issuer={$issuerParam}";
}

function buildQrCodeImageUrl(string $otpauthUrl, int $size = 200): string
{
    return 'https://api.qrserver.com/v1/create-qr-code/?size=' . $size . 'x' . $size
        . '&data=' . urlencode($otpauthUrl);
}

<?php

namespace App\Services;

/**
 * Self-contained TOTP (RFC 6238) verifier — no new composer packages.
 * SHA-1, 30-second steps, 6 digits, base32 secrets, ±1 step window.
 * Persian/Arabic digits in the submitted code are normalized first.
 */
class TotpService
{
    public const STEP_SECONDS = 30;

    public const DIGITS = 6;

    public const WINDOW = 1;

    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    /** A fresh random secret (20 bytes → 32 base32 chars). */
    public static function generateSecret(int $bytes = 20): string
    {
        return self::base32Encode(random_bytes($bytes));
    }

    /** otpauth:// URL for the QR code in the admin panel. */
    public static function otpauthUrl(string $secret, string $account, string $issuer = 'SimPart'): string
    {
        $label = rawurlencode($issuer.':'.$account);

        return 'otpauth://totp/'.$label
            .'?secret='.$secret
            .'&issuer='.rawurlencode($issuer)
            .'&algorithm=SHA1&digits='.self::DIGITS.'&period='.self::STEP_SECONDS;
    }

    /** Verify a 6-digit code against the secret (±1 step window). */
    public static function verify(string $secret, string $code, int $window = self::WINDOW, ?int $at = null): bool
    {
        $code = self::normalizeCode($code);

        if (! preg_match('/^\d{6}$/', $code)) {
            return false;
        }

        $key = self::base32Decode($secret);

        if ($key === '') {
            return false;
        }

        $step = (int) floor(($at ?? time()) / self::STEP_SECONDS);

        for ($offset = -$window; $offset <= $window; $offset++) {
            if (hash_equals(self::codeAt($key, $step + $offset), $code)) {
                return true;
            }
        }

        return false;
    }

    /** The TOTP code for one time step (used by tests). */
    public static function codeAt(string $key, int $step): string
    {
        // 8-byte big-endian counter.
        $counter = pack('N*', 0, $step);
        $hash = hash_hmac('sha1', $counter, $key, true);
        $offset = ord($hash[19]) & 0x0f;
        $value = ((ord($hash[$offset]) & 0x7f) << 24)
            | ((ord($hash[$offset + 1]) & 0xff) << 16)
            | ((ord($hash[$offset + 2]) & 0xff) << 8)
            | (ord($hash[$offset + 3]) & 0xff);

        return str_pad((string) ($value % (10 ** self::DIGITS)), self::DIGITS, '0', STR_PAD_LEFT);
    }

    public static function normalizeCode(string $code): string
    {
        $code = strtr(trim($code), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ]);

        return preg_replace('/\s+/', '', $code) ?? '';
    }

    public static function base32Encode(string $data): string
    {
        $bits = '';
        foreach (str_split($data) as $char) {
            $bits .= str_pad(decbin(ord($char)), 8, '0', STR_PAD_LEFT);
        }

        $encoded = '';
        foreach (str_split($bits, 5) as $chunk) {
            $chunk = str_pad($chunk, 5, '0', STR_PAD_RIGHT);
            $encoded .= self::BASE32_ALPHABET[bindec($chunk)];
        }

        $padding = (8 - (strlen($encoded) % 8)) % 8;

        return $encoded.str_repeat('=', $padding);
    }

    public static function base32Decode(string $encoded): string
    {
        $encoded = strtoupper(rtrim($encoded, '='));
        $bits = '';

        foreach (str_split($encoded) as $char) {
            $position = strpos(self::BASE32_ALPHABET, $char);
            if ($position === false) {
                return '';
            }
            $bits .= str_pad(decbin($position), 5, '0', STR_PAD_LEFT);
        }

        $decoded = '';
        foreach (str_split($bits, 8) as $chunk) {
            if (strlen($chunk) === 8) {
                $decoded .= chr(bindec($chunk));
            }
        }

        return $decoded;
    }
}

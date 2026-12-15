<?php

namespace App\Support;

/**
 * Signed, URL-safe token that carries contact-assessment state between
 * requests when the session is not available (e.g. a new container).
 *
 * Format: base64url(json) . "." . base64url(hmac-sha256)
 * Unsigned or tampered tokens decode to null.
 */
class AssessmentToken
{
    public static function encode(array $state): string
    {
        $payload = self::base64UrlEncode(json_encode($state) ?: '{}');

        return $payload . '.' . self::sign($payload);
    }

    public static function decode(?string $token): ?array
    {
        if (!is_string($token) || trim($token) === '' || substr_count($token, '.') !== 1) {
            return null;
        }

        [$payload, $signature] = explode('.', $token, 2);
        if ($payload === '' || !hash_equals(self::sign($payload), $signature)) {
            return null;
        }

        $decoded = self::base64UrlDecode($payload);
        if ($decoded === null) {
            return null;
        }

        $data = json_decode($decoded, true);

        return is_array($data) ? $data : null;
    }

    private static function sign(string $payload): string
    {
        return self::base64UrlEncode(hash_hmac('sha256', 'contact-assessment|' . $payload, (string) config('app.key'), true));
    }

    private static function base64UrlEncode(string $value): string
    {
        return rtrim(strtr(base64_encode($value), '+/', '-_'), '=');
    }

    private static function base64UrlDecode(string $value): ?string
    {
        $padded = strtr($value, '-_', '+/');
        $mod = strlen($padded) % 4;
        if ($mod > 0) {
            $padded .= str_repeat('=', 4 - $mod);
        }
        $decoded = base64_decode($padded, true);

        return $decoded === false ? null : $decoded;
    }
}

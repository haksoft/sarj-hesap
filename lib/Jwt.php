<?php
declare(strict_types=1);

final class Jwt
{
    public static function encode(array $payload, string $secret, int $ttlDays = 30): string
    {
        $now = time();
        $payload['iat'] = $payload['iat'] ?? $now;
        $payload['exp'] = $payload['exp'] ?? ($now + ($ttlDays * 86400));

        $header = self::b64(['typ' => 'JWT', 'alg' => 'HS256']);
        $body = self::b64($payload);
        $sig = self::b64url(hash_hmac('sha256', $header . '.' . $body, $secret, true));
        return $header . '.' . $body . '.' . $sig;
    }

    public static function decode(string $token, string $secret): ?array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return null;
        }

        [$header, $body, $sig] = $parts;
        $expected = self::b64url(hash_hmac('sha256', $header . '.' . $body, $secret, true));
        if (!hash_equals($expected, $sig)) {
            return null;
        }

        $payload = json_decode(self::ub64($body), true);
        if (!is_array($payload)) {
            return null;
        }
        if (isset($payload['exp']) && time() >= (int) $payload['exp']) {
            return null;
        }

        return $payload;
    }

    private static function b64(array $data): string
    {
        return self::b64url(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }

    private static function b64url(string $raw): string
    {
        return rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');
    }

    private static function ub64(string $raw): string
    {
        $pad = 4 - (strlen($raw) % 4);
        if ($pad < 4) {
            $raw .= str_repeat('=', $pad);
        }
        return (string) base64_decode(strtr($raw, '-_', '+/'), true);
    }
}

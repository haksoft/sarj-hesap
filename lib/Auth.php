<?php
declare(strict_types=1);

final class Auth
{
    public static function publicUser(array $user, ?PDO $pdo = null): array
    {
        $price = isset($user['price_per_kwh']) ? (float) $user['price_per_kwh'] : 3.5;
        if ($price <= 0) {
            $price = 3.5;
        }

        return [
            'id' => $user['id'],
            'email' => $user['email'] ?? null,
            'phone' => $user['phone'] ?? null,
            'name' => $user['name'] ?? null,
            'avatarUrl' => $user['avatar_url'] ?? null,
            'pricePerKwh' => $price,
            'priceUpdatedAt' => $user['price_updated_at'] ?? null,
            'priceSource' => $user['price_source'] ?? null,
            'status' => self::statusOf($user),
            'isAdmin' => $pdo ? self::isAdmin($pdo, $user) : false,
            'createdAt' => $user['created_at'] ?? null,
        ];
    }

    public static function statusOf(array $user): string
    {
        $status = strtolower(trim((string) ($user['status'] ?? 'active')));
        return in_array($status, ['active', 'passive', 'blocked'], true) ? $status : 'active';
    }

    public static function assertActive(array $user): void
    {
        $status = self::statusOf($user);
        if ($status === 'blocked') {
            Http::json(['error' => 'Hesabınız engellenmiş.', 'code' => 'BLOCKED'], 403);
        }
        if ($status === 'passive') {
            Http::json(['error' => 'Hesabınız pasif durumda.', 'code' => 'PASSIVE'], 403);
        }
    }

    public static function isFirstUser(PDO $pdo, string $userId): bool
    {
        $stmt = $pdo->query('SELECT id FROM users ORDER BY created_at ASC, id ASC LIMIT 1');
        $firstId = $stmt ? $stmt->fetchColumn() : false;
        return $firstId !== false && (string) $firstId === (string) $userId;
    }

    /** Sistemdeki ilk kayıtlı kullanıcı admin sayılır. */
    public static function isAdmin(PDO $pdo, array $user): bool
    {
        return self::isFirstUser($pdo, (string) ($user['id'] ?? ''));
    }

    /** @param array<string, mixed> $config */
    public static function requireAdmin(PDO $pdo, array $config): array
    {
        $user = self::requireUser($pdo, $config);
        if (!self::isAdmin($pdo, $user)) {
            Http::json(['error' => 'Yetki yok.'], 403);
        }
        return $user;
    }

    public static function findById(PDO $pdo, string $id): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(PDO $pdo, string $email): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByPhone(PDO $pdo, string $phone): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE phone = :phone LIMIT 1');
        $stmt->execute([':phone' => $phone]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByGoogleId(PDO $pdo, string $googleId): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE google_id = :google_id LIMIT 1');
        $stmt->execute([':google_id' => $googleId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param array<string, mixed> $config */
    public static function optionalUser(PDO $pdo, array $config): ?array
    {
        $header = $_SERVER['HTTP_AUTHORIZATION']
            ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
            ?? '';

        if ($header === '' && function_exists('apache_request_headers')) {
            $headers = apache_request_headers();
            foreach ($headers as $key => $value) {
                if (strcasecmp($key, 'Authorization') === 0) {
                    $header = $value;
                    break;
                }
            }
        }

        $token = null;
        if (stripos($header, 'Bearer ') === 0) {
            $token = trim(substr($header, 7));
        }
        if (!$token) {
            return null;
        }

        $payload = Jwt::decode($token, $config['jwt_secret']);
        if (!$payload || empty($payload['sub'])) {
            return null;
        }

        return self::findById($pdo, (string) $payload['sub']);
    }

    /** @param array<string, mixed> $config */
    public static function requireUser(PDO $pdo, array $config): array
    {
        $user = self::optionalUser($pdo, $config);
        if (!$user) {
            Http::json(['error' => 'Oturum gerekli.'], 401);
        }
        self::assertActive($user);
        return $user;
    }

    public static function sign(array $user, array $config): string
    {
        return Jwt::encode(
            ['sub' => $user['id']],
            $config['jwt_secret'],
            (int) $config['token_days']
        );
    }

    /** @return array{type:string,value:string}|null */
    public static function normalizeIdentifier(?string $raw): ?array
    {
        $value = strtolower(trim((string) $raw));
        if ($value === '') {
            return null;
        }

        if (str_contains($value, '@')) {
            return filter_var($value, FILTER_VALIDATE_EMAIL)
                ? ['type' => 'email', 'value' => $value]
                : null;
        }

        $digits = preg_replace('/[^\d+]/', '', $value) ?? '';
        $phone = $digits;
        if (str_starts_with($phone, '00')) {
            $phone = '+' . substr($phone, 2);
        }
        if (str_starts_with($phone, '0') && strlen($phone) === 11) {
            $phone = '+90' . substr($phone, 1);
        }
        if (preg_match('/^5\d{9}$/', $phone)) {
            $phone = '+90' . $phone;
        }
        if (!preg_match('/^\+90\d{10}$/', $phone)) {
            return null;
        }

        return ['type' => 'phone', 'value' => $phone];
    }
}

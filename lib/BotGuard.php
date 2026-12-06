<?php
declare(strict_types=1);

/** Form bot koruması (token, honeypot, rate limit). */
final class BotGuard
{
    private const MIN_SECONDS = 2;
    private const MAX_SECONDS = 1800;
    public const HONEYPOT = 'company_url';

    private const ACTIONS = ['contact', 'login', 'register', 'challenge'];

    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS bot_nonces (
  nonce TEXT PRIMARY KEY,
  action TEXT NOT NULL,
  created_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS rate_limits (
  bucket TEXT PRIMARY KEY,
  hits INTEGER NOT NULL,
  window_start INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS contact_messages (
  id TEXT PRIMARY KEY,
  name TEXT NOT NULL,
  email TEXT NOT NULL,
  message TEXT NOT NULL,
  ip TEXT,
  user_agent TEXT,
  created_at TEXT NOT NULL,
  read_at TEXT
);
SQL);
        // Eski şemada action sütunu yoksa ekle
        try {
            $pdo->exec('ALTER TABLE bot_nonces ADD COLUMN action TEXT NOT NULL DEFAULT \'\'');
        } catch (Throwable $e) {
            // sütun zaten var
        }
        Database::ensureColumn($pdo, 'contact_messages', 'read_at', 'TEXT');
    }

    public static function normalizeAction(string $action): string
    {
        $action = strtolower(trim($action));
        return in_array($action, self::ACTIONS, true) ? $action : '';
    }

    /** @param array<string, mixed> $config */
    public static function issue(array $config, PDO $pdo, string $action): array
    {
        self::ensureSchema($pdo);
        self::purge($pdo);

        $action = self::normalizeAction($action);
        if ($action === '' || $action === 'challenge') {
            Http::json(['error' => 'Geçersiz güvenlik eylemi.'], 400);
        }

        $issued = time();
        $nonce = bin2hex(random_bytes(16));
        $payload = $issued . '.' . $nonce . '.' . $action;
        $sig = hash_hmac('sha256', $payload, self::secret($config));

        return [
            'token' => $payload . '.' . $sig,
            'action' => $action,
            'honeypot' => self::HONEYPOT,
            'minMs' => self::MIN_SECONDS * 1000,
        ];
    }

    /**
     * @param array<string, mixed> $config
     * @param array<string, mixed> $body
     */
    public static function assertHuman(PDO $pdo, array $config, array $body, string $action): void
    {
        self::ensureSchema($pdo);
        self::purge($pdo);

        $action = self::normalizeAction($action);
        if ($action === '' || $action === 'challenge') {
            Http::json(['error' => 'Geçersiz güvenlik eylemi.'], 400);
        }

        self::assertRateLimit($pdo, $action);

        $hp = self::HONEYPOT;
        if (!empty($body[$hp]) || !empty($body['website']) || !empty($body['url'])) {
            Http::json(['error' => 'İstek reddedildi.'], 400);
        }

        $token = (string) ($body['botToken'] ?? '');
        $parts = explode('.', $token);
        if (count($parts) !== 4) {
            Http::json(['error' => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.'], 400);
        }

        [$issuedRaw, $nonce, $tokenAction, $sig] = $parts;
        if (
            !ctype_digit($issuedRaw)
            || !preg_match('/^[a-f0-9]{32}$/', $nonce)
            || self::normalizeAction($tokenAction) !== $action
        ) {
            Http::json(['error' => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.'], 400);
        }

        $payload = $issuedRaw . '.' . $nonce . '.' . $action;
        $expected = hash_hmac('sha256', $payload, self::secret($config));
        if (!hash_equals($expected, $sig)) {
            Http::json(['error' => 'Güvenlik doğrulaması başarısız. Sayfayı yenileyip tekrar dene.'], 400);
        }

        $age = time() - (int) $issuedRaw;
        if ($age < self::MIN_SECONDS) {
            Http::json(['error' => 'Çok hızlı gönderildi. Bir saniye bekleyip tekrar dene.'], 429);
        }
        if ($age > self::MAX_SECONDS) {
            Http::json(['error' => 'Oturum süresi doldu. Sayfayı yenileyip tekrar dene.'], 400);
        }

        try {
            $ins = $pdo->prepare('INSERT INTO bot_nonces (nonce, action, created_at) VALUES (:n, :a, :t)');
            $ins->execute([':n' => $nonce, ':a' => $action, ':t' => time()]);
        } catch (Throwable $e) {
            Http::json(['error' => 'İstek zaten kullanıldı. Sayfayı yenileyip tekrar dene.'], 400);
        }
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
        return is_string($ip) ? substr($ip, 0, 64) : '0.0.0.0';
    }

    public static function assertRateLimit(PDO $pdo, string $action): void
    {
        self::ensureSchema($pdo);
        $limits = [
            'contact' => [5, 3600],
            'login' => [20, 3600],
            'register' => [10, 3600],
            'challenge' => [60, 3600],
        ];
        [$maxHits, $window] = $limits[$action] ?? [30, 3600];
        $bucket = $action . ':' . self::clientIp();
        $now = time();

        $pdo->exec('BEGIN IMMEDIATE');
        try {
            $stmt = $pdo->prepare('SELECT hits, window_start FROM rate_limits WHERE bucket = :b LIMIT 1');
            $stmt->execute([':b' => $bucket]);
            $row = $stmt->fetch();

            if (!$row || ($now - (int) $row['window_start']) >= $window) {
                $upsert = $pdo->prepare(
                    'INSERT INTO rate_limits (bucket, hits, window_start) VALUES (:b, 1, :t)
                     ON CONFLICT(bucket) DO UPDATE SET hits = 1, window_start = excluded.window_start'
                );
                $upsert->execute([':b' => $bucket, ':t' => $now]);
                $pdo->exec('COMMIT');
                return;
            }

            $hits = (int) $row['hits'];
            if ($hits >= $maxHits) {
                $pdo->exec('COMMIT');
                Http::json(['error' => 'Çok fazla deneme. Bir süre sonra tekrar dene.'], 429);
            }

            $upd = $pdo->prepare(
                'UPDATE rate_limits
                 SET hits = hits + 1
                 WHERE bucket = :b AND hits < :max AND window_start = :ws'
            );
            $upd->execute([
                ':b' => $bucket,
                ':max' => $maxHits,
                ':ws' => (int) $row['window_start'],
            ]);
            if ($upd->rowCount() < 1) {
                $pdo->exec('COMMIT');
                Http::json(['error' => 'Çok fazla deneme. Bir süre sonra tekrar dene.'], 429);
            }
            $pdo->exec('COMMIT');
        } catch (Throwable $e) {
            try {
                $pdo->exec('ROLLBACK');
            } catch (Throwable $ignored) {
            }
            throw $e;
        }
    }

    private static function purge(PDO $pdo): void
    {
        $cut = time() - self::MAX_SECONDS - 60;
        $pdo->prepare('DELETE FROM bot_nonces WHERE created_at < :t')->execute([':t' => $cut]);
        $pdo->prepare('DELETE FROM rate_limits WHERE window_start < :t')->execute([':t' => time() - 86400]);
    }

    /** @param array<string, mixed> $config */
    private static function secret(array $config): string
    {
        $secret = (string) ($config['jwt_secret'] ?? '');
        if ($secret === '' || strlen($secret) < 32) {
            Http::json(['error' => 'Sunucu güvenlik anahtarı yapılandırılmamış.'], 500);
        }
        return $secret;
    }
}

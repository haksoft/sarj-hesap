<?php
declare(strict_types=1);

final class GoogleOAuth
{
    public static function isConfigured(array $config): bool
    {
        return ($config['google_client_id'] ?? '') !== ''
            && ($config['google_client_secret'] ?? '') !== '';
    }

    public static function authUrl(array $config, string $state): string
    {
        $params = http_build_query([
            'client_id' => $config['google_client_id'],
            'redirect_uri' => $config['google_redirect_uri'],
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'access_type' => 'online',
            'include_granted_scopes' => 'true',
            'prompt' => 'select_account',
            'state' => $state,
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
    }

    public static function exchangeCode(array $config, string $code): array
    {
        $token = self::postForm('https://oauth2.googleapis.com/token', [
            'code' => $code,
            'client_id' => $config['google_client_id'],
            'client_secret' => $config['google_client_secret'],
            'redirect_uri' => $config['google_redirect_uri'],
            'grant_type' => 'authorization_code',
        ]);

        if (empty($token['access_token'])) {
            throw new RuntimeException('Google token alınamadı.');
        }

        $profile = self::getJson(
            'https://openidconnect.googleapis.com/v1/userinfo',
            (string) $token['access_token']
        );

        if (empty($profile['sub']) || empty($profile['email'])) {
            throw new RuntimeException('Google profili eksik.');
        }

        return $profile;
    }

    public static function upsertUser(PDO $pdo, array $profile): array
    {
        $googleId = (string) $profile['sub'];
        $email = strtolower(trim((string) $profile['email']));
        $name = trim((string) ($profile['name'] ?? ''));
        $avatar = trim((string) ($profile['picture'] ?? ''));

        $user = Auth::findByGoogleId($pdo, $googleId);
        if (!$user) {
            $byEmail = Auth::findByEmail($pdo, $email);
            if ($byEmail) {
                // Şifreli hesapla sessiz birleştirme yok (hesap ele geçirme riski)
                if (!empty($byEmail['password_hash']) && empty($byEmail['google_id'])) {
                    throw new RuntimeException(
                        'Bu e-posta şifre ile kayıtlı. Gmail bağlamak yerine şifre ile giriş yapın.'
                    );
                }
                if (!empty($byEmail['google_id']) && (string) $byEmail['google_id'] !== $googleId) {
                    throw new RuntimeException('Bu e-posta başka bir Google hesabına bağlı.');
                }
                $user = $byEmail;
            }
        }

        if ($user) {
            $stmt = $pdo->prepare(
                'UPDATE users
                 SET google_id = :google_id,
                     email = :email,
                     name = COALESCE(NULLIF(:name, ""), name),
                     avatar_url = COALESCE(NULLIF(:avatar_url, ""), avatar_url)
                 WHERE id = :id'
            );
            $stmt->execute([
                ':google_id' => $googleId,
                ':email' => $email,
                ':name' => $name,
                ':avatar_url' => $avatar,
                ':id' => $user['id'],
            ]);
            return Auth::findById($pdo, $user['id']) ?? $user;
        }

        $id = Database::newId();
        $stmt = $pdo->prepare(
            'INSERT INTO users (id, email, google_id, name, avatar_url, status, created_at)
             VALUES (:id, :email, :google_id, :name, :avatar_url, :status, :created_at)'
        );
        $stmt->execute([
            ':id' => $id,
            ':email' => $email,
            ':google_id' => $googleId,
            ':name' => $name !== '' ? $name : null,
            ':avatar_url' => $avatar !== '' ? $avatar : null,
            ':status' => 'active',
            ':created_at' => gmdate('c'),
        ]);

        return Auth::findById($pdo, $id) ?? [
            'id' => $id,
            'email' => $email,
            'phone' => null,
            'name' => $name,
            'avatar_url' => $avatar,
        ];
    }

    private static function postForm(string $url, array $fields): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, self::curlDefaults() + [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($fields),
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Google isteği başarısız: ' . $err);
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || $code >= 400) {
            $detail = is_array($data)
                ? (string) ($data['error_description'] ?? $data['error'] ?? 'token')
                : 'token';
            throw new RuntimeException('Google token hatası: ' . $detail);
        }

        return $data;
    }

    private static function getJson(string $url, string $accessToken): array
    {
        $ch = curl_init($url);
        curl_setopt_array($ch, self::curlDefaults() + [
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $accessToken,
                'Accept: application/json',
            ],
        ]);
        $raw = curl_exec($ch);
        $err = curl_error($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false) {
            throw new RuntimeException('Google profil isteği başarısız: ' . $err);
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || $code >= 400) {
            throw new RuntimeException('Google profil hatası.');
        }

        return $data;
    }

    /** @return array<int, mixed> */
    private static function curlDefaults(): array
    {
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_FOLLOWLOCATION => true,
        ];

        $ca = __DIR__ . '/certs/cacert.pem';
        if (is_file($ca)) {
            $opts[CURLOPT_CAINFO] = $ca;
            $opts[CURLOPT_SSL_VERIFYPEER] = true;
        }

        return $opts;
    }
}

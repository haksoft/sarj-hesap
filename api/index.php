<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/lib/bootstrap.php';

$method = Http::method();

if (isset($_GET['r']) && $_GET['r'] !== '') {
    $path = '/' . trim((string) $_GET['r'], '/');
} elseif (!empty($_SERVER['PATH_INFO'])) {
    $path = '/' . trim((string) $_SERVER['PATH_INFO'], '/');
} else {
    $path = Http::path();
}

$path = rtrim($path, '/') ?: '/';

try {
    route($pdo, $config, $method, $path);
} catch (Throwable $e) {
    error_log('[eSarj] ' . $e->getMessage());
    Http::json(['error' => 'Sunucu hatası.'], 500);
}

/**
 * @param array<string, mixed> $config
 */
function route(PDO $pdo, array $config, string $method, string $path): void
{
    if ($method === 'GET' && $path === '/health') {
        $verFile = dirname(__DIR__) . '/version.php';
        $ver = is_file($verFile) ? require $verFile : [];
        Http::json([
            'ok' => true,
            'version' => (string) ($ver['version'] ?? '0.0.0'),
            'released' => (string) ($ver['released'] ?? ''),
            'name' => (string) ($ver['name'] ?? 'Şarj Hesap'),
        ]);
    }

    if ($method === 'GET' && $path === '/auth/google') {
        handleGoogleStart($config);
    }

    if ($method === 'GET' && $path === '/auth/google/callback') {
        handleGoogleCallback($pdo, $config);
    }

    if ($method === 'GET' && $path === '/bot/challenge') {
        BotGuard::assertRateLimit($pdo, 'challenge');
        $action = BotGuard::normalizeAction((string) ($_GET['action'] ?? ''));
        Http::json(BotGuard::issue($config, $pdo, $action));
    }

    if ($method === 'POST' && $path === '/contact') {
        handleContact($pdo, $config);
    }

    if ($method === 'POST' && $path === '/auth/register') {
        handleRegister($pdo, $config);
    }

    if ($method === 'POST' && $path === '/auth/login') {
        handleLogin($pdo, $config);
    }

    if ($method === 'GET' && $path === '/me') {
        $user = Auth::requireUser($pdo, $config);
        Http::json(['user' => Auth::publicUser($user, $pdo)]);
    }

    if ($method === 'GET' && $path === '/admin/messages') {
        handleAdminMessagesList($pdo, $config);
    }

    if ($method === 'GET' && $path === '/admin/messages/unread-count') {
        handleAdminUnreadCount($pdo, $config);
    }

    if ($method === 'POST' && $path === '/admin/messages/read-all') {
        handleAdminMessagesReadAll($pdo, $config);
    }

    if (preg_match('#^/admin/messages/([a-f0-9]+)/read$#', $path, $m) && $method === 'POST') {
        handleAdminMessageRead($pdo, $config, $m[1]);
    }

    if (preg_match('#^/admin/messages/([a-f0-9]+)$#', $path, $m) && $method === 'DELETE') {
        handleAdminMessageDelete($pdo, $config, $m[1]);
    }

    if ($method === 'GET' && $path === '/admin/users') {
        handleAdminUsersList($pdo, $config);
    }

    if (preg_match('#^/admin/users/([a-f0-9]+)/status$#', $path, $m) && $method === 'POST') {
        handleAdminUserStatus($pdo, $config, $m[1]);
    }

    if (preg_match('#^/admin/users/([a-f0-9]+)$#', $path, $m) && $method === 'DELETE') {
        handleAdminUserDelete($pdo, $config, $m[1]);
    }

    if ($method === 'GET' && $path === '/tariff') {
        $user = Auth::optionalUser($pdo, $config);
        $force = isset($_GET['refresh']) && (string) $_GET['refresh'] !== '0';
        $tariff = Tariff::getNightRate($pdo, $force);

        if ($user) {
            if (!empty($tariff['online'])) {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET price_per_kwh = :price,
                         price_updated_at = :updated_at,
                         price_source = :source
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':price' => $tariff['pricePerKwh'],
                    ':updated_at' => $tariff['updatedAt'],
                    ':source' => 'online',
                    ':id' => $user['id'],
                ]);
            } elseif (empty($user['price_updated_at'])) {
                $stmt = $pdo->prepare(
                    'UPDATE users
                     SET price_per_kwh = :price,
                         price_updated_at = :updated_at,
                         price_source = :source
                     WHERE id = :id'
                );
                $stmt->execute([
                    ':price' => $tariff['pricePerKwh'],
                    ':updated_at' => $tariff['updatedAt'],
                    ':source' => 'cache',
                    ':id' => $user['id'],
                ]);
            }
            $user = Auth::findById($pdo, $user['id']) ?? $user;
        }

        Http::json([
            'tariff' => $tariff,
            'user' => $user ? Auth::publicUser($user, $pdo) : null,
        ]);
    }

    if ($method === 'PUT' && $path === '/settings') {
        $user = Auth::requireUser($pdo, $config);
        $body = Http::body();
        $pricePerKwh = (float) ($body['pricePerKwh'] ?? 0);
        if ($pricePerKwh <= 0 || $pricePerKwh > 100) {
            Http::json(['error' => 'Geçerli birim fiyat gir.'], 400);
        }
        $updatedAt = gmdate('c');
        $stmt = $pdo->prepare(
            'UPDATE users
             SET price_per_kwh = :price,
                 price_updated_at = :updated_at,
                 price_source = :source
             WHERE id = :id'
        );
        $stmt->execute([
            ':price' => $pricePerKwh,
            ':updated_at' => $updatedAt,
            ':source' => 'manual',
            ':id' => $user['id'],
        ]);
        $fresh = Auth::findById($pdo, $user['id']) ?? $user;
        $fresh['price_per_kwh'] = $pricePerKwh;
        $fresh['price_updated_at'] = $updatedAt;
        $fresh['price_source'] = 'manual';
        Http::json(['user' => Auth::publicUser($fresh, $pdo)]);
    }

    if ($method === 'GET' && $path === '/vehicles') {
        $user = Auth::requireUser($pdo, $config);
        $stmt = $pdo->prepare(
            'SELECT * FROM vehicles WHERE user_id = :user_id ORDER BY name COLLATE NOCASE ASC'
        );
        $stmt->execute([':user_id' => $user['id']]);
        Http::json(['vehicles' => array_map('mapVehicle', $stmt->fetchAll())]);
    }

    if ($method === 'POST' && $path === '/vehicles') {
        $user = Auth::requireUser($pdo, $config);
        $body = Http::body();
        $name = trim(mb_substr((string) ($body['name'] ?? 'Araç'), 0, 40)) ?: 'Araç';
        $batteryKwh = (float) ($body['batteryKwh'] ?? 0);
        $phase = ((int) ($body['phase'] ?? 1) === 3) ? 3 : 1;
        $userPrice = (float) ($user['price_per_kwh'] ?? 3.5);
        if ($userPrice <= 0) {
            $userPrice = 3.5;
        }

        if ($batteryKwh <= 0 || $batteryKwh > 200) {
            Http::json(['error' => 'Geçerli batarya (kWh) gir.'], 400);
        }

        $row = [
            'id' => Database::newId(),
            'user_id' => $user['id'],
            'name' => $name,
            'battery_kwh' => $batteryKwh,
            'price_per_kwh' => $userPrice,
            'phase' => $phase,
            'created_at' => gmdate('c'),
        ];
        $stmt = $pdo->prepare(
            'INSERT INTO vehicles (id, user_id, name, battery_kwh, price_per_kwh, phase, created_at)
             VALUES (:id, :user_id, :name, :battery_kwh, :price_per_kwh, :phase, :created_at)'
        );
        $stmt->execute([
            ':id' => $row['id'],
            ':user_id' => $row['user_id'],
            ':name' => $row['name'],
            ':battery_kwh' => $row['battery_kwh'],
            ':price_per_kwh' => $row['price_per_kwh'],
            ':phase' => $row['phase'],
            ':created_at' => $row['created_at'],
        ]);
        Http::json(['vehicle' => mapVehicle($row)], 201);
    }

    if (preg_match('#^/vehicles/([a-f0-9]+)$#', $path, $m)) {
        $vehicleId = $m[1];
        $user = Auth::requireUser($pdo, $config);

        if ($method === 'PUT') {
            handleVehicleUpdate($pdo, $user, $vehicleId);
        }
        if ($method === 'DELETE') {
            handleVehicleDelete($pdo, $user, $vehicleId);
        }
    }

    if ($method === 'GET' && $path === '/charges') {
        $user = Auth::requireUser($pdo, $config);
        $vehicleId = isset($_GET['vehicleId']) ? (string) $_GET['vehicleId'] : '';
        if ($vehicleId !== '') {
            $stmt = $pdo->prepare(
                'SELECT * FROM charges WHERE user_id = :user_id AND vehicle_id = :vehicle_id ORDER BY at DESC'
            );
            $stmt->execute([':user_id' => $user['id'], ':vehicle_id' => $vehicleId]);
        } else {
            $stmt = $pdo->prepare(
                'SELECT * FROM charges WHERE user_id = :user_id ORDER BY at DESC'
            );
            $stmt->execute([':user_id' => $user['id']]);
        }
        Http::json(['charges' => array_map('mapCharge', $stmt->fetchAll())]);
    }

    if ($method === 'POST' && $path === '/charges') {
        handleChargeCreate($pdo, $config);
    }

    if ($method === 'DELETE' && $path === '/charges') {
        $user = Auth::requireUser($pdo, $config);
        $stmt = $pdo->prepare('DELETE FROM charges WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $user['id']]);
        Http::json(['ok' => true]);
    }

    if (preg_match('#^/charges/([a-f0-9]+)$#', $path, $m) && $method === 'DELETE') {
        $user = Auth::requireUser($pdo, $config);
        $stmt = $pdo->prepare(
            'DELETE FROM charges WHERE id = :id AND user_id = :user_id'
        );
        $stmt->execute([':id' => $m[1], ':user_id' => $user['id']]);
        if ($stmt->rowCount() < 1) {
            Http::json(['error' => 'Kayıt bulunamadı.'], 404);
        }
        Http::json(['ok' => true]);
    }

    Http::json(['error' => 'Bulunamadı.'], 404);
}

/** @param array<string, mixed> $config */
function handleGoogleStart(array $config): void
{
    $frontend = rtrim((string) $config['app_url'], '/') . '/giris';

    if (!GoogleOAuth::isConfigured($config)) {
        Http::redirect(
            $frontend . '?error=' . urlencode('Gmail girişi yapılandırılmamış. config.php içine Google Client ID/Secret yazın.')
        );
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }
    $state = bin2hex(random_bytes(16));
    $_SESSION['oauth_state'] = $state;
    Http::redirect(GoogleOAuth::authUrl($config, $state));
}

/** @param array<string, mixed> $config */
function handleGoogleCallback(PDO $pdo, array $config): void
{
    $frontend = rtrim((string) $config['app_url'], '/') . '/giris';

    if (!GoogleOAuth::isConfigured($config)) {
        Http::redirect($frontend . '?error=' . urlencode('Gmail girişi yapılandırılmamış.'));
    }

    if (session_status() !== PHP_SESSION_ACTIVE) {
        session_start();
    }

    $state = (string) ($_GET['state'] ?? '');
    $expected = (string) ($_SESSION['oauth_state'] ?? '');
    unset($_SESSION['oauth_state']);

    if ($state === '' || $expected === '' || !hash_equals($expected, $state)) {
        Http::redirect($frontend . '?error=' . urlencode('Oturum doğrulaması başarısız.'));
    }

    if (!empty($_GET['error'])) {
        Http::redirect($frontend . '?error=' . urlencode('Google girişi iptal edildi.'));
    }

    $code = (string) ($_GET['code'] ?? '');
    if ($code === '') {
        Http::redirect($frontend . '?error=' . urlencode('Google kodu eksik.'));
    }

    try {
        $profile = GoogleOAuth::exchangeCode($config, $code);
        $user = GoogleOAuth::upsertUser($pdo, $profile);
        $status = Auth::statusOf($user);
        if ($status === 'blocked') {
            Http::redirect($frontend . '?error=' . urlencode('Hesabınız engellenmiş.'));
        }
        if ($status === 'passive') {
            Http::redirect($frontend . '?error=' . urlencode('Hesabınız pasif durumda.'));
        }
        $token = Auth::sign($user, $config);
        Http::redirect($frontend . '#token=' . rawurlencode($token));
    } catch (Throwable $e) {
        error_log('[eSarj][google] ' . $e->getMessage());
        $msg = 'Gmail girişi başarısız.';
        $host = strtolower((string) (parse_url($frontend, PHP_URL_HOST) ?? ''));
        if ($host === 'localhost' || $host === '127.0.0.1') {
            $msg .= ' (' . $e->getMessage() . ')';
        }
        Http::redirect($frontend . '?error=' . urlencode($msg));
    }
}

/** @param array<string, mixed> $config */
function handleContact(PDO $pdo, array $config): void
{
    $body = Http::body();
    BotGuard::assertHuman($pdo, $config, $body, 'contact');

    $name = trim(mb_substr((string) ($body['name'] ?? ''), 0, 80));
    $email = trim(mb_substr((string) ($body['email'] ?? ''), 0, 120));
    $message = trim(mb_substr((string) ($body['message'] ?? ''), 0, 2000));

    if ($name === '' || mb_strlen($name) < 2) {
        Http::json(['error' => 'Adınızı girin.'], 400);
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        Http::json(['error' => 'Geçerli bir e-posta girin.'], 400);
    }
    if ($message === '' || mb_strlen($message) < 5) {
        Http::json(['error' => 'Mesajınızı yazın (en az 5 karakter).'], 400);
    }

    $id = Database::newId();
    $stmt = $pdo->prepare(
        'INSERT INTO contact_messages (id, name, email, message, ip, user_agent, created_at)
         VALUES (:id, :name, :email, :message, :ip, :ua, :created_at)'
    );
    $stmt->execute([
        ':id' => $id,
        ':name' => $name,
        ':email' => $email,
        ':message' => $message,
        ':ip' => BotGuard::clientIp(),
        ':ua' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250),
        ':created_at' => gmdate('c'),
    ]);

    Http::json(['ok' => true, 'message' => 'Mesajınız alındı. Haksoft en kısa sürede dönüş yapacak.']);
}

/** @param array<string, mixed> $config */
function handleRegister(PDO $pdo, array $config): void
{
    $body = Http::body();
    BotGuard::assertHuman($pdo, $config, $body, 'register');
    $parsed = Auth::normalizeIdentifier($body['identifier'] ?? null);
    $password = (string) ($body['password'] ?? '');

    if (!$parsed) {
        Http::json(['error' => 'Geçerli e-posta veya Türkiye cep no gir.'], 400);
    }
    if (strlen($password) < 8) {
        Http::json(['error' => 'Şifre en az 8 karakter olmalı.'], 400);
    }

    $exists = $parsed['type'] === 'email'
        ? Auth::findByEmail($pdo, $parsed['value'])
        : Auth::findByPhone($pdo, $parsed['value']);

    if ($exists) {
        Http::json(['error' => 'Bu e-posta/cep ile kayıt zaten var.'], 409);
    }

    $id = Database::newId();
    $stmt = $pdo->prepare(
        'INSERT INTO users (id, email, phone, password_hash, status, created_at)
         VALUES (:id, :email, :phone, :password_hash, :status, :created_at)'
    );
    $stmt->execute([
        ':id' => $id,
        ':email' => $parsed['type'] === 'email' ? $parsed['value'] : null,
        ':phone' => $parsed['type'] === 'phone' ? $parsed['value'] : null,
        ':password_hash' => password_hash($password, PASSWORD_BCRYPT),
        ':status' => 'active',
        ':created_at' => gmdate('c'),
    ]);

    $user = Auth::findById($pdo, $id);
    Http::json([
        'token' => Auth::sign($user, $config),
        'user' => Auth::publicUser($user, $pdo),
    ], 201);
}

/** @param array<string, mixed> $config */
function handleLogin(PDO $pdo, array $config): void
{
    $body = Http::body();
    BotGuard::assertHuman($pdo, $config, $body, 'login');
    $parsed = Auth::normalizeIdentifier($body['identifier'] ?? null);
    $password = (string) ($body['password'] ?? '');

    if (!$parsed || $password === '') {
        Http::json(['error' => 'E-posta/cep ve şifre gerekli.'], 400);
    }

    $user = $parsed['type'] === 'email'
        ? Auth::findByEmail($pdo, $parsed['value'])
        : Auth::findByPhone($pdo, $parsed['value']);

    if (!$user || empty($user['password_hash']) || !password_verify($password, $user['password_hash'])) {
        Http::json(['error' => 'Bilgiler hatalı.'], 401);
    }

    $status = Auth::statusOf($user);
    if ($status === 'blocked') {
        Http::json(['error' => 'Hesabınız engellenmiş.', 'code' => 'BLOCKED'], 403);
    }
    if ($status === 'passive') {
        Http::json(['error' => 'Hesabınız pasif durumda.', 'code' => 'PASSIVE'], 403);
    }

    Http::json([
        'token' => Auth::sign($user, $config),
        'user' => Auth::publicUser($user, $pdo),
    ]);
}

/** @param array<string, mixed> $config */
function handleAdminUsersList(PDO $pdo, array $config): void
{
    Auth::requireAdmin($pdo, $config);
    $stmt = $pdo->query(
        'SELECT u.*,
                (SELECT COUNT(*) FROM vehicles v WHERE v.user_id = u.id) AS vehicle_count,
                (SELECT COUNT(*) FROM charges c WHERE c.user_id = u.id) AS charge_count
         FROM users u
         ORDER BY u.created_at ASC, u.id ASC
         LIMIT 500'
    );
    $rows = $stmt ? $stmt->fetchAll() : [];
    $users = [];
    foreach ($rows as $row) {
        $pub = Auth::publicUser($row, $pdo);
        $pub['vehicleCount'] = (int) ($row['vehicle_count'] ?? 0);
        $pub['chargeCount'] = (int) ($row['charge_count'] ?? 0);
        $pub['hasGoogle'] = !empty($row['google_id']);
        $pub['hasPassword'] = !empty($row['password_hash']);
        $users[] = $pub;
    }
    Http::json(['users' => $users]);
}

/** @param array<string, mixed> $config */
function handleAdminUserStatus(PDO $pdo, array $config, string $userId): void
{
    $admin = Auth::requireAdmin($pdo, $config);
    $body = Http::body();
    $status = strtolower(trim((string) ($body['status'] ?? '')));
    if (!in_array($status, ['active', 'passive', 'blocked'], true)) {
        Http::json(['error' => 'Geçersiz durum. active / passive / blocked'], 400);
    }

    $target = Auth::findById($pdo, $userId);
    if (!$target) {
        Http::json(['error' => 'Kullanıcı bulunamadı.'], 404);
    }
    if (Auth::isFirstUser($pdo, $userId)) {
        Http::json(['error' => 'Ana yönetici hesabı değiştirilemez.'], 403);
    }
    if ((string) $admin['id'] === (string) $userId && $status !== 'active') {
        Http::json(['error' => 'Kendi hesabınızı pasif/engelli yapamazsınız.'], 403);
    }

    $stmt = $pdo->prepare('UPDATE users SET status = :status WHERE id = :id');
    $stmt->execute([':status' => $status, ':id' => $userId]);
    $fresh = Auth::findById($pdo, $userId);
    Http::json(['user' => Auth::publicUser($fresh ?? $target, $pdo)]);
}

/** @param array<string, mixed> $config */
function handleAdminUserDelete(PDO $pdo, array $config, string $userId): void
{
    $admin = Auth::requireAdmin($pdo, $config);
    $target = Auth::findById($pdo, $userId);
    if (!$target) {
        Http::json(['error' => 'Kullanıcı bulunamadı.'], 404);
    }
    if (Auth::isFirstUser($pdo, $userId)) {
        Http::json(['error' => 'Ana yönetici silinemez.'], 403);
    }
    if ((string) $admin['id'] === (string) $userId) {
        Http::json(['error' => 'Kendi hesabınızı silemezsiniz.'], 403);
    }

    $pdo->beginTransaction();
    try {
        $delCharges = $pdo->prepare('DELETE FROM charges WHERE user_id = :user_id');
        $delCharges->execute([':user_id' => $userId]);
        $delVehicles = $pdo->prepare('DELETE FROM vehicles WHERE user_id = :user_id');
        $delVehicles->execute([':user_id' => $userId]);
        $delUser = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $delUser->execute([':id' => $userId]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    Http::json(['ok' => true]);
}

/** @param array<string, mixed> $config */
function handleAdminMessagesList(PDO $pdo, array $config): void
{
    Auth::requireAdmin($pdo, $config);
    BotGuard::ensureSchema($pdo);
    $stmt = $pdo->query(
        'SELECT id, name, email, message, ip, created_at, read_at
         FROM contact_messages
         ORDER BY created_at DESC
         LIMIT 200'
    );
    $rows = $stmt ? $stmt->fetchAll() : [];
    Http::json(['messages' => array_map('mapContactMessage', $rows)]);
}

/** @param array<string, mixed> $config */
function handleAdminUnreadCount(PDO $pdo, array $config): void
{
    Auth::requireAdmin($pdo, $config);
    BotGuard::ensureSchema($pdo);
    $count = (int) $pdo->query(
        "SELECT COUNT(*) FROM contact_messages WHERE read_at IS NULL OR read_at = ''"
    )->fetchColumn();
    Http::json(['unread' => $count]);
}

/** @param array<string, mixed> $config */
function handleAdminMessagesReadAll(PDO $pdo, array $config): void
{
    Auth::requireAdmin($pdo, $config);
    BotGuard::ensureSchema($pdo);
    $now = gmdate('c');
    $pdo->prepare(
        "UPDATE contact_messages SET read_at = :r WHERE read_at IS NULL OR read_at = ''"
    )->execute([':r' => $now]);
    Http::json(['ok' => true, 'readAt' => $now]);
}

/** @param array<string, mixed> $config */
function handleAdminMessageRead(PDO $pdo, array $config, string $id): void
{
    Auth::requireAdmin($pdo, $config);
    BotGuard::ensureSchema($pdo);
    $now = gmdate('c');
    $stmt = $pdo->prepare(
        'UPDATE contact_messages SET read_at = :r WHERE id = :id'
    );
    $stmt->execute([':r' => $now, ':id' => $id]);
    if ($stmt->rowCount() < 1) {
        Http::json(['error' => 'Mesaj bulunamadı.'], 404);
    }
    Http::json(['ok' => true, 'readAt' => $now]);
}

/** @param array<string, mixed> $config */
function handleAdminMessageDelete(PDO $pdo, array $config, string $id): void
{
    Auth::requireAdmin($pdo, $config);
    BotGuard::ensureSchema($pdo);
    $stmt = $pdo->prepare('DELETE FROM contact_messages WHERE id = :id');
    $stmt->execute([':id' => $id]);
    if ($stmt->rowCount() < 1) {
        Http::json(['error' => 'Mesaj bulunamadı.'], 404);
    }
    Http::json(['ok' => true]);
}

/** @param array<string, mixed> $row */
function mapContactMessage(array $row): array
{
    $readAt = $row['read_at'] ?? null;
    return [
        'id' => $row['id'],
        'name' => $row['name'],
        'email' => $row['email'],
        'message' => $row['message'],
        'ip' => $row['ip'] ?? null,
        'createdAt' => $row['created_at'],
        'readAt' => $readAt !== '' ? $readAt : null,
        'unread' => empty($readAt),
    ];
}

function handleVehicleUpdate(PDO $pdo, array $user, string $vehicleId): void
{
    $vehicle = findVehicle($pdo, $user['id'], $vehicleId);
    if (!$vehicle) {
        Http::json(['error' => 'Araç bulunamadı.'], 404);
    }

    $body = Http::body();
    $name = $vehicle['name'];
    $batteryKwh = (float) $vehicle['battery_kwh'];
    $phase = (int) $vehicle['phase'];

    if (array_key_exists('name', $body)) {
        $name = trim(mb_substr((string) ($body['name'] ?? 'Araç'), 0, 40)) ?: 'Araç';
    }
    if (array_key_exists('batteryKwh', $body)) {
        $batteryKwh = (float) $body['batteryKwh'];
        if ($batteryKwh <= 0 || $batteryKwh > 200) {
            Http::json(['error' => 'Geçerli batarya (kWh) gir.'], 400);
        }
    }
    if (array_key_exists('phase', $body)) {
        $phase = ((int) $body['phase'] === 3) ? 3 : 1;
    }

    $stmt = $pdo->prepare(
        'UPDATE vehicles
         SET name = :name, battery_kwh = :battery_kwh, phase = :phase
         WHERE id = :id AND user_id = :user_id'
    );
    $stmt->execute([
        ':name' => $name,
        ':battery_kwh' => $batteryKwh,
        ':phase' => $phase,
        ':id' => $vehicleId,
        ':user_id' => $user['id'],
    ]);

    $updated = findVehicle($pdo, $user['id'], $vehicleId);
    Http::json(['vehicle' => mapVehicle($updated)]);
}

function handleVehicleDelete(PDO $pdo, array $user, string $vehicleId): void
{
    $vehicle = findVehicle($pdo, $user['id'], $vehicleId);
    if (!$vehicle) {
        Http::json(['error' => 'Araç bulunamadı.'], 404);
    }

    $pdo->beginTransaction();
    try {
        $delCharges = $pdo->prepare(
            'DELETE FROM charges WHERE user_id = :user_id AND vehicle_id = :vehicle_id'
        );
        $delCharges->execute([':user_id' => $user['id'], ':vehicle_id' => $vehicleId]);

        $delVehicle = $pdo->prepare(
            'DELETE FROM vehicles WHERE id = :id AND user_id = :user_id'
        );
        $delVehicle->execute([':id' => $vehicleId, ':user_id' => $user['id']]);
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    Http::json(['ok' => true]);
}

/** @param array<string, mixed> $config */
function handleChargeCreate(PDO $pdo, array $config): void
{
    $user = Auth::requireUser($pdo, $config);
    $body = Http::body();
    $vehicleId = (string) ($body['vehicleId'] ?? '');
    $vehicle = findVehicle($pdo, $user['id'], $vehicleId);
    if (!$vehicle) {
        Http::json(['error' => 'Araç seç.'], 400);
    }

    $from = (float) ($body['from'] ?? -1);
    $to = (float) ($body['to'] ?? -1);
    $phase = ((int) ($body['phase'] ?? 1) === 3) ? 3 : 1;
    $force = !empty($body['force']);

    if (!($to > $from) || $from < 0 || $to > 100) {
        Http::json(['error' => 'Geçersiz şarj aralığı.'], 400);
    }

    if (!$force) {
        $dup = findSameHourCharge($pdo, $user['id'], $vehicle['id']);
        if ($dup) {
            Http::json([
                'error' => 'Bu saatte bu araç için zaten şarj kaydı var. Geçmişten o kaydı silmen gerekir. Yine de eklemek ister misin?',
                'code' => 'DUPLICATE_HOUR',
                'existingId' => $dup['id'],
            ], 409);
        }
    }

    $km = null;
    if (array_key_exists('km', $body) && $body['km'] !== null && $body['km'] !== '') {
        $kmVal = (float) $body['km'];
        if (!is_finite($kmVal) || $kmVal < 0 || $kmVal > 9999999) {
            Http::json(['error' => 'Geçerli km gir.'], 400);
        }
        $km = $kmVal;
    }

    $userPrice = (float) ($user['price_per_kwh'] ?? 3.5);
    if ($userPrice <= 0) {
        $userPrice = 3.5;
    }
    $pricePerKwh = isset($body['pricePerKwh']) ? (float) $body['pricePerKwh'] : $userPrice;
    if ($pricePerKwh <= 0 || $pricePerKwh > 100) {
        $pricePerKwh = $userPrice;
    }

    $energy = isset($body['energy']) ? (float) $body['energy'] : null;
    $cost = isset($body['cost']) ? (float) $body['cost'] : null;
    if ($cost === null && $energy !== null) {
        $cost = round($energy * $pricePerKwh, 2);
    }

    $row = [
        'id' => Database::newId(),
        'user_id' => $user['id'],
        'vehicle_id' => $vehicle['id'],
        'vehicle_name' => $vehicle['name'],
        'at' => gmdate('c'),
        'from' => $from,
        'to' => $to,
        'amps' => isset($body['amps']) ? (float) $body['amps'] : null,
        'phase' => $phase,
        'minutes' => isset($body['minutes']) ? (float) $body['minutes'] : null,
        'energy' => $energy,
        'power' => isset($body['power']) ? (float) $body['power'] : null,
        'cost' => $cost,
        'price_per_kwh' => $pricePerKwh,
        'km' => $km,
    ];

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare(
            'INSERT INTO charges
             (id, user_id, vehicle_id, vehicle_name, at, "from", "to", amps, phase, minutes, energy, power, cost, price_per_kwh, km)
             VALUES
             (:id, :user_id, :vehicle_id, :vehicle_name, :at, :from, :to, :amps, :phase, :minutes, :energy, :power, :cost, :price_per_kwh, :km)'
        );
        $stmt->execute([
            ':id' => $row['id'],
            ':user_id' => $row['user_id'],
            ':vehicle_id' => $row['vehicle_id'],
            ':vehicle_name' => $row['vehicle_name'],
            ':at' => $row['at'],
            ':from' => $row['from'],
            ':to' => $row['to'],
            ':amps' => $row['amps'],
            ':phase' => $row['phase'],
            ':minutes' => $row['minutes'],
            ':energy' => $row['energy'],
            ':power' => $row['power'],
            ':cost' => $row['cost'],
            ':price_per_kwh' => $row['price_per_kwh'],
            ':km' => $row['km'],
        ]);

        $upd = $pdo->prepare(
            'UPDATE vehicles SET phase = :phase WHERE id = :id AND user_id = :user_id'
        );
        $upd->execute([
            ':phase' => $phase,
            ':id' => $vehicle['id'],
            ':user_id' => $user['id'],
        ]);

        // Eski kayıt budaması yalnızca bu kullanıcının geçmişine uygulanır.
        $countStmt = $pdo->prepare('SELECT COUNT(*) FROM charges WHERE user_id = :user_id');
        $countStmt->execute([':user_id' => $user['id']]);
        $count = (int) $countStmt->fetchColumn();
        $keep = 2000;
        if ($count > $keep) {
            $drop = $count - $keep;
            $prune = $pdo->prepare(
                'DELETE FROM charges WHERE id IN (
                    SELECT id FROM charges
                    WHERE user_id = :user_id
                    ORDER BY at ASC
                    LIMIT ' . $drop . '
                 )'
            );
            $prune->execute([':user_id' => $user['id']]);
        }

        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }

    Http::json(['charge' => mapCharge($row)], 201);
}

function findVehicle(PDO $pdo, string $userId, string $vehicleId): ?array
{
    if ($vehicleId === '') {
        return null;
    }
    $stmt = $pdo->prepare(
        'SELECT * FROM vehicles WHERE id = :id AND user_id = :user_id LIMIT 1'
    );
    $stmt->execute([':id' => $vehicleId, ':user_id' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function findSameHourCharge(PDO $pdo, string $userId, string $vehicleId): ?array
{
    $tz = new DateTimeZone('Europe/Istanbul');
    $now = new DateTimeImmutable('now', $tz);
    $hourStart = $now->setTime((int) $now->format('H'), 0, 0);
    $hourEnd = $hourStart->modify('+1 hour');
    $utc = new DateTimeZone('UTC');

    $stmt = $pdo->prepare(
        'SELECT * FROM charges
         WHERE user_id = :user_id AND vehicle_id = :vehicle_id
           AND at >= :start AND at < :end
         ORDER BY at DESC
         LIMIT 1'
    );
    $stmt->execute([
        ':user_id' => $userId,
        ':vehicle_id' => $vehicleId,
        ':start' => $hourStart->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
        ':end' => $hourEnd->setTimezone($utc)->format('Y-m-d\TH:i:s\Z'),
    ]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function mapVehicle(array $row): array
{
    return [
        'id' => $row['id'],
        'userId' => $row['user_id'],
        'name' => $row['name'],
        'batteryKwh' => (float) $row['battery_kwh'],
        'pricePerKwh' => (float) $row['price_per_kwh'],
        'phase' => (int) $row['phase'],
        'createdAt' => $row['created_at'],
    ];
}

function mapCharge(array $row): array
{
    return [
        'id' => $row['id'],
        'userId' => $row['user_id'],
        'vehicleId' => $row['vehicle_id'],
        'vehicleName' => $row['vehicle_name'],
        'at' => $row['at'],
        'from' => (float) $row['from'],
        'to' => (float) $row['to'],
        'amps' => isset($row['amps']) ? (float) $row['amps'] : null,
        'phase' => (int) $row['phase'],
        'minutes' => isset($row['minutes']) ? (float) $row['minutes'] : null,
        'energy' => isset($row['energy']) ? (float) $row['energy'] : null,
        'power' => isset($row['power']) ? (float) $row['power'] : null,
        'cost' => isset($row['cost']) ? (float) $row['cost'] : null,
        'pricePerKwh' => isset($row['price_per_kwh']) ? (float) $row['price_per_kwh'] : null,
        'km' => isset($row['km']) && $row['km'] !== null ? (float) $row['km'] : null,
    ];
}

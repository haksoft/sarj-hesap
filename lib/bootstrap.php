<?php
declare(strict_types=1);

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=()');

$configPath = dirname(__DIR__) . '/config.php';
if (!is_file($configPath)) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'config.php bulunamadı. config.example.php dosyasını kopyalayın.']);
    exit;
}

/** @var array<string, mixed> $config */
$config = require $configPath;

$jwtSecret = (string) ($config['jwt_secret'] ?? '');
if ($jwtSecret === '' || strlen($jwtSecret) < 32) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'jwt_secret yapılandırılmamış. config.secrets.php veya JWT_SECRET kullanın.']);
    exit;
}

require_once __DIR__ . '/AppUrl.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/Jwt.php';
require_once __DIR__ . '/Auth.php';
require_once __DIR__ . '/GoogleOAuth.php';
require_once __DIR__ . '/Http.php';
require_once __DIR__ . '/Tariff.php';
require_once __DIR__ . '/BotGuard.php';

// localhost/eSarj ve sarj.haksoft.tr aynı kodla çalışır
$runtime = AppUrl::resolve($config);
$config['base_path'] = $runtime['base_path'];
$config['app_url'] = $runtime['app_url'];
$config['google_redirect_uri'] = $runtime['app_url'] . '/api/auth/google/callback';

date_default_timezone_set('UTC');

$pdo = Database::connect($config);
Database::migrate($pdo);
Database::maybeImportJson($pdo, dirname(__DIR__) . '/data/db.json');
Tariff::ensureSchema($pdo);
BotGuard::ensureSchema($pdo);
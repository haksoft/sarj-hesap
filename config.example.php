<?php
declare(strict_types=1);

/**
 * Referans: gerçek dosya adıyla `config.php` kullanın (depodaki sürüm sır içermez).
 * Sırlar için: config.secrets.example.php → config.secrets.php
 */

$secretsFile = __DIR__ . '/config.secrets.php';
/** @var array<string, mixed> $secrets */
$secrets = is_file($secretsFile) ? require $secretsFile : [];

$env = static function (string $key) use ($secrets): string {
    $fromEnv = getenv($key);
    if (is_string($fromEnv) && $fromEnv !== '') {
        return $fromEnv;
    }
    $map = [
        'JWT_SECRET' => 'jwt_secret',
        'GOOGLE_CLIENT_ID' => 'google_client_id',
        'GOOGLE_CLIENT_SECRET' => 'google_client_secret',
    ];
    $localKey = $map[$key] ?? null;
    if ($localKey && !empty($secrets[$localKey])) {
        return (string) $secrets[$localKey];
    }
    return '';
};

$allowedHosts = $secrets['allowed_hosts'] ?? [];
if (!is_array($allowedHosts)) {
    $allowedHosts = [];
}
$allowedHosts = array_values(array_filter(array_map('strval', $allowedHosts)));

return [
    'db_path' => __DIR__ . '/data/esarj.sqlite',
    'jwt_secret' => $env('JWT_SECRET'),
    'token_days' => 30,
    'google_client_id' => $env('GOOGLE_CLIENT_ID'),
    'google_client_secret' => $env('GOOGLE_CLIENT_SECRET'),
    'app_url' => $env('APP_URL') !== '' ? $env('APP_URL') : (string) ($secrets['app_url'] ?? ''),
    'app_url_local' => $env('APP_URL_LOCAL') !== ''
        ? $env('APP_URL_LOCAL')
        : (string) ($secrets['app_url_local'] ?? ''),
    'allowed_hosts' => $allowedHosts,
];

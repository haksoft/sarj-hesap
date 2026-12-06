<?php
declare(strict_types=1);

final class AppUrl
{
    /**
     * config'te app_url varsa onu kullanır, yoksa istek host'undan üretir.
     * allowed_hosts doluysa yalnızca listedeki host'lara izin verilir.
     *
     * @param array<string, mixed> $config
     * @return array{app_url:string,base_path:string,scheme:string,host:string}
     */
    public static function resolve(array $config): array
    {
        $reqHost = strtolower(preg_replace('/:\d+$/', '', self::host()) ?: self::host());
        $isLocal = in_array($reqHost, ['localhost', '127.0.0.1'], true);

        // Lokal / prod ayrı sabitlenebilir
        $fixed = '';
        if ($isLocal) {
            $fixed = trim((string) ($config['app_url_local'] ?? ''));
        }
        if ($fixed === '') {
            $fixed = trim((string) ($config['app_url'] ?? ''));
        }

        if ($fixed !== '') {
            $parts = parse_url($fixed);
            $scheme = strtolower((string) ($parts['scheme'] ?? 'https'));
            $host = (string) ($parts['host'] ?? '');
            $port = isset($parts['port']) ? ':' . (int) $parts['port'] : '';
            $path = isset($parts['path']) ? rtrim((string) $parts['path'], '/') : '';
            $fixedHost = strtolower($host);

            // Prod URL lokal istekte dayatılmasın (ve tersi)
            if (
                $host === ''
                || ($fixedHost !== '' && $fixedHost !== $reqHost
                    && $fixedHost !== 'www.' . $reqHost
                    && $reqHost !== 'www.' . $fixedHost)
            ) {
                return self::fromRequest($config);
            }

            $hostPort = $host . $port;
            return [
                'scheme' => $scheme === 'http' ? 'http' : 'https',
                'host' => $hostPort,
                'base_path' => $path === '/' ? '' : $path,
                'app_url' => ($scheme === 'http' ? 'http' : 'https') . '://' . $hostPort . ($path === '/' ? '' : $path),
            ];
        }

        return self::fromRequest($config);
    }

    /**
     * İstekten uygulama kök URL'sini çıkarır.
     * Örn: http://localhost/eSarj  veya  https://sarj.haksoft.tr
     *
     * @param array<string, mixed> $config
     * @return array{app_url:string,base_path:string,scheme:string,host:string}
     */
    public static function fromRequest(array $config = []): array
    {
        $scheme = self::scheme();
        $host = self::host();
        $allowed = $config['allowed_hosts'] ?? [];
        if (is_array($allowed) && $allowed !== []) {
            $allowedNorm = array_map(static fn ($h) => strtolower((string) $h), $allowed);
            $hostOnly = strtolower(preg_replace('/:\d+$/', '', $host) ?: $host);
            if (!in_array($hostOnly, $allowedNorm, true) && !in_array(strtolower($host), $allowedNorm, true)) {
                http_response_code(400);
                header('Content-Type: application/json; charset=utf-8');
                echo json_encode(['error' => 'Geçersiz Host.']);
                exit;
            }
        }
        $basePath = self::basePath();

        return [
            'scheme' => $scheme,
            'host' => $host,
            'base_path' => $basePath,
            'app_url' => $scheme . '://' . $host . $basePath,
        ];
    }

    public static function scheme(): string
    {
        $forwarded = strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? ''));
        if ($forwarded === 'https' || $forwarded === 'http') {
            return $forwarded;
        }

        $https = $_SERVER['HTTPS'] ?? '';
        if ($https !== '' && strtolower((string) $https) !== 'off') {
            return 'https';
        }

        $port = (int) ($_SERVER['SERVER_PORT'] ?? 0);
        if ($port === 443) {
            return 'https';
        }

        return 'http';
    }

    public static function host(): string
    {
        $host = (string) ($_SERVER['HTTP_HOST'] ?? $_SERVER['SERVER_NAME'] ?? 'localhost');
        return preg_replace('/[^a-zA-Z0-9.\-:\[\]]/', '', $host) ?: 'localhost';
    }

    /**
     * SCRIPT_NAME üzerinden alt dizin kökünü bulur.
     * /eSarj/api/index.php → /eSarj
     * /api/index.php → ""
     */
    public static function basePath(): string
    {
        $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
        if ($script === '') {
            return '';
        }

        // .../api/index.php → üst dizin uygulama kökü
        if (str_ends_with($script, '/api/index.php')) {
            $base = substr($script, 0, -strlen('/api/index.php'));
            return $base === '/' ? '' : $base;
        }

        // Statik sayfa / alt script senaryoları
        $dir = str_replace('\\', '/', dirname($script));
        if ($dir === '/' || $dir === '.' || $dir === '\\') {
            return '';
        }

        if (str_ends_with($dir, '/api')) {
            $base = substr($dir, 0, -strlen('/api'));
            return ($base === '/' || $base === '') ? '' : $base;
        }

        return rtrim($dir, '/');
    }
}

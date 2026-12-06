<?php
declare(strict_types=1);

/**
 * EPDK mesken üç zamanlı gece (22:00–06:00) birim fiyatı.
 * Online kaynaklardan okur; başarısızsa önbellek / yerleşik son bilinen tarife.
 */
final class Tariff
{
    public const CACHE_KEY = 'mesken_gece';

    /** EPDK Kurul Kararı 14461 — 4 Nisan 2026 (kr/kWh) */
    private const FALLBACK_ENERGY_KR = 51.3656;
    private const FALLBACK_DIST_KR = 242.4900;
    private const FALLBACK_EFFECTIVE = '2026-04-04';
    private const FALLBACK_SOURCE = 'EPDK 14461 (yerleşik)';

    public static function ensureSchema(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS tariff_cache (
  cache_key TEXT PRIMARY KEY,
  energy_kr REAL NOT NULL,
  distribution_kr REAL NOT NULL,
  price_ex_tax REAL NOT NULL,
  price_inc_tax REAL NOT NULL,
  source TEXT,
  effective_at TEXT,
  fetched_at TEXT NOT NULL
);
SQL);
        Database::ensureColumn($pdo, 'users', 'price_updated_at', 'TEXT');
        Database::ensureColumn($pdo, 'users', 'price_source', 'TEXT');
    }

    /**
     * @return array{
     *   pricePerKwh: float,
     *   priceExTax: float,
     *   energyKr: float,
     *   distributionKr: float,
     *   source: string,
     *   effectiveAt: ?string,
     *   fetchedAt: string,
     *   updatedAt: string,
     *   online: bool,
     *   stale: bool
     * }
     */
    public static function getNightRate(PDO $pdo, bool $forceRefresh = false): array
    {
        self::ensureSchema($pdo);
        $cached = self::readCache($pdo);
        $stale = !$cached || self::isStale($cached['fetched_at']);

        if ($forceRefresh || $stale) {
            $online = self::fetchOnline();
            if ($online) {
                self::writeCache($pdo, $online);
                return self::formatResult($online, true, false);
            }
        }

        if ($cached) {
            return self::formatResult($cached, false, $stale);
        }

        $fallback = self::fallbackPayload();
        self::writeCache($pdo, $fallback);
        return self::formatResult($fallback, false, true);
    }

    /** @param array<string, mixed> $row */
    private static function formatResult(array $row, bool $online, bool $stale): array
    {
        $fetchedAt = (string) ($row['fetched_at'] ?? gmdate('c'));
        return [
            'pricePerKwh' => round((float) $row['price_inc_tax'], 4),
            'priceExTax' => round((float) $row['price_ex_tax'], 4),
            'energyKr' => (float) $row['energy_kr'],
            'distributionKr' => (float) $row['distribution_kr'],
            'source' => (string) ($row['source'] ?? ''),
            'effectiveAt' => $row['effective_at'] ?? null,
            'fetchedAt' => $fetchedAt,
            'updatedAt' => $fetchedAt,
            'online' => $online,
            'stale' => $stale,
            'label' => 'Mesken üç zamanlı · Gece (22:00–06:00)',
            'taxNote' => 'Vergiler dahil tahmini (ETV %5 + KDV %10)',
        ];
    }

    private static function isStale(string $fetchedAt): bool
    {
        $ts = strtotime($fetchedAt);
        if ($ts === false) {
            return true;
        }
        return (time() - $ts) > 6 * 3600;
    }

    private static function readCache(PDO $pdo): ?array
    {
        $stmt = $pdo->prepare('SELECT * FROM tariff_cache WHERE cache_key = :k LIMIT 1');
        $stmt->execute([':k' => self::CACHE_KEY]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /** @param array<string, mixed> $data */
    private static function writeCache(PDO $pdo, array $data): void
    {
        $stmt = $pdo->prepare(
            'INSERT INTO tariff_cache
             (cache_key, energy_kr, distribution_kr, price_ex_tax, price_inc_tax, source, effective_at, fetched_at)
             VALUES (:k, :e, :d, :ex, :inc, :src, :eff, :fetched)
             ON CONFLICT(cache_key) DO UPDATE SET
               energy_kr = excluded.energy_kr,
               distribution_kr = excluded.distribution_kr,
               price_ex_tax = excluded.price_ex_tax,
               price_inc_tax = excluded.price_inc_tax,
               source = excluded.source,
               effective_at = excluded.effective_at,
               fetched_at = excluded.fetched_at'
        );
        $stmt->execute([
            ':k' => self::CACHE_KEY,
            ':e' => $data['energy_kr'],
            ':d' => $data['distribution_kr'],
            ':ex' => $data['price_ex_tax'],
            ':inc' => $data['price_inc_tax'],
            ':src' => $data['source'],
            ':eff' => $data['effective_at'],
            ':fetched' => $data['fetched_at'],
        ]);
    }

    /** @return array<string, mixed>|null */
    private static function fetchOnline(): ?array
    {
        $html = self::httpGet('https://gesatlasi.com.tr/veri/elektrik-tarifeleri/mesken');
        if ($html === null) {
            return null;
        }

        // Tablo satırı: Mesken ... Gece ... Dağıtım
        // Örn: 51,3656 ... 242,4900
        if (
            !preg_match(
                '/Mesken\s*\(8\s*kWh\/gün\s*ve\s*altı\)[^\n]*?(\d+[.,]\d+)\s+(\d+[.,]\d+)\s+(\d+[.,]\d+)\s+(\d+[.,]\d+)\s+(\d+[.,]\d+)/iu',
                $html,
                $m
            )
            && !preg_match(
                '/Gece[^0-9]{0,40}(\d+[.,]\d+).*?Dağıtım[^0-9]{0,40}(\d+[.,]\d+)/iu',
                $html,
                $m2
            )
        ) {
            // Alternatif: düz metinden "gece 51,3656" + "dağıtım bedeli 242,49"
            if (
                preg_match('/gece\s+(\d+[.,]\d+)\s*kr/iu', $html, $ge)
                && preg_match('/dağıtım bedeli\s+(\d+[.,]\d+)\s*kr/iu', $html, $di)
            ) {
                $energyKr = self::toFloat($ge[1]);
                $distKr = self::toFloat($di[1]);
            } else {
                return null;
            }
        } else {
            if (isset($m[4], $m[5])) {
                // tek, gündüz, puant, gece, dağıtım
                $energyKr = self::toFloat($m[4]);
                $distKr = self::toFloat($m[5]);
            } else {
                $energyKr = self::toFloat($m2[1]);
                $distKr = self::toFloat($m2[2]);
            }
        }

        if ($energyKr <= 0 || $distKr <= 0 || $energyKr > 1000 || $distKr > 1000) {
            return null;
        }

        $effective = null;
        if (preg_match('/(\d{1,2}\s+[A-Za-zçğıöşüÇĞİÖŞÜ]+\s+20\d{2}).{0,40}beri geçerli/u', $html, $ef)
            || preg_match('/(4\s+Nisan\s+2026)/u', $html, $ef)
        ) {
            $effective = trim($ef[1]);
        }

        return self::buildPayload($energyKr, $distKr, 'GES Atlası / EPDK (online)', $effective);
    }

    private static function fallbackPayload(): array
    {
        return self::buildPayload(
            self::FALLBACK_ENERGY_KR,
            self::FALLBACK_DIST_KR,
            self::FALLBACK_SOURCE,
            self::FALLBACK_EFFECTIVE
        );
    }

    /** @return array<string, mixed> */
    private static function buildPayload(float $energyKr, float $distKr, string $source, ?string $effective): array
    {
        $energy = $energyKr / 100.0;
        $dist = $distKr / 100.0;
        $exTax = $energy + $dist;
        $etv = $energy * 0.05;
        $incTax = ($exTax + $etv) * 1.10;

        return [
            'energy_kr' => $energyKr,
            'distribution_kr' => $distKr,
            'price_ex_tax' => $exTax,
            'price_inc_tax' => $incTax,
            'source' => $source,
            'effective_at' => $effective,
            'fetched_at' => gmdate('c'),
        ];
    }

    private static function toFloat(string $raw): float
    {
        return (float) str_replace(',', '.', trim($raw));
    }

    private static function httpGet(string $url): ?string
    {
        $ch = curl_init($url);
        $opts = [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_TIMEOUT => 12,
            CURLOPT_USERAGENT => 'eSarjTariffBot/1.0',
            CURLOPT_HTTPHEADER => ['Accept: text/html'],
        ];
        $ca = __DIR__ . '/certs/cacert.pem';
        if (is_file($ca)) {
            $opts[CURLOPT_CAINFO] = $ca;
        }
        curl_setopt_array($ch, $opts);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        if ($raw === false || $code >= 400) {
            return null;
        }
        return (string) $raw;
    }
}

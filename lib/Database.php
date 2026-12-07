<?php
declare(strict_types=1);

final class Database
{
    public static function connect(array $config): PDO
    {
        $path = $config['db_path'];
        $dir = dirname($path);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        $pdo = new PDO('sqlite:' . $path, null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
  id TEXT PRIMARY KEY,
  email TEXT UNIQUE,
  phone TEXT UNIQUE,
  password_hash TEXT,
  google_id TEXT UNIQUE,
  name TEXT,
  avatar_url TEXT,
  created_at TEXT NOT NULL
);

CREATE TABLE IF NOT EXISTS vehicles (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  name TEXT NOT NULL,
  battery_kwh REAL NOT NULL,
  price_per_kwh REAL NOT NULL,
  phase INTEGER NOT NULL DEFAULT 1,
  created_at TEXT NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS charges (
  id TEXT PRIMARY KEY,
  user_id TEXT NOT NULL,
  vehicle_id TEXT NOT NULL,
  vehicle_name TEXT NOT NULL,
  at TEXT NOT NULL,
  "from" REAL NOT NULL,
  "to" REAL NOT NULL,
  amps REAL,
  phase INTEGER NOT NULL DEFAULT 1,
  minutes REAL,
  energy REAL,
  power REAL,
  cost REAL,
  price_per_kwh REAL,
  km REAL,
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (vehicle_id) REFERENCES vehicles(id) ON DELETE CASCADE
);

CREATE INDEX IF NOT EXISTS idx_vehicles_user ON vehicles(user_id);
CREATE INDEX IF NOT EXISTS idx_charges_user ON charges(user_id);
CREATE INDEX IF NOT EXISTS idx_charges_vehicle ON charges(vehicle_id);
SQL);

        self::ensureColumn($pdo, 'charges', 'km', 'REAL');
        self::ensureColumn($pdo, 'users', 'price_per_kwh', 'REAL DEFAULT 3.5');
        self::ensureColumn($pdo, 'users', 'price_updated_at', 'TEXT');
        self::ensureColumn($pdo, 'users', 'price_source', 'TEXT');
        self::ensureColumn($pdo, 'users', 'status', "TEXT NOT NULL DEFAULT 'active'");
        $pdo->exec(
            "UPDATE users
             SET status = 'active'
             WHERE status IS NULL OR TRIM(status) = ''"
        );

        // Mevcut kullanıcılar: ilk araç fiyatından doldur
        $pdo->exec(
            'UPDATE users
             SET price_per_kwh = COALESCE(
               (SELECT v.price_per_kwh FROM vehicles v
                WHERE v.user_id = users.id AND v.price_per_kwh > 0
                ORDER BY v.created_at ASC LIMIT 1),
               3.5
             )
             WHERE price_per_kwh IS NULL OR price_per_kwh <= 0'
        );
    }

    public static function ensureColumn(PDO $pdo, string $table, string $column, string $type): void
    {
        $stmt = $pdo->query('PRAGMA table_info(' . $table . ')');
        $cols = $stmt ? $stmt->fetchAll() : [];
        foreach ($cols as $col) {
            if (($col['name'] ?? '') === $column) {
                return;
            }
        }
        $pdo->exec('ALTER TABLE ' . $table . ' ADD COLUMN ' . $column . ' ' . $type);
    }

    public static function newId(): string
    {
        return bin2hex(random_bytes(12));
    }

    public static function maybeImportJson(PDO $pdo, string $jsonPath): void
    {
        $count = (int) $pdo->query('SELECT COUNT(*) FROM users')->fetchColumn();
        if ($count > 0 || !is_file($jsonPath)) {
            return;
        }

        $raw = file_get_contents($jsonPath);
        if ($raw === false) {
            return;
        }

        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return;
        }

        $pdo->beginTransaction();
        try {
            foreach ($data['users'] ?? [] as $user) {
                $stmt = $pdo->prepare(
                    'INSERT OR IGNORE INTO users (id, email, phone, password_hash, created_at)
                     VALUES (:id, :email, :phone, :password_hash, :created_at)'
                );
                $stmt->execute([
                    ':id' => $user['id'],
                    ':email' => $user['email'] ?? null,
                    ':phone' => $user['phone'] ?? null,
                    ':password_hash' => $user['passwordHash'] ?? null,
                    ':created_at' => $user['createdAt'] ?? gmdate('c'),
                ]);
            }

            foreach ($data['vehicles'] ?? [] as $vehicle) {
                $stmt = $pdo->prepare(
                    'INSERT OR IGNORE INTO vehicles
                     (id, user_id, name, battery_kwh, price_per_kwh, phase, created_at)
                     VALUES (:id, :user_id, :name, :battery_kwh, :price_per_kwh, :phase, :created_at)'
                );
                $stmt->execute([
                    ':id' => $vehicle['id'],
                    ':user_id' => $vehicle['userId'],
                    ':name' => $vehicle['name'],
                    ':battery_kwh' => $vehicle['batteryKwh'],
                    ':price_per_kwh' => $vehicle['pricePerKwh'],
                    ':phase' => (int) ($vehicle['phase'] ?? 1),
                    ':created_at' => $vehicle['createdAt'] ?? gmdate('c'),
                ]);
            }

            foreach ($data['charges'] ?? [] as $charge) {
                $stmt = $pdo->prepare(
                    'INSERT OR IGNORE INTO charges
                     (id, user_id, vehicle_id, vehicle_name, at, "from", "to", amps, phase, minutes, energy, power, cost, price_per_kwh)
                     VALUES
                     (:id, :user_id, :vehicle_id, :vehicle_name, :at, :from, :to, :amps, :phase, :minutes, :energy, :power, :cost, :price_per_kwh)'
                );
                $stmt->execute([
                    ':id' => $charge['id'],
                    ':user_id' => $charge['userId'],
                    ':vehicle_id' => $charge['vehicleId'],
                    ':vehicle_name' => $charge['vehicleName'],
                    ':at' => $charge['at'],
                    ':from' => $charge['from'],
                    ':to' => $charge['to'],
                    ':amps' => $charge['amps'] ?? null,
                    ':phase' => (int) ($charge['phase'] ?? 1),
                    ':minutes' => $charge['minutes'] ?? null,
                    ':energy' => $charge['energy'] ?? null,
                    ':power' => $charge['power'] ?? null,
                    ':cost' => $charge['cost'] ?? null,
                    ':price_per_kwh' => $charge['pricePerKwh'] ?? null,
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }
}

<?php
declare(strict_types=1);

/**
 * Bu dosyayı config.secrets.php olarak kopyalayın (git'e eklemeyin).
 * jwt_secret üret: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
 *
 * İsteğe bağlı üretim kilidi:
 *   'app_url' => 'https://sarj.haksoft.tr',
 *   'allowed_hosts' => ['sarj.haksoft.tr', 'localhost', '127.0.0.1'],
 */

return [
    // Bilinçli olarak kısa: üretimde ≥32 karakter rastgele anahtar zorunlu
    'jwt_secret' => 'CHANGE_ME',
    'google_client_id' => '',
    'google_client_secret' => '',
];

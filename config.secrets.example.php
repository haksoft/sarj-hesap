<?php
declare(strict_types=1);

/**
 * Kopyala: config.secrets.php
 * jwt_secret: php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
 */

return [
    'jwt_secret' => 'CHANGE_ME',
    'google_client_id' => '',
    'google_client_secret' => '',

    'app_url' => 'https://sarj.haksoft.tr',
    'app_url_local' => 'http://localhost/eSarj',

    'allowed_hosts' => [
        'localhost',
        '127.0.0.1',
        'sarj.haksoft.tr',
    ],
];

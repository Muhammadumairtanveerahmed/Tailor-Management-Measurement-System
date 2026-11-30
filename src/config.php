<?php
declare(strict_types=1);

/**
 * Database configuration.
 *
 * Defaults to MySQL/MariaDB. Override with environment variables on any host:
 *   TAILOR_DB_HOST, TAILOR_DB_PORT, TAILOR_DB_NAME, TAILOR_DB_USER, TAILOR_DB_PASS
 * Set TAILOR_DB_DRIVER=sqlite for a single-file fallback install.
 *
 * You can also create data/config.local.php (protected, outside the web root):
 *   <?php return ['mysql' => ['name' => 'tailor_db', 'user' => 'tailor', 'pass' => '...']];
 *
 * Initial admin password (first install only): TAILOR_ADMIN_PASSWORD or the
 * 'admin_password' key in data/config.local.php. If neither is set, the local
 * development password is used and must be replaced at the first login.
 */

$config = [
    'driver' => strtolower((string) (getenv('TAILOR_DB_DRIVER') ?: 'mysql')),

    'admin_password' => getenv('TAILOR_ADMIN_PASSWORD') !== false
        ? (string) getenv('TAILOR_ADMIN_PASSWORD')
        : null,

    'mysql' => [
        'host'    => (string) (getenv('TAILOR_DB_HOST') ?: '127.0.0.1'),
        'port'    => (int) (getenv('TAILOR_DB_PORT') ?: 3306),
        'name'    => (string) (getenv('TAILOR_DB_NAME') ?: 'tailor_db'),
        'user'    => (string) (getenv('TAILOR_DB_USER') ?: 'root'),
        'pass'    => getenv('TAILOR_DB_PASS') !== false ? (string) getenv('TAILOR_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'sqlite' => [
        'file' => (defined('DATA_PATH') ? DATA_PATH : dirname(__DIR__) . '/data') . '/tailor.sqlite',
    ],
];

$localFile = (defined('DATA_PATH') ? DATA_PATH : dirname(__DIR__) . '/data') . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;

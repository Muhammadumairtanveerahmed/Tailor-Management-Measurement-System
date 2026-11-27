<?php
declare(strict_types=1);

/**
 * Database configuration.
 *
 * Defaults to MySQL/MariaDB. Override with environment variables on any host:
 *   TAILOR_DB_HOST, TAILOR_DB_PORT, TAILOR_DB_NAME, TAILOR_DB_USER, TAILOR_DB_PASS
 * Set TAILOR_DB_DRIVER=sqlite for a single-file fallback install.
 */
return [
    'driver' => strtolower((string) (getenv('TAILOR_DB_DRIVER') ?: 'mysql')),

    'mysql' => [
        'host'    => (string) (getenv('TAILOR_DB_HOST') ?: '127.0.0.1'),
        'port'    => (int) (getenv('TAILOR_DB_PORT') ?: 3306),
        'name'    => (string) (getenv('TAILOR_DB_NAME') ?: 'tailor_db'),
        'user'    => (string) (getenv('TAILOR_DB_USER') ?: 'root'),
        'pass'    => getenv('TAILOR_DB_PASS') !== false ? (string) getenv('TAILOR_DB_PASS') : '',
        'charset' => 'utf8mb4',
    ],

    'sqlite' => [
        'file' => DATA_PATH . '/tailor.sqlite',
    ],
];

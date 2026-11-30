<?php
declare(strict_types=1);

/**
 * Router for PHP's built-in development server.
 * Run from the project root:  php -S 127.0.0.1:8000 -t public scripts/router.php
 */
$public = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public';
$path = parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
$path = is_string($path) ? str_replace('\\', '/', $path) : '/';

$file = realpath($public . $path);
if (
    $path !== '/'
    && $file !== false
    && is_file($file)
    && str_starts_with($file, $public . DIRECTORY_SEPARATOR)
) {
    return false; // let the built-in server serve the static asset
}

require $public . DIRECTORY_SEPARATOR . 'index.php';

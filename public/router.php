<?php
/**
 * Router for PHP's built-in development server.
 * Usage:  php -S 0.0.0.0:8000 -t public public/router.php
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$file = __DIR__ . $path;

if ($path !== '/' && is_file($file)) {
    return false; // let the server serve static assets
}
require __DIR__ . '/index.php';

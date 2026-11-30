<?php
declare(strict_types=1);

/**
 * Application bootstrap: constants, includes, session + security headers.
 */

define('BASE_PATH', dirname(__DIR__));
define('SRC_PATH', BASE_PATH . '/src');
define('VIEW_PATH', BASE_PATH . '/views');
define('DATA_PATH', BASE_PATH . '/data');
define('DB_FILE', DATA_PATH . '/tailor.sqlite');
define('APP_VERSION', '1.3.0');

$debug = getenv('TAILOR_DEBUG') === '1';
error_reporting(E_ALL);
ini_set('display_errors', $debug ? '1' : '0');
ini_set('display_startup_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
if (is_dir(DATA_PATH) && is_writable(DATA_PATH)) {
    ini_set('error_log', DATA_PATH . '/php-error.log');
}

$dbConfig = require SRC_PATH . '/config.php';
define('DB_DRIVER', ($dbConfig['driver'] === 'sqlite') ? 'sqlite' : 'mysql');
define('DB_HOST', $dbConfig['mysql']['host']);
define('DB_PORT', $dbConfig['mysql']['port']);
define('DB_NAME', $dbConfig['mysql']['name']);
define('DB_USER', $dbConfig['mysql']['user']);
define('DB_PASS', $dbConfig['mysql']['pass']);
define('DB_CHARSET', $dbConfig['mysql']['charset']);
define('ADMIN_INITIAL_PASSWORD', (string) (
    $dbConfig['admin_password']
    ?? (getenv('TAILOR_ADMIN_PASSWORD') ?: 'admin123')
));

if (DB_DRIVER === 'sqlite') {
    if (!is_dir(DATA_PATH)) {
        @mkdir(DATA_PATH, 0775, true);
    }
    if (!is_writable(DATA_PATH)) {
        http_response_code(500);
        exit('Data folder is not writable.');
    }
}

require_once SRC_PATH . '/Core/helpers.php';
require_once SRC_PATH . '/Core/database.php';
require_once SRC_PATH . '/Domain/fields.php';
require_once SRC_PATH . '/Domain/repo.php';
require_once SRC_PATH . '/Core/auth.php';
require_once SRC_PATH . '/Http/pages.php';

auth_start_session();

/* --- security headers --------------------------------------------- */
$https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';

header_remove('X-Powered-By');
header('Content-Type: text/html; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Permissions-Policy: geolocation=(), microphone=(), camera=(), payment=(), usb=()');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
header('X-Permitted-Cross-Domain-Policies: none');
header('X-Robots-Tag: noindex, nofollow, noarchive');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Expires: 0');

$csp = "default-src 'self'; "
    . "base-uri 'self'; "
    . "object-src 'none'; "
    . "frame-ancestors 'none'; "
    . "form-action 'self'; "
    . "script-src 'self'; "
    . "style-src 'self' 'unsafe-inline'; "
    . "img-src 'self' data:; "
    . "font-src 'self'; "
    . "connect-src 'self'; "
    . "media-src 'self'; "
    . "worker-src 'none'; "
    . "manifest-src 'self'";
if ($https) {
    $csp .= "; upgrade-insecure-requests";
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}
header('Content-Security-Policy: ' . $csp);

/* --- CSRF protection for every POST ------------------------------- */
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrf_verify();
}

/* --- makes sure DB schema exists ----------------------------------- */
db();

/* --- helpers for views ---------------------------------------------- */
function view(string $name, array $vars = [], bool $layout = true): void
{
    extract($vars, EXTR_SKIP);
    $content = '';
    ob_start();
    include VIEW_PATH . '/' . $name . '.php';
    $content = ob_get_clean();

    if ($layout) {
        include VIEW_PATH . '/_layout.php';
    } else {
        echo $content;
    }
}

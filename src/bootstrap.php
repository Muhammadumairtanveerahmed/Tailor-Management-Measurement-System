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
define('APP_VERSION', '1.2.0');

$dbConfig = require SRC_PATH . '/config.php';
define('DB_DRIVER', ($dbConfig['driver'] === 'sqlite') ? 'sqlite' : 'mysql');
define('DB_HOST', $dbConfig['mysql']['host']);
define('DB_PORT', $dbConfig['mysql']['port']);
define('DB_NAME', $dbConfig['mysql']['name']);
define('DB_USER', $dbConfig['mysql']['user']);
define('DB_PASS', $dbConfig['mysql']['pass']);
define('DB_CHARSET', $dbConfig['mysql']['charset']);

if (DB_DRIVER === 'sqlite') {
    if (!is_dir(DATA_PATH)) {
        @mkdir(DATA_PATH, 0775, true);
    }
    if (!is_writable(DATA_PATH)) {
        http_response_code(500);
        exit('Data folder is not writable: ' . e(DATA_PATH));
    }
}

require_once SRC_PATH . '/helpers.php';
require_once SRC_PATH . '/database.php';
require_once SRC_PATH . '/fields.php';
require_once SRC_PATH . '/repo.php';
require_once SRC_PATH . '/auth.php';
require_once SRC_PATH . '/pages.php';

auth_start_session();

/* --- security headers --------------------------------------------- */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=15552000');
}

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

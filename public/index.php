<?php
declare(strict_types=1);

/**
 * TailorPro – Tailor Management System
 * Front controller. All pages are served as ?page=name (no rewrite needed,
 * works on XAMPP, LAMP and plain shared hosting).
 */

require dirname(__DIR__) . '/src/bootstrap.php';

$page = get('page', 'dashboard');

// Whitelist routing – no user input reaches the include path directly.
$routes = [
    'login', 'logout', 'change_password', 'dashboard',
    'customers', 'customer', 'customer_new', 'customer_edit', 'customer_save', 'customer_delete',
    'measurement_new', 'measurement_edit', 'measurement_save', 'measurement_delete', 'measurement_print', 'measurement_history',
    'orders', 'order', 'order_new', 'order_edit', 'order_save', 'order_delete', 'order_status', 'order_print',
    'users', 'settings',
];
if (!in_array($page, $routes, true)) {
    http_response_code(404);
    exit('Not Found');
}

// Authentication gate (login is public).
if ($page !== 'login') {
    auth_require_login();
    if (!in_array($page, ['logout', 'change_password'], true)) {
        auth_require_password_change();
    }
}
if ($page === 'logout') {
    page_logout();
    exit;
}

// POST actions must come from our own forms (extra CSRF layer).
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && $page !== 'login') {
    csrf_verify();
}

$fn = 'page_' . $page;
if (function_exists($fn)) {
    $fn();
} else {
    http_response_code(404);
    exit('Not Found');
}

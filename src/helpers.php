<?php
declare(strict_types=1);

/** Escape for HTML output. */
function e(?string $v): string
{
    return htmlspecialchars((string) $v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Build an internal URL: url('customer', ['id' => 3]) */
function url(string $page, array $params = []): string
{
    $params = array_merge(['page' => $page], $params);
    return 'index.php?' . http_build_query($params);
}

function redirect(string $page, array $params = []): never
{
    header('Location: ' . url($page, $params));
    exit;
}

function back_to(string $fallbackPage, array $fallbackParams = []): never
{
    $ref = $_SERVER['HTTP_REFERER'] ?? '';
    // only same-site redirects
    $target = $ref !== '' && str_contains($ref, basename(dirname(__DIR__))) === false ? $ref : url($fallbackPage, $fallbackParams);
    header('Location: ' . $target);
    exit;
}

/* ---------------- Flash messages ---------------- */

function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function take_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return;
    }
    $sent = $_POST['_token'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        header('HTTP/1.1 419 CSRF Token Mismatch', true, 419);
        exit('Session expired. Please go back and try again.');
    }
}

/* ---------------- Misc ---------------- */

function post(string $key, string $default = ''): string
{
    $v = $_POST[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function get(string $key, string $default = ''): string
{
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $default;
}

function now(): string
{
    return date('Y-m-d H:i:s');
}

function today(): string
{
    return date('Y-m-d');
}

function money(float|string|null $amount): string
{
    $sym = settings_get('currency_symbol', 'Rs.');
    $n = (float) ($amount ?? 0);
    return $sym . ' ' . number_format($n, ($n == (int) $n) ? 0 : 2);
}

function fmt_date(?string $date): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : '-';
}

function status_badge(string $status): string
{
    $map = [
        'Pending' => 'info',
        'Cutting' => 'warn',
        'Stitching' => 'warn',
        'Ready' => 'success',
        'Delivered' => 'muted',
        'Cancelled' => 'danger',
    ];
    $cls = $map[$status] ?? 'muted';
    return '<span class="badge badge-' . $cls . '">' . e($status) . '</span>';
}

function is_delivered_or_cancelled(string $s): bool
{
    return in_array($s, ['Delivered', 'Cancelled'], true);
}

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

/**
 * Return a safe, same-origin path from an absolute or relative URL.
 * Used anywhere a browser-supplied URL could become a redirect target.
 */
function safe_local_url(string $candidate): ?string
{
    if ($candidate === '' || str_contains($candidate, '\\') || preg_match('/[\x00-\x1F\x7F]/', $candidate) === 1) {
        return null;
    }
    $parts = parse_url($candidate);
    if ($parts === false) {
        return null;
    }

    if (isset($parts['scheme']) || isset($parts['host'])) {
        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) {
            return null;
        }
        $host = (string) ($parts['host'] ?? '');
        if (isset($parts['port'])) {
            $host .= ':' . $parts['port'];
        }
        if (!hash_equals((string) ($_SERVER['HTTP_HOST'] ?? ''), $host)) {
            return null;
        }
    }

    $path = (string) ($parts['path'] ?? '');
    if ($path === '' || $path[0] !== '/' || str_starts_with($path, '//')) {
        return null;
    }
    $query = isset($parts['query']) ? '?' . $parts['query'] : '';
    return $path . $query;
}

function back_to(string $fallbackPage, array $fallbackParams = []): never
{
    $target = safe_local_url((string) ($_SERVER['HTTP_REFERER'] ?? ''));
    if ($target !== null) {
        header('Location: ' . $target);
        exit;
    }
    redirect($fallbackPage, $fallbackParams);
}

/** Reject anything except POST (used by destructive actions). */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        http_response_code(405);
        header('Allow: POST');
        exit('Method Not Allowed');
    }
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
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_rotate(): void
{
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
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

function valid_date(string $date): bool
{
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        return false;
    }
    $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    return $d !== false && $d->format('Y-m-d') === $date;
}

function password_is_strong(string $password): bool
{
    return strlen($password) >= 10
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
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

<?php
declare(strict_types=1);

/**
 * Authentication: hardened session handling, throttled password attempts,
 * and a login history trail in the activity table.
 */

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_name('tailor_sid');
    session_start();

    // rotate session id periodically to limit fixation risk
    $now = time();
    if (empty($_SESSION['created'])) {
        $_SESSION['created'] = $now;
    } elseif ($now - (int) $_SESSION['created'] > 1800) {
        session_regenerate_id(true);
        $_SESSION['created'] = $now;
    }
    // global idle timeout: 8 hours of inactivity logs you out
    if (!empty($_SESSION['last_seen']) && ($now - (int) $_SESSION['last_seen']) > 28800) {
        auth_logout(false);
    }
    $_SESSION['last_seen'] = $now;
}

function auth_attempt(string $username, string $password): bool
{
    // simple throttle: 5 failed tries per session, then hard stop
    $tries = $_SESSION['login_tries'] ?? 0;
    if ($tries >= 5) {
        flash('danger', 'Too many attempts. Refresh the page and try again later.');
        return false;
    }

    $user = row('SELECT * FROM users WHERE username = ? AND active = 1', [$username]);
    $hash = $user['password_hash'] ?? password_hash('decoy', PASSWORD_DEFAULT);

    $ok = password_verify($password, $hash) && $user !== null;

    if (!$ok) {
        $_SESSION['login_tries'] = $tries + 1;
        q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
            [null, 'login.failed', $username . ' @ ' . ($_SERVER['REMOTE_ADDR'] ?? ''), now()]);
        usleep(300000); // small delay to slow brute force
        return false;
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    session_regenerate_id(true);
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['created'] = time();
    unset($_SESSION['login_tries']);

    q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
        [(int) $user['id'], 'login.success', $_SERVER['REMOTE_ADDR'] ?? '', now()]);
    return true;
}

function auth_user(): ?array
{
    $id = $_SESSION['user_id'] ?? null;
    if (!$id) {
        return null;
    }
    static $u = null;
    if ($u === null) {
        $u = row('SELECT id, username, name, role FROM users WHERE id = ? AND active = 1', [(int) $id]);
        if ($u === null) {
            unset($_SESSION['user_id']);
        }
    }
    return $u;
}

function current_user_id(): ?int
{
    $u = auth_user();
    return $u ? (int) $u['id'] : null;
}

function is_admin(): bool
{
    $u = auth_user();
    return $u !== null && $u['role'] === 'admin';
}

function require_admin(): void
{
    if (!is_admin()) {
        flash('warning', 'Only administrators can access this page.');
        redirect('dashboard');
    }
}

function auth_require_login(): void
{
    if (auth_user() === null) {
        $_SESSION['after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect('login');
    }
}

function auth_logout(bool $redirect = true): void
{
    if (!empty($_SESSION['user_id'])) {
        q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
            [(int) $_SESSION['user_id'], 'logout', '', now()]);
    }
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], (bool) $p['secure'], (bool) $p['httponly']);
    }
    session_destroy();
    if ($redirect) {
        redirect('login');
    }
    exit;
}

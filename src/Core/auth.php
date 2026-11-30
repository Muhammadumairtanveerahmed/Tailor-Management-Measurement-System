<?php
declare(strict_types=1);

/**
 * Authentication: hardened session handling, throttled password attempts,
 * forced password changes and a login history trail.
 */

function auth_start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.cookie_samesite', 'Lax');
    ini_set('session.gc_maxlifetime', '28800');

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
        csrf_rotate();
    }

    // global idle timeout: 8 hours of inactivity logs you out
    if (!empty($_SESSION['last_seen']) && ($now - (int) $_SESSION['last_seen']) > 28800) {
        auth_logout();
    }
    $_SESSION['last_seen'] = $now;
}

function auth_client_ip(): string
{
    $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
    return filter_var($ip, FILTER_VALIDATE_IP) !== false ? $ip : '0.0.0.0';
}

function auth_prune_attempts(): void
{
    // Keep the audit table small without doing a write on every request.
    if (random_int(1, 100) === 1) {
        q('DELETE FROM login_attempts WHERE attempted_at < ?', [date('Y-m-d H:i:s', time() - 86400)]);
    }
}

function auth_attempt(string $username, string $password): bool
{
    $ip = auth_client_ip();
    $window = date('Y-m-d H:i:s', time() - 900);
    auth_prune_attempts();

    $ipFails = (int) scalar(
        'SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND success = 0 AND attempted_at >= ?',
        [$ip, $window]
    );
    $userFails = (int) scalar(
        'SELECT COUNT(*) FROM login_attempts WHERE username = ? AND success = 0 AND attempted_at >= ?',
        [$username, $window]
    );

    // Hard limits protect against both distributed username guessing and
    // rapid password guessing from one address. The session counter below
    // adds a third, browser-local limit.
    if ($ipFails >= 10 || $userFails >= 5) {
        $_SESSION['login_error'] = 'Too many failed attempts. Please wait 15 minutes and try again.';
        return false;
    }

    $tries = (int) ($_SESSION['login_tries'] ?? 0);
    if ($tries >= 5) {
        $_SESSION['login_error'] = 'Too many attempts. Refresh the page and try again later.';
        return false;
    }

    $user = row('SELECT * FROM users WHERE username = ? AND active = 1', [$username]);
    $hash = $user['password_hash'] ?? password_hash('decoy-value', PASSWORD_DEFAULT);
    $ok = $user !== null && password_verify($password, $hash);

    if (!$ok) {
        $_SESSION['login_tries'] = $tries + 1;
        q('INSERT INTO login_attempts (ip, username, success, attempted_at) VALUES (?,?,?,?)',
            [$ip, $username, 0, now()]);
        q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
            [null, 'login.failed', $username . ' @ ' . $ip, now()]);
        usleep(300000); // small delay to slow brute force
        $_SESSION['login_error'] = 'Invalid username or password.';
        return false;
    }

    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        q('UPDATE users SET password_hash = ? WHERE id = ?',
            [password_hash($password, PASSWORD_DEFAULT), $user['id']]);
    }

    // Successful login clears the failure count for this address and username.
    q('DELETE FROM login_attempts WHERE (ip = ? OR username = ?) AND success = 0', [$ip, $username]);

    session_regenerate_id(true);
    csrf_rotate();
    $_SESSION['user_id'] = (int) $user['id'];
    $_SESSION['created'] = time();
    unset($_SESSION['login_tries'], $_SESSION['login_error']);

    q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
        [(int) $user['id'], 'login.success', $ip, now()]);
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
        $u = row(
            'SELECT id, username, name, role, active, must_change_password
             FROM users WHERE id = ? AND active = 1',
            [(int) $id]
        );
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

function auth_require_password_change(): void
{
    $u = auth_user();
    if ($u !== null && (int) ($u['must_change_password'] ?? 0) === 1) {
        flash('warning', 'Please set a new password before continuing.');
        redirect('change_password');
    }
}

function auth_verify_current_password(string $password): bool
{
    $id = current_user_id();
    if ($id === null || $password === '') {
        return false;
    }
    $row = row('SELECT password_hash FROM users WHERE id = ? AND active = 1', [$id]);
    return $row !== null && password_verify($password, (string) $row['password_hash']);
}

function auth_logout(bool $redirect = true): void
{
    if (!empty($_SESSION['user_id'])) {
        q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
            [(int) $_SESSION['user_id'], 'logout', auth_client_ip(), now()]);
    }

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $p['path'],
            'domain' => $p['domain'],
            'secure' => (bool) $p['secure'],
            'httponly' => (bool) $p['httponly'],
            'samesite' => $p['samesite'] ?? 'Lax',
        ]);
    }
    session_destroy();

    if ($redirect) {
        redirect('login');
    }
    exit;
}

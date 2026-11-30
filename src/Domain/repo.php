<?php
declare(strict_types=1);

/* =====================================================================
 * Small portability helpers (MySQL default, SQLite fallback)
 * ===================================================================== */

function settings_key_column(): string
{
    return DB_DRIVER === 'mysql' ? 'setting_key' : 'key';
}

function sql_month(string $column): string
{
    return DB_DRIVER === 'mysql'
        ? "DATE_FORMAT($column, '%Y-%m')"
        : "strftime('%Y-%m', $column)";
}

function sql_current_month(): string
{
    return DB_DRIVER === 'mysql'
        ? "DATE_FORMAT(CURDATE(), '%Y-%m')"
        : "strftime('%Y-%m','now','localtime')";
}

function sql_cast_int(string $expression): string
{
    return DB_DRIVER === 'mysql'
        ? "CAST($expression AS SIGNED)"
        : "CAST($expression AS INTEGER)";
}

/* =====================================================================
 * Customers
 * ===================================================================== */

function customer_list(string $search = '', int $limit = 200): array
{
    $limit = max(10, min(500, $limit));
    if ($search !== '') {
        return rows(
            "SELECT * FROM customers
             WHERE name LIKE ? OR phone LIKE ? OR code LIKE ? OR email LIKE ?
             ORDER BY updated_at DESC, id DESC LIMIT {$limit}",
            ["%$search%", "%$search%", "%$search%", "%$search%"]
        );
    }
    return rows("SELECT * FROM customers ORDER BY updated_at DESC, id DESC LIMIT {$limit}");
}

function customer_count(): int
{
    return (int) scalar('SELECT COUNT(*) FROM customers');
}

function customer_find(int $id): ?array
{
    return row('SELECT * FROM customers WHERE id = ?', [$id]);
}

function customer_exists(string $name, string $phone, ?int $excludeId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM customers WHERE LOWER(name) = LOWER(?) AND COALESCE(phone, \'\') = ?';
    $params = [$name, $phone];
    if ($excludeId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    return (int) scalar($sql, $params) > 0;
}

function customer_next_code(): string
{
    $n = (int) scalar('SELECT COUNT(*) FROM customers') + 1;
    do {
        $code = 'C-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
        $n++;
    } while (row('SELECT id FROM customers WHERE code = ?', [$code]) !== null);
    return $code;
}

function customer_save(array $d, ?int $id = null): int
{
    $email = $d['email'] ?? '';
    if ($id === null) {
        q('INSERT INTO customers (code, name, phone, email, gender, address, notes, created_at)
           VALUES (?,?,?,?,?,?,?,?)',
            [customer_next_code(), $d['name'], $d['phone'], $email, $d['gender'] ?? '',
             $d['address'] ?? '', $d['notes'] ?? '', now()]);
        return insert_id();
    }
    q('UPDATE customers SET name=?, phone=?, email=?, gender=?, address=?, notes=?, updated_at=? WHERE id=?',
        [$d['name'], $d['phone'], $email, $d['gender'] ?? '', $d['address'] ?? '',
         $d['notes'] ?? '', now(), $id]);
    return $id;
}

function customer_delete(int $id): void
{
    q('DELETE FROM customers WHERE id = ?', [$id]);
}

function customer_measurements(int $customerId): array
{
    return rows('SELECT * FROM measurements WHERE customer_id = ? ORDER BY id DESC', [$customerId]);
}

function customer_orders(int $customerId): array
{
    return rows('SELECT * FROM orders WHERE customer_id = ? ORDER BY id DESC', [$customerId]);
}

/* =====================================================================
 * Measurements  (JSON data column)
 * ===================================================================== */

function measurements_for(int $customerId): array
{
    $list = rows('SELECT id, title, method, unit, fitting, garment, created_at, updated_at
                  FROM measurements WHERE customer_id = ? ORDER BY id DESC', [$customerId]);
    foreach ($list as $i => $m) {
        $full = measurement_find((int) $m['id']);
        if ($full) {
            $list[$i] = $full;
        }
    }
    return $list;
}

function measurement_find(int $id): ?array
{
    $m = row('SELECT * FROM measurements WHERE id = ?', [$id]);
    if ($m) {
        $decoded = json_decode((string) $m['data'], true);
        $m['data'] = measurement_normalize_values(is_array($decoded) ? $decoded : []);
    }
    return $m;
}

function measurement_exists(int $customerId, string $title, string $method, ?int $excludeId = null): bool
{
    $sql = 'SELECT COUNT(*) FROM measurements
            WHERE customer_id = ? AND LOWER(title) = LOWER(?) AND method = ?';
    $params = [$customerId, $title, $method];
    if ($excludeId !== null) {
        $sql .= ' AND id <> ?';
        $params[] = $excludeId;
    }
    return (int) scalar($sql, $params) > 0;
}

function measurement_save(array $d, ?int $id = null): int
{
    $json = json_encode($d['values'], JSON_UNESCAPED_UNICODE);
    $method = $d['method'] === 'suit' ? 'suit' : 'body';
    $unit = $d['unit'] === 'cm' ? 'cm' : 'in';
    $fitting = $d['fitting'] ?? 'Regular';
    // Ease is recorded for body measurements only. Existing suits never get automatic ease.
    $ease = $method === 'body' ? (string) ($d['ease'] ?? '') : '';

    if ($id === null) {
        q('INSERT INTO measurements
           (customer_id, title, method, unit, fitting, ease, garment, data, notes, created_at)
           VALUES (?,?,?,?,?,?,?,?,?,?)',
            [$d['customer_id'], $d['title'], $method, $unit, $fitting, $ease,
             $d['garment'] ?? 'Shalwar Kameez', $json, $d['notes'] ?? '', now()]);
        $id = insert_id();
        log_activity('measurement.create', $d['title'] . ' (customer ' . $d['customer_id'] . ')');
        return $id;
    }
    q('UPDATE measurements SET title=?, method=?, unit=?, fitting=?, ease=?, garment=?, data=?, notes=?, updated_at=?
       WHERE id=?',
        [$d['title'], $method, $unit, $fitting, $ease, $d['garment'] ?? 'Shalwar Kameez',
         $json, $d['notes'] ?? '', now(), $id]);
    log_activity('measurement.update', (string) $id);
    return $id;
}

function measurement_delete(int $id): void
{
    q('DELETE FROM measurements WHERE id = ?', [$id]);
    log_activity('measurement.delete', (string) $id);
}

/* =====================================================================
 * Orders
 * ===================================================================== */

function order_next_no(): string
{
    $prefix = settings_get('order_prefix', 'ORD');
    $expr = sql_cast_int('SUBSTR(order_no, INSTR(order_no, \'-\') + 1)');
    $last = (int) scalar(
        "SELECT COALESCE(MAX($expr), 0) FROM orders WHERE order_no LIKE ?",
        [$prefix . '-%']
    );
    return $prefix . '-' . ($last + 1001);
}

function order_list(array $f = []): array
{
    $sql = "SELECT o.*, c.name AS customer_name, c.phone AS customer_phone, m.title AS measurement_title
            FROM orders o
            JOIN customers c ON c.id = o.customer_id
            LEFT JOIN measurements m ON m.id = o.measurement_id
            WHERE 1=1";
    $params = [];

    $status = $f['status'] ?? '';
    if ($status !== '' && $status !== 'All') {
        $sql .= ' AND o.status = ?';
        $params[] = $status;
    }
    $due = $f['due'] ?? '';
    if ($due === 'today') {
        $sql .= ' AND o.delivery_date = CURRENT_DATE';
    } elseif ($due === 'overdue') {
        $sql .= " AND o.delivery_date < CURRENT_DATE AND o.status NOT IN ('Delivered','Cancelled')";
    } elseif ($due === 'unpaid') {
        $sql .= ' AND o.paid < o.total';
    }
    $search = trim((string) ($f['q'] ?? ''));
    if ($search !== '') {
        $sql .= ' AND (o.order_no LIKE ? OR c.name LIKE ? OR c.phone LIKE ?)';
        $params = array_merge($params, ["%$search%", "%$search%", "%$search%"]);
    }
    $sql .= ' ORDER BY o.id DESC LIMIT 500';
    return rows($sql, $params);
}

function order_find(int $id): ?array
{
    $o = row('SELECT o.*, c.name AS customer_name, c.phone AS customer_phone, c.code AS customer_code,
                     c.address AS customer_address, m.title AS measurement_title, m.data AS measurement_data, m.unit AS measurement_unit
              FROM orders o
              JOIN customers c ON c.id = o.customer_id
              LEFT JOIN measurements m ON m.id = o.measurement_id
              WHERE o.id = ?', [$id]);
    if ($o) {
        $d = json_decode((string) ($o['measurement_data'] ?? ''), true);
        $o['measurement_data'] = measurement_normalize_values(is_array($d) ? $d : []);
    }
    return $o;
}

function order_save(array $d, ?int $id = null): int
{
    $total = (float) ($d['total'] ?? 0);
    $paid = (float) ($d['paid'] ?? 0);
    if ($paid > $total) {
        $paid = $total;
    }
    $mid = ($d['measurement_id'] ?? '') !== '' ? (int) $d['measurement_id'] : null;

    if ($id === null) {
        $no = $d['order_no'] ?: order_next_no();
        q('INSERT INTO orders (order_no, customer_id, measurement_id, type, pieces, fabric, fabric_qty,
              order_date, delivery_date, status, total, paid, payment_note, notes, created_by, created_at)
           VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
            [$no, $d['customer_id'], $mid, $d['type'], max(1, (int) ($d['pieces'] ?? 1)),
             $d['fabric'] ?? '', $d['fabric_qty'] ?? '', $d['order_date'], $d['delivery_date'] ?: null,
             $d['status'], $total, $paid, $d['payment_note'] ?? '', $d['notes'] ?? '',
             current_user_id(), now()]);
        $id = insert_id();
        log_activity('order.create', $no . ' - customer ' . $d['customer_id']);
        return $id;
    }
    q('UPDATE orders SET customer_id=?, measurement_id=?, type=?, pieces=?, fabric=?, fabric_qty=?,
              order_date=?, delivery_date=?, status=?, total=?, paid=?, payment_note=?, notes=?, updated_at=?
        WHERE id=?',
        [$d['customer_id'], $mid, $d['type'], max(1, (int) ($d['pieces'] ?? 1)),
         $d['fabric'] ?? '', $d['fabric_qty'] ?? '', $d['order_date'], $d['delivery_date'] ?: null,
         $d['status'], $total, $paid, $d['payment_note'] ?? '', $d['notes'] ?? '', now(), $id]);
    log_activity('order.update', (string) $id);
    return $id;
}

function order_set_status(int $id, string $status): void
{
    q('UPDATE orders SET status = ?, updated_at = ? WHERE id = ?', [$status, now(), $id]);
    log_activity('order.status', "$id -> $status");
}

function order_delete(int $id): void
{
    q('DELETE FROM orders WHERE id = ?', [$id]);
    log_activity('order.delete', (string) $id);
}

/* =====================================================================
 * Users
 * ===================================================================== */

function user_list(): array
{
    return rows('SELECT id, username, name, role, active, must_change_password, created_at
                 FROM users ORDER BY id');
}

function user_find(int $id): ?array
{
    return row('SELECT id, username, name, role, active, must_change_password, created_at
                FROM users WHERE id = ?', [$id]);
}

function user_active_admin_count(): int
{
    return (int) scalar("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1");
}

function user_is_last_active_admin(int $id): bool
{
    $user = user_find($id);
    if (!$user || $user['role'] !== 'admin' || (int) $user['active'] !== 1) {
        return false;
    }
    return user_active_admin_count() <= 1;
}

function user_save(int $id, string $name, string $username, string $password, string $role, int $active): void
{
    if ($id > 0) {
        if ($password === '') {
            q('UPDATE users SET name=?, username=?, role=?, active=? WHERE id=?',
                [$name, $username, $role, $active, $id]);
        } else {
            // A password set by an administrator for another account is temporary.
            $mustChange = ($id === current_user_id()) ? 0 : 1;
            q('UPDATE users SET name=?, username=?, password_hash=?, role=?, active=?, must_change_password=? WHERE id=?',
                [$name, $username, password_hash($password, PASSWORD_DEFAULT), $role, $active, $mustChange, $id]);
        }
        log_activity('user.update', $username);
        return;
    }
    q('INSERT INTO users (username, password_hash, name, role, active, must_change_password, created_at)
       VALUES (?,?,?,?,?,?,?)',
        [$username, password_hash($password, PASSWORD_DEFAULT), $name, $role, $active, 1, now()]);
    log_activity('user.create', $username);
}

function user_set_password(int $id, string $password, bool $mustChange): void
{
    q('UPDATE users SET password_hash = ?, must_change_password = ? WHERE id = ?',
        [password_hash($password, PASSWORD_DEFAULT), $mustChange ? 1 : 0, $id]);
    log_activity('user.password', (string) $id);
}

function user_delete(int $id): void
{
    if ($id === current_user_id()) {
        return; // never delete yourself
    }
    $user = user_find($id);
    if (!$user) {
        return;
    }
    q('DELETE FROM users WHERE id = ?', [$id]);
    log_activity('user.delete', (string) $user['username']);
}

/* =====================================================================
 * Settings + dashboard
 * ===================================================================== */

function settings_all(): array
{
    $col = settings_key_column();
    $out = [];
    foreach (rows("SELECT `$col` AS setting_key, value FROM settings") as $r) {
        $out[$r['setting_key']] = $r['value'];
    }
    return $out;
}

function settings_get(string $key, string $default = ''): string
{
    static $cache = null;
    if ($cache === null) {
        $cache = settings_all();
    }
    return $cache[$key] ?? $default;
}

function settings_save(array $values): void
{
    $col = settings_key_column();
    if (DB_DRIVER === 'mysql') {
        $st = db()->prepare("INSERT INTO settings (`$col`, value) VALUES (?, ?)
                             ON DUPLICATE KEY UPDATE value = VALUES(value)");
    } else {
        $st = db()->prepare("INSERT INTO settings (`$col`, value) VALUES (?, ?)
                             ON CONFLICT(`$col`) DO UPDATE SET value = excluded.value");
    }
    foreach ($values as $k => $v) {
        $st->execute([(string) $k, (string) $v]);
    }
    log_activity('settings.update', implode(',', array_keys($values)));
}

function dashboard_stats(): array
{
    $today = today();
    $month = sql_month('order_date');
    $nowMonth = sql_current_month();
    return [
        'customers'      => customer_count(),
        'open'           => (int) scalar("SELECT COUNT(*) FROM orders WHERE status NOT IN ('Delivered','Cancelled')"),
        'today_delivery' => (int) scalar('SELECT COUNT(*) FROM orders WHERE delivery_date = ?', [$today]),
        'overdue'        => (int) scalar(
            "SELECT COUNT(*) FROM orders WHERE delivery_date < ? AND status NOT IN ('Delivered','Cancelled')",
            [$today]
        ),
        'ready'          => (int) scalar("SELECT COUNT(*) FROM orders WHERE status = 'Ready'"),
        'month_orders'   => (int) scalar("SELECT COUNT(*) FROM orders WHERE $month = $nowMonth"),
        'month_billed'   => (float) scalar("SELECT COALESCE(SUM(total),0) FROM orders WHERE $month = $nowMonth"),
        'month_received' => (float) scalar("SELECT COALESCE(SUM(paid),0) FROM orders WHERE $month = $nowMonth"),
        'due'            => (float) scalar("SELECT COALESCE(SUM(total - paid),0) FROM orders WHERE status NOT IN ('Cancelled')"),
    ];
}

function activity_log(int $limit = 20): array
{
    return rows(
        "SELECT a.*, u.name AS user_name FROM activity a
         LEFT JOIN users u ON u.id = a.user_id ORDER BY a.id DESC LIMIT {$limit}"
    );
}

function log_activity(string $action, string $detail = ''): void
{
    q('INSERT INTO activity (user_id, action, detail, created_at) VALUES (?,?,?,?)',
        [current_user_id(), $action, $detail, now()]);
}

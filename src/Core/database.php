<?php
declare(strict_types=1);

/**
 * Database access + schema management.
 *
 * MySQL/MariaDB is the default driver; SQLite is kept as a single-file fallback.
 * Both drivers are reached through the same PDO helpers in this file, so the
 * repository layer never needs to know which database is running.
 */

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    if (DB_DRIVER === 'sqlite') {
        if (!is_dir(DATA_PATH)) {
            mkdir(DATA_PATH, 0775, true);
        }
        $fresh = !file_exists(DB_FILE);
        $pdo = new PDO('sqlite:' . DB_FILE, null, null, $options);
        $pdo->exec('PRAGMA foreign_keys = ON');
        $pdo->exec('PRAGMA journal_mode = WAL');

        if ($fresh) {
            migrate($pdo);
            seed($pdo);
        } else {
            ensure_sqlite_columns($pdo);
        }
        return $pdo;
    }

    /* ---------------- MySQL / MariaDB ---------------- */
    $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';charset=' . DB_CHARSET;
    $dbDsn = $dsn . ';dbname=' . DB_NAME;
    $name = '`' . str_replace('`', '``', DB_NAME) . '`';

    try {
        // Preferred path: the database already exists and the app user can use it.
        $pdo = new PDO($dbDsn, DB_USER, DB_PASS, $options);
    } catch (PDOException $e) {
        // First-run/bootstrap path: create the database, then connect again.
        $server = new PDO($dsn, DB_USER, DB_PASS, $options);
        $server->exec("CREATE DATABASE IF NOT EXISTS $name CHARACTER SET " . DB_CHARSET . " COLLATE " . DB_CHARSET . "_unicode_ci");
        $pdo = new PDO($dbDsn, DB_USER, DB_PASS, $options);
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');

    $fresh = (int) $pdo->query(
        "SELECT COUNT(*) FROM information_schema.tables
         WHERE table_schema = DATABASE() AND table_name = 'users'"
    )->fetchColumn() === 0;

    if ($fresh) {
        migrate_mysql($pdo);
        seed_mysql($pdo);
    } else {
        ensure_mysql_columns($pdo);
    }
    return $pdo;
}

function q(string $sql, array $params = []): PDOStatement
{
    $st = db()->prepare($sql);
    $st->execute($params);
    return $st;
}

function row(string $sql, array $params = []): ?array
{
    $r = q($sql, $params)->fetch();
    return $r === false ? null : $r;
}

function rows(string $sql, array $params = []): array
{
    return q($sql, $params)->fetchAll();
}

function scalar(string $sql, array $params = []): mixed
{
    $v = q($sql, $params)->fetchColumn();
    return $v === false ? null : $v;
}

function insert_id(): int
{
    return (int) db()->lastInsertId();
}

/* =====================================================================
 * MySQL schema
 * ===================================================================== */

function migrate_mysql(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE users (
    id                   INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username             VARCHAR(60) NOT NULL UNIQUE,
    password_hash        VARCHAR(255) NOT NULL,
    name                 VARCHAR(100) NOT NULL DEFAULT '',
    role                 VARCHAR(20) NOT NULL DEFAULT 'staff',
    active               TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 0,
    created_at           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE settings (
    setting_key VARCHAR(60) NOT NULL PRIMARY KEY,
    value       TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE customers (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code       VARCHAR(20) UNIQUE,
    name       VARCHAR(100) NOT NULL,
    phone      VARCHAR(30),
    email      VARCHAR(120),
    gender     VARCHAR(20),
    address    VARCHAR(200),
    notes      TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NULL DEFAULT NULL,
    INDEX idx_customers_name (name),
    INDEX idx_customers_phone (phone)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE measurements (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    customer_id INT UNSIGNED NOT NULL,
    title       VARCHAR(100) NOT NULL DEFAULT '',
    method      VARCHAR(20) NOT NULL DEFAULT 'body',
    unit        VARCHAR(5) NOT NULL DEFAULT 'in',
    fitting     VARCHAR(30) NOT NULL DEFAULT 'Regular',
    ease        VARCHAR(80) NOT NULL DEFAULT '',
    garment     VARCHAR(60) NOT NULL DEFAULT 'Shalwar Kameez',
    data        TEXT NOT NULL,
    notes       TEXT,
    created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME NULL DEFAULT NULL,
    INDEX idx_measurements_customer (customer_id),
    CONSTRAINT fk_measurements_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE orders (
    id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    order_no      VARCHAR(30) NOT NULL UNIQUE,
    customer_id   INT UNSIGNED NOT NULL,
    measurement_id INT UNSIGNED NULL DEFAULT NULL,
    type          VARCHAR(80) NOT NULL DEFAULT 'Shalwar Kameez (2 pc)',
    pieces        INT NOT NULL DEFAULT 1,
    fabric        VARCHAR(120),
    fabric_qty    VARCHAR(60),
    order_date    DATE NOT NULL,
    delivery_date DATE NULL DEFAULT NULL,
    status        VARCHAR(20) NOT NULL DEFAULT 'Pending',
    total         DECIMAL(12,2) NOT NULL DEFAULT 0,
    paid          DECIMAL(12,2) NOT NULL DEFAULT 0,
    payment_note  VARCHAR(200),
    notes         TEXT,
    created_by    INT UNSIGNED NULL DEFAULT NULL,
    created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at    DATETIME NULL DEFAULT NULL,
    INDEX idx_orders_customer (customer_id),
    INDEX idx_orders_status (status),
    INDEX idx_orders_delivery (delivery_date),
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE CASCADE,
    CONSTRAINT fk_orders_measurement FOREIGN KEY (measurement_id) REFERENCES measurements(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE activity (
    id         INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id    INT UNSIGNED NULL DEFAULT NULL,
    action     VARCHAR(80) NOT NULL,
    detail     TEXT,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip           VARCHAR(45) NOT NULL,
    username     VARCHAR(60) NOT NULL DEFAULT '',
    success      TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_ip (ip, attempted_at),
    INDEX idx_login_attempts_user (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);
}

function mysql_column_exists(PDO $pdo, string $table, string $column): bool
{
    $st = $pdo->prepare(
        'SELECT COUNT(*) FROM information_schema.columns
         WHERE table_schema = DATABASE() AND table_name = ? AND column_name = ?'
    );
    $st->execute([$table, $column]);
    return (int) $st->fetchColumn() > 0;
}

function ensure_mysql_columns(PDO $pdo): void
{
    $addedPasswordFlag = false;
    $add = [
        ['customers', 'email',      "VARCHAR(120) NULL AFTER phone"],
        ['measurements', 'method',  "VARCHAR(20) NOT NULL DEFAULT 'body' AFTER title"],
        ['measurements', 'unit',    "VARCHAR(5) NOT NULL DEFAULT 'in' AFTER method"],
        ['measurements', 'fitting', "VARCHAR(30) NOT NULL DEFAULT 'Regular' AFTER unit"],
        ['measurements', 'ease',    "VARCHAR(80) NOT NULL DEFAULT '' AFTER fitting"],
        ['users', 'must_change_password', "TINYINT(1) NOT NULL DEFAULT 0 AFTER active"],
    ];
    foreach ($add as [$table, $column, $definition]) {
        if (!mysql_column_exists($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            if ($table === 'users' && $column === 'must_change_password') {
                $addedPasswordFlag = true;
            }
        }
    }
    if (!mysql_column_exists($pdo, 'settings', 'setting_key')) {
        $pdo->exec('ALTER TABLE `settings` CHANGE COLUMN `key` `setting_key` VARCHAR(60) NOT NULL PRIMARY KEY');
    }
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS login_attempts (
    id           BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    ip           VARCHAR(45) NOT NULL,
    username     VARCHAR(60) NOT NULL DEFAULT '',
    success      TINYINT(1) NOT NULL DEFAULT 0,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_login_attempts_ip (ip, attempted_at),
    INDEX idx_login_attempts_user (username, attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    if ($addedPasswordFlag) {
        flag_default_password_users($pdo);
    }
}

function flag_default_password_users(PDO $pdo): void
{
    $users = $pdo->query('SELECT id, password_hash FROM users')->fetchAll();
    $update = $pdo->prepare('UPDATE users SET must_change_password = 1 WHERE id = ?');
    foreach ($users as $user) {
        if (password_verify('admin123', (string) $user['password_hash'])) {
            $update->execute([(int) $user['id']]);
        }
    }
}

function seed_mysql(PDO $pdo): void
{
    $pdo->prepare('INSERT INTO users (username, password_hash, name, role, active, must_change_password)
                   VALUES (?,?,?,?,?,?)')
        ->execute([
            'admin',
            password_hash(ADMIN_INITIAL_PASSWORD, PASSWORD_DEFAULT),
            'Shop Admin',
            'admin',
            1,
            1,
        ]);

    $settings = [
        'shop_name'       => 'My Tailor Shop',
        'shop_tagline'    => 'Shalwar Kameez · Suits · Alterations · Tailoring',
        'shop_address'    => 'Main Bazaar, Your City',
        'shop_phone'      => '0300-0000000',
        'currency_symbol' => 'Rs.',
        'measurement_unit'=> 'inch',
        'default_loosing' => 'Chest +3", Waist +3", Hip +3"',
        'order_prefix'    => 'ORD',
    ];
    $ins = $pdo->prepare('INSERT INTO settings (setting_key, value) VALUES (?, ?)');
    foreach ($settings as $k => $v) {
        $ins->execute([$k, $v]);
    }

    $pdo->prepare('INSERT INTO customers (code, name, phone, email, gender, address, notes)
                   VALUES (?,?,?,?,?,?,?)')
        ->execute(['C-0001', 'Demo Customer', '0300-1234567', 'demo@example.com', 'Male', 'Main Bazaar', 'Demo record - edit or delete me']);
    $cid = (int) $pdo->lastInsertId();

    $data = json_encode([
        'kameez_length' => '42', 'shoulder' => '18', 'chest' => '40', 'waist' => '38', 'hip' => '42',
        'daman' => '24', 'sleeve' => '24', 'sleeve_opening' => '5.5', 'armhole' => '9', 'bicep' => '12',
        'neck_width' => '6.5', 'neck_front' => '7', 'neck_back' => '1.5', 'collar' => '15.5', 'chaak' => '15',
        'sw_length' => '40', 'sw_waist' => '38', 'paincha' => '8', 'aasan' => '14', 'thigh' => '24', 'knee' => '18', 'sw_hip' => '42',
    ], JSON_UNESCAPED_UNICODE);
    $pdo->prepare('INSERT INTO measurements (customer_id, title, method, unit, fitting, ease, garment, data, notes)
                   VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$cid, 'Demo Measurement', 'body', 'in', 'Regular', 'Chest +3", Waist +3"', 'Shalwar Kameez', $data, 'Standard fit']);
    $mid = (int) $pdo->lastInsertId();

    $pdo->prepare('INSERT INTO orders (order_no, customer_id, measurement_id, type, pieces, order_date,
                   delivery_date, status, total, paid, notes, created_by)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,1)')
        ->execute(['ORD-1001', $cid, $mid, 'Shalwar Kameez (2 pc)', 1, date('Y-m-d'),
            date('Y-m-d', strtotime('+5 days')), 'Stitching', 2500, 1000, 'Demo order']);
}

/* =====================================================================
 * SQLite schema (fallback) + upgrades
 * ===================================================================== */

function migrate(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE users (
    id                   INTEGER PRIMARY KEY AUTOINCREMENT,
    username             TEXT UNIQUE NOT NULL,
    password_hash        TEXT NOT NULL,
    name                 TEXT NOT NULL DEFAULT '',
    role                 TEXT NOT NULL DEFAULT 'staff',
    active               INTEGER NOT NULL DEFAULT 1,
    must_change_password INTEGER NOT NULL DEFAULT 0,
    created_at           TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE settings (
    key   TEXT PRIMARY KEY,
    value TEXT
);

CREATE TABLE customers (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    code       TEXT UNIQUE,
    name       TEXT NOT NULL,
    phone      TEXT,
    email      TEXT,
    gender     TEXT,
    address    TEXT,
    notes      TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at TEXT
);
CREATE INDEX idx_customers_name ON customers(name);
CREATE INDEX idx_customers_phone ON customers(phone);

CREATE TABLE measurements (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    title       TEXT NOT NULL DEFAULT '',
    method      TEXT NOT NULL DEFAULT 'body',
    unit        TEXT NOT NULL DEFAULT 'in',
    fitting     TEXT NOT NULL DEFAULT 'Regular',
    ease        TEXT NOT NULL DEFAULT '',
    garment     TEXT NOT NULL DEFAULT 'Shalwar Kameez',
    data        TEXT NOT NULL DEFAULT '{}',
    notes       TEXT,
    created_at  TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at  TEXT
);
CREATE INDEX idx_measurements_customer ON measurements(customer_id);

CREATE TABLE orders (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    order_no      TEXT UNIQUE NOT NULL,
    customer_id   INTEGER NOT NULL REFERENCES customers(id) ON DELETE CASCADE,
    measurement_id INTEGER REFERENCES measurements(id) ON DELETE SET NULL,
    type          TEXT NOT NULL DEFAULT 'Shalwar Kameez (2 pc)',
    pieces        INTEGER NOT NULL DEFAULT 1,
    fabric        TEXT,
    fabric_qty    TEXT,
    order_date    TEXT NOT NULL,
    delivery_date TEXT,
    status        TEXT NOT NULL DEFAULT 'Pending',
    total         REAL NOT NULL DEFAULT 0,
    paid          REAL NOT NULL DEFAULT 0,
    payment_note  TEXT,
    notes         TEXT,
    created_by    INTEGER,
    created_at    TEXT NOT NULL DEFAULT (datetime('now','localtime')),
    updated_at    TEXT
);
CREATE INDEX idx_orders_customer ON orders(customer_id);
CREATE INDEX idx_orders_status ON orders(status);
CREATE INDEX idx_orders_delivery ON orders(delivery_date);

CREATE TABLE activity (
    id      INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER,
    action  TEXT NOT NULL,
    detail  TEXT,
    created_at TEXT NOT NULL DEFAULT (datetime('now','localtime'))
);

CREATE TABLE login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    ip           TEXT NOT NULL,
    username     TEXT NOT NULL DEFAULT '',
    success      INTEGER NOT NULL DEFAULT 0,
    attempted_at TEXT NOT NULL
);
CREATE INDEX idx_login_attempts_ip ON login_attempts(ip, attempted_at);
CREATE INDEX idx_login_attempts_user ON login_attempts(username, attempted_at);
SQL);
}

function ensure_sqlite_columns(PDO $pdo): void
{
    $addedPasswordFlag = false;
    $add = [
        ['customers', 'email',      "TEXT"],
        ['measurements', 'method',  "TEXT NOT NULL DEFAULT 'body'"],
        ['measurements', 'unit',    "TEXT NOT NULL DEFAULT 'in'"],
        ['measurements', 'fitting', "TEXT NOT NULL DEFAULT 'Regular'"],
        ['measurements', 'ease',    "TEXT NOT NULL DEFAULT ''"],
        ['users', 'must_change_password', "INTEGER NOT NULL DEFAULT 0"],
    ];
    foreach ($add as [$table, $column, $definition]) {
        $exists = false;
        foreach ($pdo->query("PRAGMA table_info(`$table`)")->fetchAll() as $col) {
            if (($col['name'] ?? '') === $column) {
                $exists = true;
                break;
            }
        }
        if (!$exists) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
            if ($table === 'users' && $column === 'must_change_password') {
                $addedPasswordFlag = true;
            }
        }
    }
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS login_attempts (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    ip           TEXT NOT NULL,
    username     TEXT NOT NULL DEFAULT '',
    success      INTEGER NOT NULL DEFAULT 0,
    attempted_at TEXT NOT NULL
)
SQL);
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_attempts_ip ON login_attempts(ip, attempted_at)');
    $pdo->exec('CREATE INDEX IF NOT EXISTS idx_login_attempts_user ON login_attempts(username, attempted_at)');
    if ($addedPasswordFlag) {
        flag_default_password_users($pdo);
    }
}

function seed(PDO $pdo): void
{
    $pdo->prepare('INSERT INTO users (username, password_hash, name, role, active, must_change_password)
                   VALUES (?,?,?,?,?,?)')
        ->execute([
            'admin',
            password_hash(ADMIN_INITIAL_PASSWORD, PASSWORD_DEFAULT),
            'Shop Admin',
            'admin',
            1,
            1,
        ]);

    $settings = [
        'shop_name'       => 'My Tailor Shop',
        'shop_tagline'    => 'Shalwar Kameez · Suits · Alterations · Tailoring',
        'shop_address'    => 'Main Bazaar, Your City',
        'shop_phone'      => '0300-0000000',
        'currency_symbol' => 'Rs.',
        'measurement_unit'=> 'inch',
        'default_loosing' => 'Chest +3", Waist +3", Hip +3"',
        'order_prefix'    => 'ORD',
    ];
    $ins = $pdo->prepare("INSERT INTO settings (key, value) VALUES (?, ?)");
    foreach ($settings as $k => $v) {
        $ins->execute([$k, $v]);
    }

    $pdo->prepare('INSERT INTO customers (code, name, phone, email, gender, address, notes)
                   VALUES (?,?,?,?,?,?,?)')
        ->execute(['C-0001', 'Demo Customer', '0300-1234567', 'demo@example.com', 'Male', 'Main Bazaar', 'Demo record - edit or delete me']);
    $cid = (int) $pdo->lastInsertId();

    $data = json_encode([
        'kameez_length' => '42', 'shoulder' => '18', 'chest' => '40', 'waist' => '38', 'hip' => '42',
        'daman' => '24', 'sleeve' => '24', 'sleeve_opening' => '5.5', 'armhole' => '9', 'bicep' => '12',
        'neck_width' => '6.5', 'neck_front' => '7', 'neck_back' => '1.5', 'collar' => '15.5', 'chaak' => '15',
        'sw_length' => '40', 'sw_waist' => '38', 'paincha' => '8', 'aasan' => '14', 'thigh' => '24', 'knee' => '18', 'sw_hip' => '42',
    ], JSON_UNESCAPED_UNICODE);
    $pdo->prepare('INSERT INTO measurements (customer_id, title, method, unit, fitting, ease, garment, data, notes)
                   VALUES (?,?,?,?,?,?,?,?,?)')
        ->execute([$cid, 'Demo Measurement', 'body', 'in', 'Regular', 'Chest +3", Waist +3"', 'Shalwar Kameez', $data, 'Standard fit']);
    $mid = (int) $pdo->lastInsertId();

    $pdo->prepare("INSERT INTO orders (order_no, customer_id, measurement_id, type, pieces, order_date,
                   delivery_date, status, total, paid, notes, created_by)
                   VALUES (?,?,?,?,?,?,?,?,?,?,?,1)")
        ->execute(['ORD-1001', $cid, $mid, 'Shalwar Kameez (2 pc)', 1, date('Y-m-d'),
            date('Y-m-d', strtotime('+5 days')), 'Stitching', 2500, 1000, 'Demo order']);
}

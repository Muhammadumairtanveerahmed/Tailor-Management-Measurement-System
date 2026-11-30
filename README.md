# TailorPro — PHP Tailor Management & Measurement System

Paperless tailor shop software: customer records, a complete Shalwar Kameez measurement book,
stitching orders with delivery dates, payments, and printable measurement + job slips.
The interface is entirely in professional English.

Built with plain **PHP 8 + PDO**, **MySQL/MariaDB** by default, and **SQLite** as a single-file
fallback. No framework, no Composer, no build step, no external service or API.

---

## Quick start (XAMPP — Windows)

1. Copy this folder to `C:\xampp\htdocs\tailor`.
2. Start **Apache** and **MySQL** in the XAMPP Control Panel.
3. Before the first visit, create `data/config.local.php` with a strong initial password:
   ```php
   <?php
   return [
       'driver' => 'mysql',
       'admin_password' => 'ChooseAStrongPassword123',
       'mysql' => [
           'host' => '127.0.0.1',
           'port' => 3306,
           'name' => 'tailor_db',
           'user' => 'root',
           'pass' => '',
           'charset' => 'utf8mb4',
       ],
   ];
   ```
4. Open `http://localhost/tailor/public/` and log in with username `admin` and the password
   you chose above.
5. The application **forces a password change at the first login**. Complete it before
   using any other page.

The database, tables and demo records are created automatically on first run. If a database
already exists, use **Change Password** in the sidebar to replace the current password.

### Built-in PHP development server

Run `scripts/start-server.bat` (Windows) and open `http://127.0.0.1:8000/`.
From a terminal: `php -S 127.0.0.1:8000 -t public scripts/router.php`.

### VPS / nginx (one command)

```bash
curl -fsSL https://raw.githubusercontent.com/Muhammadumairtanveerahmed/Tailor-Management-Measurement-System/main/deploy/install-nginx.sh -o /tmp/tailor-install.sh
sudo bash /tmp/tailor-install.sh
```

The installer installs nginx, PHP-FPM and MySQL, clones the project, generates a **strong
random initial admin password**, writes it to `data/config.local.php`, and prints it once.
It never adds SSH keys and never displays credentials on the login screen. Re-running it
keeps the existing database and configuration. Enable HTTPS with a valid certificate before
real use.

---

## Features

### Customers
- Registration with database saving and duplicate protection
- Listing with search by name, phone, code or email
- Edit and delete with confirmation (delete cascades measurements and orders)
- Profile with contact details, registration date, previous measurements and orders
- Profile actions: **View Profile**, **Add Measurement**, **Measurement History**,
  **Create Stitching Order**

### Measurements
Two methods:

1. **Body Measurement** — taken on the customer's body; custom ease is recorded separately.
2. **Existing Stitched Suit Measurement** — measured flat from a stitched suit;
   **no automatic ease is applied**.

| Group | Fields |
|---|---|
| **Kameez / Shirt** | Length, Shoulder (Teera), Chest, Waist, Hip, Daman, Sleeve Length, Sleeve Opening, Armhole, Bicep, Neck Width, Front Neck Depth, Back Neck Depth, Collar Size, Side Slit / Chaak |
| **Shalwar / Trouser** | Length, Waist, Paincha, Aasan, Thigh, Knee, Hip / Seat |
| **Style / Notes** | Style instructions, Fabric, Any other measurement / note |

- Inches and centimeters; fitting preference (Regular / Slim / Loose / Custom)
- Multiple profiles per customer; save, edit, copy, history and printable slip
- Values are stored exactly as typed — `40`, `40.5` and `39 1/2` all work
- Validation rejects malformed numbers and duplicate profile titles

### Orders / jobs
- Order types, fabric, pieces, order date, delivery date and status pipeline
  (`Pending → Cutting → Stitching → Ready → Delivered`)
- Total, received amount, automatic balance and payment note
- Attach a measurement profile; the job slip prints with the measurements
- Filters by status, due today, overdue, unpaid, and text search
- Printable job card / delivery slip

### Dashboard and interface
- Open orders, overdue, delivery today, ready, customers, monthly orders
- Monthly billed / received / outstanding money, latest orders and admin activity log
- Light and dark theme with a saved preference; print pages always stay light
- Responsive layout for desktop and mobile

### Administration
- Users: admin/staff roles, enable/disable, strong passwords (minimum 10 characters)
- Settings: shop name, tagline, address, phone, currency, order prefix, default ease note
- Passwords set by an administrator are temporary for that user and must be changed at
  that user's next login

---

## Database

MySQL/MariaDB is the default. SQLite is a single-file fallback:
`TAILOR_DB_DRIVER=sqlite`.

### Environment variables
```bash
TAILOR_DB_HOST=127.0.0.1
TAILOR_DB_PORT=3306
TAILOR_DB_NAME=tailor_db
TAILOR_DB_USER=tailor_user
TAILOR_DB_PASS=strong-database-password
TAILOR_ADMIN_PASSWORD=ChooseAStrongPassword123
```

### Local configuration file (recommended)

Create `data/config.local.php` — protected, outside `public/`:

```php
<?php
return [
    'driver' => 'mysql',
    'admin_password' => 'ChooseAStrongPassword123',
    'mysql' => [
        'host' => '127.0.0.1',
        'name' => 'tailor_db',
        'user' => 'tailor',
        'pass' => 'your-strong-password',
    ],
];
```

This file overrides environment variables and keeps credentials out of web-server config.
It is excluded from Git.

---

## Security

| Protection | Implementation |
|---|---|
| Password storage | `password_hash()` (bcrypt), automatic rehash on login |
| Password policy | minimum 10 characters with upper, lower and number; forced change for temporary passwords |
| SQL injection | PDO prepared statements throughout |
| XSS | all output escaped with `htmlspecialchars()` |
| CSRF | token on every POST form, verified server-side (419 on mismatch) |
| Destructive actions | delete/status changes accept POST only; GET returns 405 |
| Brute force | per-IP, per-user and per-session throttling with delay and audit log |
| Session | HttpOnly + SameSite cookies, ID regeneration, idle timeout |
| Redirects | same-origin validation; no open redirects |
| Browser headers | strict CSP (`script-src 'self'`, no inline JavaScript), `nosniff`, `DENY` framing, `no-store`, HSTS on HTTPS |
| Access control | login required on every page; users/settings admin-only |
| Filesystem | only `public/` is the web root; `src/`, `views/`, `data/`, `deploy/`, `scripts/` and `docs/` are denied |

> Deploy over **HTTPS** in production and change every temporary password immediately.

---

## Project structure

```
tailor/
├── public/                 web root (document root)
│   ├── index.php           front controller (whitelisted ?page= routing)
│   ├── .htaccess           Apache hardening
│   └── assets/             style.css, app.js, theme-init.js, Font Awesome (woff2)
├── src/                    application code (never web-accessible)
│   ├── bootstrap.php       constants, session, security headers, CSP, CSRF
│   ├── config.php          database + initial-password configuration
│   ├── Core/               helpers.php, auth.php, database.php
│   ├── Domain/             fields.php, repo.php
│   └── Http/               pages.php (controllers)
├── views/                  templates (layout, pages, printable slips)
├── data/                   runtime data (SQLite fallback, config.local.php, logs)
├── scripts/                router.php, start-server.bat
├── deploy/                 install-nginx.sh, nginx.conf.example
├── docs/                   SRS PDF and screenshots
└── README.md
```

---

## Backup / restore

### MySQL
```bash
mysqldump -u tailor -p tailor_db > tailor_db_backup.sql
mysql -u tailor -p tailor_db < tailor_db_backup.sql
```

### SQLite fallback
Copy `data/tailor.sqlite`. Restoring the file restores all customers, measurements and orders.
The runtime database and local config are excluded from Git.

---

## Default demo data

First run creates a **Demo Customer**, a **Demo Measurement** and `ORD-1001` so the interface
is not empty. Delete them when you start real work.

---

## Customising the measurement fields

Edit `src/Domain/fields.php` → `measurement_groups()` and add a row:

```php
['my_field', 'My Label', 'Hint text', 'in'],   // 'in' = numeric inch/cm box
['note_field', 'Free text label', 'Hint', 'text'],
```

Fields are stored as JSON, so no migration is needed — old measurements stay intact.

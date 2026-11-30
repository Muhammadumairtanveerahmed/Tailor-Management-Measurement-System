# TailorPro — PHP Tailor Management & Measurement System

Paperless tailor shop software: customer records, a complete Shalwar Kameez measurement book,
stitching orders with delivery dates, payments, and printable measurement + job slips.
The entire interface is in professional English.

Built with plain **PHP 8 + PDO**, **MySQL/MariaDB** by default, and **SQLite** as a single-file
fallback. No framework, no Composer, no build step.

---

## Quick start (XAMPP — Windows)

1. Copy this folder to `C:\xampp\htdocs\tailor`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open `http://localhost/tailor/public/`.
4. Log in with:
   - **username:** `admin`
   - **password:** `admin123`
5. Go to **Users → Edit** and change the password immediately.

The MySQL database `tailor_db`, its tables and demo data are created automatically on first run.

### Quick start (built-in PHP server)

Double-click `START-SERVER.bat` and open `http://localhost:8000`.

### Quick start (Linux / VPS — nginx)

1. Install nginx, PHP-FPM, MySQL and extensions:
   ```bash
   apt update && apt install -y git nginx mysql-server php-fpm php-mysql php-cli php-sqlite3
   ```
2. Clone the project and enable the nginx site:
   ```bash
   git clone https://github.com/Muhammadumairtanveerahmed/Tailor-Management-Measurement-System.git /var/www/tailor
   cp /var/www/tailor/deploy/nginx.conf.example /etc/nginx/sites-available/tailor
   ln -sf /etc/nginx/sites-available/tailor /etc/nginx/sites-enabled/tailor
   rm -f /etc/nginx/sites-enabled/default
   nginx -t && systemctl reload nginx
   ```
3. Create the MySQL database/user and add credentials to
   `/var/www/tailor/data/config.local.php` (see **Database** below).
4. Make `data/` writable:
   ```bash
   chown -R www-data:www-data /var/www/tailor
   chmod 775 /var/www/tailor/data
   ```
5. Open the site and log in with `admin` / `admin123`.

---

## Features

### Customers
- Registration with database saving and duplicate protection
- Listing with live search by name, mobile number, code or email
- Edit and delete with confirmation (delete cascades measurements and orders)
- Customer profile with contact details, registration date, previous measurements and orders
- Profile buttons: **View Profile**, **Add Measurement**, **Measurement History**,
  **Create Stitching Order**

### Measurements
Two methods:

1. **Body Measurement** — taken on the customer's body; ease is recorded separately.
2. **Existing Stitched Suit Measurement** — measured flat from a stitched suit;
   **no automatic ease is applied**.

| Group | Fields |
|---|---|
| **Kameez / Shirt** | Length, Shoulder (Teera), Chest, Waist, Hip, Daman, Sleeve Length, Sleeve Opening, Armhole, Bicep, Neck Width, Front Neck Depth, Back Neck Depth, Collar Size, Side Slit / Chaak |
| **Shalwar / Trouser** | Length, Waist, Paincha, Aasan, Thigh, Knee, Hip / Seat |
| **Style / Notes** | Style instructions, Fabric, Any other measurement / note |

- **Inches and centimeters**, fitting preference (Regular / Slim / Loose / Custom)
- Custom ease allowance for body measurements
- Measurement notes, multiple profiles per customer
- Save, edit, copy, history and printable measurement slip
- Values are stored exactly as typed — `40`, `40.5` and `39 1/2` all work

### Orders / jobs
- Order types: Shalwar Kameez (2 pc), 3 pc suit, Shirt only, Trouser, Shirt + Trouser,
  Kurta, Waistcoat, Alteration, Other
- Fabric, quantity, pieces, order date, delivery date
- Status pipeline: `Pending → Cutting → Stitching → Ready → Delivered`
- Payment: total, received, automatic balance, payment note
- Attach a measurement profile to an order; the job slip prints with the measurements
- Filters: status, due today, overdue, unpaid, text search
- Printable job card / delivery slip

### Dashboard
- Open orders, overdue, delivery today, ready, customers, monthly orders
- Monthly billed / received / outstanding money
- Latest orders and admin activity log

### Interface
- Light and dark theme with a one-click toggle in the top bar and on the login screen
- Preference is saved in the browser and follows the operating system theme on first visit
- Print pages always stay light for clean paper output

### Administration
- **Users**: admin/staff roles, enable/disable, password change (min 8 characters)
- **Settings**: shop name, tagline, address, phone, currency, order prefix, default ease

---

## Database

MySQL/MariaDB is the default driver. The database, tables and default admin are created
automatically on first run.

### Default local credentials (XAMPP)
- Host: `127.0.0.1`, Port: `3306`, Database: `tailor_db`, User: `root`, Password: *(empty)*

### Environment variables
```bash
TAILOR_DB_HOST=127.0.0.1
TAILOR_DB_PORT=3306
TAILOR_DB_NAME=tailor_db
TAILOR_DB_USER=tailor_user
TAILOR_DB_PASS=strong-password
```

For a single-file fallback install, set `TAILOR_DB_DRIVER=sqlite`.

### Production credentials file (recommended)

Create `data/config.local.php` — this folder is protected and outside `public/`:

```php
<?php
return [
    'driver' => 'mysql',
    'mysql' => [
        'host' => '127.0.0.1',
        'name' => 'tailor_db',
        'user' => 'tailor',
        'pass' => 'your-strong-password',
    ],
];
```

This file overrides environment variables and keeps credentials out of nginx/Apache config.

---

## Security

| Protection | Implementation |
|---|---|
| Password storage | `password_hash()` (bcrypt), rehash on login |
| SQL injection | PDO prepared statements everywhere |
| XSS | all output escaped with `htmlspecialchars()` |
| CSRF | token on every POST form, verified server-side (419 on mismatch) |
| Brute force | login throttled after 5 failed attempts + delay |
| Session | HttpOnly + SameSite cookie, periodic ID regeneration, idle timeout |
| Access control | login required on every page; users/settings admin-only |
| Server hardening | only `public/` is the web root; `src/`, `views/`, `data/` are outside it and denied by `.htaccess` |

> Always deploy over **HTTPS** in production and change the default admin password.

---

## Project structure

```
tailor/
├── public/              web root (document root)
│   ├── index.php        front controller (whitelisted ?page= routing)
│   ├── router.php       PHP built-in server router
│   └── assets/          style.css, app.js, Font Awesome
├── src/
│   ├── bootstrap.php    constants, session, security headers, CSRF
│   ├── config.php       database configuration + data/config.local.php support
│   ├── helpers.php      url(), e(), flash(), money() ...
│   ├── database.php     MySQL/SQLite schema + auto seed
│   ├── fields.php       measurement catalogue, methods, units, fittings
│   ├── repo.php         data access layer (prepared statements)
│   ├── auth.php         login, throttle, session hardening
│   └── pages.php        controllers
├── views/               templates (layout, pages, printable slips)
├── data/                runtime data; tailor.sqlite fallback + config.local.php
├── deploy/              nginx.conf.example
├── START-SERVER.bat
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

---

## Default data

First run creates a `Demo Customer`, a `Demo Measurement` and `ORD-1001` so the interface is
not empty. Delete them when you start real work.

---

## Customising the measurement fields

Edit `src/fields.php` → `measurement_groups()` and add a row:

```php
['my_field', 'My Label', 'Hint text', 'in'],   // 'in' = numeric inch/cm box
['note_field', 'Free text label', 'Hint', 'text'],
```

Fields are stored as JSON, so no migration is needed — old measurements stay intact.

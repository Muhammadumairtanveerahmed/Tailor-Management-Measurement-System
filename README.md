# ✂ TailorPro — PHP-based Tailor Management & Measurement System

Paperless tailor shop software: customer records, a **complete Shalwar Kameez measurement book**,
jobs/orders with delivery dates, payments, and **printable measurement + job slips**.
The entire interface is in professional English.

Built with plain **PHP 8 + SQLite** — no framework, no composer, no MySQL setup required.

---

## 🚀 Quick start (XAMPP — Windows)

1. Copy this whole folder into `C:\xampp\htdocs\` — e.g. `C:\xampp\htdocs\tailor`
2. Start **Apache** from the XAMPP Control Panel.
3. Open: `http://localhost/tailor/public/`
4. Login with the default account:
   - **username:** `admin`
   - **password:** `admin123`
5. ⚠️ Go to **Users → Edit** and change the password immediately.

### Quick start (no XAMPP — built-in PHP server)

Double-click `START-SERVER.bat` and open `http://localhost:8000`

### Quick start (Linux / live server)

Point the virtual host **document root** to the `/public` folder.
`data/` must be writable by the web server (`chmod -R 775 data`).

---

## ✅ Features

### Customers
- Add / search / edit / delete customers (code, phone, address, notes)
- Search by name, phone or code (`/` key focuses search)

### Measurements — the core of the app
Every field a tailor needs, with clear English labels and hints:

| Group | Fields |
|---|---|
| **Body / Common** | Chest, Waist, Hip, Shoulder, Loosing (Ease), Body Weight |
| **Shirt / Kameez** | Shirt Length, Hem Width, Sleeve Length, Armhole Round, Cuff Round, Neck Width, Front Neck Depth, Back Neck Depth, Collar / Band, Side Slit Length |
| **Shalwar / Trouser** | Shalwar Length, Waistband Width, Crotch Depth, Thigh / Leg Width, Bottom Hem Width, Hip |
| **Style / Notes** | Style instructions, Fabric, other notes |

- Values are stored exactly as typed → `40`, `40.5` or `39 1/2` all work
- **Copy** a previous measurement to a new one (one click)
- **Print measurement slip** — clean A4 sheet with customer box, values, notes and signature lines

### Orders / Jobs
- Order types: Shalwar Kameez (2 pc), 3 pc suit, Shirt only, Trouser, Shirt + Trouser, Kurta, Waistcoat, Alteration…
- Fabric, quantity, pieces, order + delivery date, **status pipeline**
  `Pending → Cutting → Stitching → Ready → Delivered` (one-click update)
- Payment: total, received, auto balance, payment note
- Attach a measurement to the order → **job slip prints with the measurements**
- Filters: status, due today, **overdue**, unpaid, text search
- Printable **job card / delivery slip** (customer, dates, payment, measurements, instructions, signatures)

### Dashboard
- Open orders, overdue, delivery today, ready, customers, monthly orders
- Monthly billed / received / outstanding money
- Latest orders + admin activity log (login history, changes)

### Administration
- **Users**: admin / staff roles, enable-disable, password change (min 8 chars)
- **Settings**: shop name, tagline, address, phone, currency, order number prefix

---

## 🔒 Security

| Protection | Implementation |
|---|---|
| Password storage | `password_hash()` (bcrypt), rehash on login |
| SQL injection | PDO prepared statements everywhere |
| XSS | all output escaped with `htmlspecialchars()` |
| CSRF | token on **every** POST form, verified server-side (419 on mismatch) |
| Brute force | login throttled after 5 failed attempts + delay |
| Session | HttpOnly + SameSite cookie, periodic ID regeneration, 8 h idle timeout, login/logout audit log |
| Access control | login required on every page; users/settings admin-only |
| Server hardening | `.htaccess` denies `src/`, `views/`, `data/` — only `public/` is served; security headers (nosniff, frame, referrer) |

> Always deploy over **HTTPS** in production.

---

## 📁 Project structure

```
tailor/
├── public/              ← web root (document root)
│   ├── index.php        ← front controller (whitelisted ?page= routing)
│   ├── router.php       ← PHP built-in server router
│   └── assets/          ← style.css, app.js
├── src/
│   ├── bootstrap.php    ← config, session, security headers, CSRF
│   ├── helpers.php      ← url(), e(), flash(), money() …
│   ├── database.php     ← SQLite schema + auto seed
│   ├── fields.php       ← measurement catalogue (field labels and hints)
│   ├── repo.php         ← data access layer
│   ├── auth.php         ← login, throttle, session hardening
│   └── pages.php        ← controllers
├── views/               ← templates (layout, pages, printable slips)
├── data/                ← tailor.sqlite (created automatically)
├── START-SERVER.bat
└── README.md
```

**Database:** SQLite file at `data/tailor.sqlite`.
It is created & seeded on first run. **Backup = copy that one file.**

---

## 🗄 Backup / restore

- **Backup:** copy `data/tailor.sqlite` (keep it outside the web root)
- **Restore:** put the file back → everything (customers, measurements, orders) returns
- **Migrate to a new server:** copy the whole project + the sqlite file

---

## 🧪 Default data

First run creates a `Demo Customer` + `Demo Measurement` + `ORD-1001` so the
interface is not empty — delete them when you start real work.

---

## 🧩 Customising the measurement fields

Edit `src/fields.php` → `measurement_groups()` and add a row:

```php
['my_field', 'My Label', 'Hint text', 'in'],   // 'in' = inch box
['note_field', 'Free text label', 'Hint', 'text'],
```

Fields are stored as JSON, so **no migration is needed** — old measurements stay intact.

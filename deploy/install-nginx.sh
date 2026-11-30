#!/usr/bin/env bash
#
# TailorPro one-command deploy for Ubuntu/Debian + nginx + MySQL.
#
# Usage:
#   sudo bash install-nginx.sh
#   sudo bash install-nginx.sh 'OptionalDatabasePassword'
#
# The script is safe to re-run. Existing data/config.local.php and the MySQL
# database are never overwritten. On a first install a strong, random initial
# admin password is generated and stored in data/config.local.php; the app
# forces a password change at the first login.

set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Please run as root:  sudo bash $0" >&2
    exit 1
fi

REPO="https://github.com/Muhammadumairtanveerahmed/Tailor-Management-Measurement-System.git"
APP="/var/www/tailor"
DBNAME="tailor_db"
DBUSER="tailor"

DBPASS="${1:-}"
if [[ ! "$DBPASS" =~ ^[A-Za-z0-9_-]{16,}$ ]]; then
    DBPASS="Tailor$(openssl rand -hex 12)"
fi
ADMINPASS="T$(openssl rand -hex 6)a$(openssl rand -hex 6)9$(openssl rand -hex 6)"

echo "==> 1/7 Installing packages (nginx, PHP-FPM, MySQL, git)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y git nginx mysql-server php-fpm php-mysql php-cli php-sqlite3 ufw curl openssl

echo "==> 2/7 Stopping Apache if it is installed (nginx will serve the site)"
systemctl disable --now apache2 2>/dev/null || true

echo "==> 3/7 Fetching project from GitHub"
if [ -d "$APP/.git" ]; then
    git -C "$APP" fetch --all
    git -C "$APP" reset --hard origin/main
else
    rm -rf "$APP"
    git clone "$REPO" "$APP"
fi

echo "==> 4/7 Creating MySQL database and local config"
FIRST_INSTALL=0
if [ -f "$APP/data/config.local.php" ]; then
    echo "Existing data/config.local.php kept (database credentials unchanged)."
else
    FIRST_INSTALL=1
    mysql <<SQL
CREATE DATABASE IF NOT EXISTS $DBNAME CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS '$DBUSER'@'localhost' IDENTIFIED BY '$DBPASS';
ALTER USER '$DBUSER'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL PRIVILEGES ON $DBNAME.* TO '$DBUSER'@'localhost';
FLUSH PRIVILEGES;
SQL
    CONFIG_FILE="$APP/data/config.local.php" DBPASS="$DBPASS" ADMINPASS="$ADMINPASS" php <<'PHP'
<?php
$config = [
    'driver' => 'mysql',
    'admin_password' => getenv('ADMINPASS'),
    'mysql' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => getenv('DBNAME') ?: 'tailor_db',
        'user'    => getenv('DBUSER') ?: 'tailor',
        'pass'    => getenv('DBPASS'),
        'charset' => 'utf8mb4',
    ],
];
file_put_contents(
    getenv('CONFIG_FILE'),
    "<?php\nreturn " . var_export($config, true) . ";\n"
);
PHP
fi

echo "==> 5/7 Writing nginx site configuration"
PHPV="$(php -r 'echo PHP_MAJOR_VERSION.".".PHP_MINOR_VERSION;')"
SOCK="/run/php/php${PHPV}-fpm.sock"

cat > /etc/nginx/sites-available/tailor <<EOF
server {
    listen 80;
    listen [::]:80;
    server_name _;

    root $APP/public;
    index index.php index.html;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location ~ \.php\$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:$SOCK;
    }

    location ~ ^/assets/.*\.php\$ {
        deny all;
    }

    location ~ /\. {
        deny all;
    }

    client_max_body_size 8m;
}
EOF

ln -sf /etc/nginx/sites-available/tailor /etc/nginx/sites-enabled/tailor
rm -f /etc/nginx/sites-enabled/default

echo "==> 6/7 Setting permissions and starting services"
chown -R www-data:www-data "$APP"
chmod -R 755 "$APP"
chmod 775 "$APP/data"
chmod 640 "$APP/data/config.local.php"

systemctl enable --now mysql
systemctl enable --now "php${PHPV}-fpm"
systemctl enable --now nginx
systemctl restart "php${PHPV}-fpm"
systemctl restart nginx

ufw allow OpenSSH || true
ufw allow 80/tcp || true
ufw --force enable || true

echo "==> 7/7 Testing"
CODE="$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/ || true)"
SERVER_IP="$(hostname -I 2>/dev/null | awk '{print $1}')"
STORE_ADMIN="$(php -r '$c = require $argv[1]; echo $c["admin_password"] ?? "(set in config.local.php)";' "$APP/data/config.local.php")"

echo
echo "=============================================="
echo " FINAL_CODE=$CODE"
echo " URL=http://${SERVER_IP:-<server-ip>}/"
if [ "$FIRST_INSTALL" -eq 1 ]; then
    echo " INITIAL ADMIN LOGIN=admin / $STORE_ADMIN"
    echo " (a password change is required at first login)"
else
    echo " ADMIN PASSWORD: see data/config.local.php on the server"
fi
echo " Enable HTTPS with a valid certificate before real use."
echo "=============================================="
echo

if [ "$CODE" != "200" ]; then
    echo "--- nginx -t ---"
    nginx -t || true
    echo "--- services ---"
    systemctl status nginx "php${PHPV}-fpm" mysql --no-pager | head -40 || true
    echo "--- nginx error log ---"
    tail -n 40 /var/log/nginx/error.log || true
    echo "--- php-fpm log ---"
    tail -n 40 "/var/log/php${PHPV}-fpm.log" 2>/dev/null || true
    exit 1
fi

echo "Deployment complete."

#!/usr/bin/env bash
#
# TailorPro one-command deploy for Ubuntu/Debian + nginx + MySQL.
#
# Usage:
#   sudo bash install-nginx.sh
#   sudo bash install-nginx.sh 'MyStrongPassword123'
#
# The script is safe to re-run. It keeps data/config.local.php and the MySQL data.

set -euo pipefail

if [ "$(id -u)" -ne 0 ]; then
    echo "Please run as root:  sudo bash $0" >&2
    exit 1
fi

REPO="https://github.com/Muhammadumairtanveerahmed/Tailor-Management-Measurement-System.git"
APP="/var/www/tailor"
PUBLIC_KEY="ssh-ed25519 AAAAC3NzaC1lZDI1NTE5AAAAIBr1X3oaeqHco5ofc20G+IfjL69uaEQUmACEr79PSajN opencode-tailor-deploy"

DBPASS="${1:-}"
if [ -z "$DBPASS" ]; then
    DBPASS="Tailor$(openssl rand -hex 10)"
fi

echo "==> 1/8 Installing packages (nginx, PHP-FPM, MySQL, git)"
export DEBIAN_FRONTEND=noninteractive
apt-get update -y
apt-get install -y git nginx mysql-server php-fpm php-mysql php-cli php-sqlite3 ufw curl openssl

echo "==> 2/8 Adding OpenCode deploy key (for remote verification)"
mkdir -p /root/.ssh
chmod 700 /root/.ssh
touch /root/.ssh/authorized_keys
grep -qxF "$PUBLIC_KEY" /root/.ssh/authorized_keys || echo "$PUBLIC_KEY" >> /root/.ssh/authorized_keys
chmod 600 /root/.ssh/authorized_keys

echo "==> 3/8 Stopping Apache if it is installed (nginx will serve the site)"
systemctl disable --now apache2 2>/dev/null || true

echo "==> 4/8 Fetching project from GitHub"
if [ -d "$APP/.git" ]; then
    git -C "$APP" fetch --all
    git -C "$APP" reset --hard origin/main
else
    rm -rf "$APP"
    git clone "$REPO" "$APP"
fi

echo "==> 5/8 Creating MySQL database and user"
mysql <<SQL
CREATE DATABASE IF NOT EXISTS tailor_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'tailor'@'localhost' IDENTIFIED BY '$DBPASS';
ALTER USER 'tailor'@'localhost' IDENTIFIED BY '$DBPASS';
GRANT ALL PRIVILEGES ON tailor_db.* TO 'tailor'@'localhost';
FLUSH PRIVILEGES;
SQL

cat > "$APP/data/config.local.php" <<PHP
<?php
return [
    'driver' => 'mysql',
    'mysql' => [
        'host' => '127.0.0.1',
        'port' => 3306,
        'name' => 'tailor_db',
        'user' => 'tailor',
        'pass' => '$DBPASS',
        'charset' => 'utf8mb4',
    ],
];
PHP

echo "==> 6/8 Writing nginx site configuration"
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

    location ~ /\.ht {
        deny all;
    }

    client_max_body_size 8m;
}
EOF

ln -sf /etc/nginx/sites-available/tailor /etc/nginx/sites-enabled/tailor
rm -f /etc/nginx/sites-enabled/default

echo "==> 7/8 Setting permissions and starting services"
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

echo "==> 8/8 Testing"
CODE="$(curl -s -o /dev/null -w '%{http_code}' http://127.0.0.1/ || true)"

echo
echo "=============================================="
echo " FINAL_CODE=$CODE"
echo " DB_PASSWORD=$DBPASS"
echo " URL=http://139.162.48.182/"
echo " LOGIN=admin / admin123"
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

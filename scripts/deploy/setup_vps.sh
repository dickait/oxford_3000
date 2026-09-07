#!/bin/bash

# ==============================================================================
#  VOCAB Platform — Master Automation Script (Staging & Production)
#  Menyiapkan database, .env, migration, build Vite, Nginx, dan permissions
# ==============================================================================

export COMPOSER_ALLOW_SUPERUSER=1

GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}  🚀 VOCAB Platform — Inisialisasi Staging & Production          ${NC}"
echo -e "${BLUE}================================================================${NC}"

# ── 1. Input Parameter Database ────────────────────────────────
echo -e "\n${CYAN}Silakan masukkan informasi database PostgreSQL:${NC}"
read -p "Username PostgreSQL (default: postgres): " DB_USER
DB_USER="${DB_USER:-postgres}"

read -s -p "Password User PostgreSQL ($DB_USER): " DB_PASS
echo ""

# ── 2. Buat Database PostgreSQL ───────────────────────────────
echo -e "\n${YELLOW}📦 [1/6] Menyiapkan Database PostgreSQL...${NC}"
sudo -u postgres psql <<EOF || true
SELECT 'CREATE DATABASE vocab_production'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_production')\gexec

SELECT 'CREATE DATABASE vocab_staging'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_staging')\gexec
EOF

# ── 3. Buat File .env Masing-Masing ────────────────────────────
echo -e "\n${YELLOW}📦 [2/6] Menyiapkan File .env...${NC}"

# Production .env
if [ ! -f "/var/www/vocab/.env" ]; then
    echo "Membuat /var/www/vocab/.env..."
cat <<EOF > /var/www/vocab/.env
APP_NAME=VOCAB
APP_ENV=production
APP_DEBUG=false
APP_URL=https://vocab.my.id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vocab_production
DB_USERNAME=$DB_USER
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
EOF
fi

# Staging .env
if [ ! -f "/var/www/vocab-staging/.env" ]; then
    echo "Membuat /var/www/vocab-staging/.env..."
cat <<EOF > /var/www/vocab-staging/.env
APP_NAME="VOCAB (Staging)"
APP_ENV=staging
APP_DEBUG=true
APP_URL=https://staging.vocab.my.id

DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=vocab_staging
DB_USERNAME=$DB_USER
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
EOF
fi

# ── 4. Jalankan Composer, Key Generate & Migration ─────────────
echo -e "\n${YELLOW}📦 [3/6] Menjalankan Composer & Database Migration...${NC}"

# Production
if [ -d "/var/www/vocab" ]; then
    echo -e "\n${CYAN}👉 Inisialisasi Production (/var/www/vocab)...${NC}"
    cd /var/www/vocab
    composer install --no-interaction --prefer-dist --optimize-autoloader || true
    php artisan key:generate --force || true
    php artisan migrate --force || true
fi

# Staging
if [ -d "/var/www/vocab-staging" ]; then
    echo -e "\n${CYAN}👉 Inisialisasi Staging (/var/www/vocab-staging)...${NC}"
    cd /var/www/vocab-staging
    composer install --no-interaction --prefer-dist --optimize-autoloader || true
    php artisan key:generate --force || true
    php artisan migrate --force || true
fi

# ── 5. Build Aset Frontend (Vite) & Storage Link ───────────────
echo -e "\n${YELLOW}📦 [4/6] Mengompilasi Aset Frontend (NPM / Vite)...${NC}"

# Production
if [ -d "/var/www/vocab" ]; then
    echo -e "\n${CYAN}👉 Build Frontend Production...${NC}"
    cd /var/www/vocab
    npm install --no-audit --prefer-offline || npm install || true
    npm run build || true
    php artisan storage:link || true
    php artisan optimize:clear || true
    php artisan optimize || true
fi

# Staging
if [ -d "/var/www/vocab-staging" ]; then
    echo -e "\n${CYAN}👉 Build Frontend Staging...${NC}"
    cd /var/www/vocab-staging
    npm install --no-audit --prefer-offline || npm install || true
    npm run build || true
    php artisan storage:link || true
    php artisan optimize:clear || true
    php artisan optimize || true
fi

# ── 6. Konfigurasi Nginx Server Blocks ─────────────────────────
echo -e "\n${YELLOW}📦 [5/6] Mengonfigurasi Virtual Host Nginx...${NC}"

# Deteksi socket PHP-FPM aktif
PHP_SOCK=$(find /var/run/php/ -name "php*-fpm.sock" 2>/dev/null | head -n 1)
if [ -z "$PHP_SOCK" ]; then
    PHP_SOCK="unix:/var/run/php/php8.3-fpm.sock"
else
    PHP_SOCK="unix:$PHP_SOCK"
fi
echo "Socket PHP-FPM: $PHP_SOCK"

# Virtualhost Production
cat <<EOF > /etc/nginx/sites-available/vocab.my.id
server {
    listen 80;
    server_name vocab.my.id www.vocab.my.id;
    root /var/www/vocab/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass $PHP_SOCK;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

# Virtualhost Staging
cat <<EOF > /etc/nginx/sites-available/staging.vocab.my.id
server {
    listen 80;
    server_name staging.vocab.my.id;
    root /var/www/vocab-staging/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files \$uri \$uri/ /index.php?\$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass $PHP_SOCK;
        fastcgi_param SCRIPT_FILENAME \$realpath_root\$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

ln -sf /etc/nginx/sites-available/vocab.my.id /etc/nginx/sites-enabled/
ln -sf /etc/nginx/sites-available/staging.vocab.my.id /etc/nginx/sites-enabled/

nginx -t || true
systemctl reload nginx || true

# ── 7. Hak Akses & Permission Folder ──────────────────────────
echo -e "\n${YELLOW}📦 [6/6] Mengatur Permission Folder Storage & Cache...${NC}"
chown -R www-data:www-data /var/www/vocab /var/www/vocab-staging 2>/dev/null || true
chmod -R 775 /var/www/vocab/storage /var/www/vocab/bootstrap/cache 2>/dev/null || true
chmod -R 775 /var/www/vocab-staging/storage /var/www/vocab-staging/bootstrap/cache 2>/dev/null || true

echo -e "\n${GREEN}================================================================${NC}"
echo -e "${GREEN}  🎉 Setup Berhasil! Staging & Production Siap Digunakan        ${NC}"
echo -e "${GREEN}================================================================${NC}"
echo -e "Untuk mengaktifkan HTTPS SSL (Certbot), jalankan:"
echo -e "   ${YELLOW}sudo certbot --nginx -d vocab.my.id -d www.vocab.my.id -d staging.vocab.my.id${NC}\n"

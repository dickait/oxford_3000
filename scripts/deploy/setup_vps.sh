#!/bin/bash

# ==============================================================================
#  VOCAB Platform — Setup Sites on Existing VPS
#  Menyiapkan folder, database, .env, Nginx, dan deploy awal untuk
#  Production (vocab.my.id) dan Staging (staging.vocab.my.id)
#  (Tanpa install ulang OS / PHP / Nginx / Node / PostgreSQL)
# ==============================================================================

set -e

GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m'

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}  🚀 VOCAB Platform — Inisialisasi Staging & Production          ${NC}"
echo -e "${BLUE}================================================================${NC}"

# Cek apakah dijalankan sebagai root / sudo
if [ "$EUID" -ne 0 ]; then
    echo -e "${RED}❌ Harap jalankan skrip ini dengan sudo:${NC}"
    echo "   sudo bash setup_vps.sh"
    exit 1
fi

# ── 1. Cek / Setup SSH Deploy Key jika Repo Private ────────────
SSH_KEY_PATH="/root/.ssh/id_ed25519"
if [ ! -f "$SSH_KEY_PATH" ] && [ ! -f "/root/.ssh/id_rsa" ]; then
    echo -e "\n${CYAN}🔑 Membuat SSH Key untuk akses private repo...${NC}"
    mkdir -p /root/.ssh
    ssh-keygen -t ed25519 -C "vps-deploy-key@vocab" -f "$SSH_KEY_PATH" -N ""
    ssh-keyscan github.com >> /root/.ssh/known_hosts 2>/dev/null || true
fi

# Cari public key yang ada
PUB_KEY=""
if [ -f "$SSH_KEY_PATH.pub" ]; then
    PUB_KEY=$(cat "$SSH_KEY_PATH.pub")
elif [ -f "/root/.ssh/id_rsa.pub" ]; then
    PUB_KEY=$(cat "/root/.ssh/id_rsa.pub")
fi

if [ -n "$PUB_KEY" ]; then
    echo -e "\n${GREEN}SSH Public Key Server VPS Anda:${NC}"
    echo -e "${YELLOW}----------------------------------------------------------------${NC}"
    echo "$PUB_KEY"
    echo -e "${YELLOW}----------------------------------------------------------------${NC}"
    echo -e "Pastikan key di atas sudah dimasukkan ke: ${CYAN}GitHub Repo -> Settings -> Deploy keys${NC}"
fi

# ── 2. Input Parameter Konfigurasi ─────────────────────────────
echo -e "\n${CYAN}Silakan masukkan informasi konfigurasi:${NC}"
read -p "1. URL Git Repository (contoh: git@github.com:dickait/oxford_3000.git): " REPO_URL
read -p "2. Username PostgreSQL (default: postgres): " DB_USER
DB_USER="${DB_USER:-postgres}"

read -s -p "3. Password User PostgreSQL ($DB_USER): " DB_PASS
echo ""

read -p "4. Branch untuk Staging (default: feat/ui-dashboard-and-pokedex): " STAGING_BRANCH
STAGING_BRANCH="${STAGING_BRANCH:-feat/ui-dashboard-and-pokedex}"

read -p "5. Branch untuk Production (default: main): " PROD_BRANCH
PROD_BRANCH="${PROD_BRANCH:-main}"

# ── 3. Setup Database PostgreSQL ──────────────────────────────
echo -e "\n${YELLOW}📦 [1/6] Menyiapkan Database (vocab_production & vocab_staging)...${NC}"
sudo -u postgres psql <<EOF || true
SELECT 'CREATE DATABASE vocab_production'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_production')\gexec

SELECT 'CREATE DATABASE vocab_staging'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_staging')\gexec
EOF

# ── 4. Clone Repositori ke 2 Folder ───────────────────────────
echo -e "\n${YELLOW}📦 [2/6] Menyiapkan Direktori Aplikasi di /var/www/...${NC}"
mkdir -p /var/www

# Production
if [ ! -d "/var/www/vocab" ]; then
    echo "Cloning Production ke /var/www/vocab (branch: $PROD_BRANCH)..."
    git clone -b "$PROD_BRANCH" "$REPO_URL" /var/www/vocab
else
    echo "Direktori /var/www/vocab sudah ada, mengambil commit terbaru..."
    cd /var/www/vocab && git fetch && git checkout "$PROD_BRANCH" && git pull origin "$PROD_BRANCH"
fi

# Staging
if [ ! -d "/var/www/vocab-staging" ]; then
    echo "Cloning Staging ke /var/www/vocab-staging (branch: $STAGING_BRANCH)..."
    git clone -b "$STAGING_BRANCH" "$REPO_URL" /var/www/vocab-staging
else
    echo "Direktori /var/www/vocab-staging sudah ada, mengambil commit terbaru..."
    cd /var/www/vocab-staging && git fetch && git checkout "$STAGING_BRANCH" && git pull origin "$STAGING_BRANCH"
fi

# ── 5. Generate File .env ──────────────────────────────────────
echo -e "\n${YELLOW}📦 [3/6] Mengonfigurasi File .env...${NC}"

# Production .env
if [ ! -f "/var/www/vocab/.env" ]; then
cat <<EOF > /var/www/vocab/.env
APP_NAME=VOCAB
APP_ENV=production
APP_KEY=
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
cat <<EOF > /var/www/vocab-staging/.env
APP_NAME="VOCAB (Staging)"
APP_ENV=staging
APP_KEY=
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

# ── 6. Konfigurasi Nginx Server Blocks ─────────────────────────
echo -e "\n${YELLOW}📦 [4/6] Mengonfigurasi Virtual Host Nginx...${NC}"

# Cari socket PHP-FPM yang aktif di server
PHP_SOCK=$(find /var/run/php/ -name "php*-fpm.sock" 2>/dev/null | head -n 1)
if [ -z "$PHP_SOCK" ]; then
    PHP_SOCK="unix:/var/run/php/php8.3-fpm.sock"
else
    PHP_SOCK="unix:$PHP_SOCK"
fi
echo "Menggunakan PHP Socket: $PHP_SOCK"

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

nginx -t
systemctl reload nginx

# ── 7. Build, Migrate & Optimasi Kedua Aplikasi ───────────────
echo -e "\n${YELLOW}📦 [5/6] Inisialisasi Build & Database Migration...${NC}"

# Build Production
echo -e "\n${BLUE}👉 Menyiapkan Production (/var/www/vocab)...${NC}"
cd /var/www/vocab
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
npm install --no-audit --prefer-offline
npm run build
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

# Build Staging
echo -e "\n${BLUE}👉 Menyiapkan Staging (/var/www/vocab-staging)...${NC}"
cd /var/www/vocab-staging
composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
npm install --no-audit --prefer-offline
npm run build
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize

# ── 8. Hak Akses & Permission Folder ──────────────────────────
echo -e "\n${YELLOW}📦 [6/6] Mengatur Permission Folder Storage & Cache...${NC}"
chown -R www-data:www-data /var/www/vocab /var/www/vocab-staging
chmod -R 775 /var/www/vocab/storage /var/www/vocab/bootstrap/cache
chmod -R 775 /var/www/vocab-staging/storage /var/www/vocab-staging/bootstrap/cache

echo -e "\n${GREEN}================================================================${NC}"
echo -e "${GREEN}  🎉 Setup Berhasil! Staging & Production Siap Digunakan        ${NC}"
echo -e "${GREEN}================================================================${NC}"
echo -e "Untuk mengaktifkan HTTPS SSL (Certbot), jalankan:"
echo -e "   ${YELLOW}sudo certbot --nginx -d vocab.my.id -d www.vocab.my.id -d staging.vocab.my.id${NC}\n"

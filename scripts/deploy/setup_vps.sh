#!/bin/bash

# ==============================================================================
#  VOCAB Platform — Master VPS Automated Setup Script
#  Menyiapkan server VPS Ubuntu/Debian untuk Staging & Production sekaligus.
#
#  Mendukung Private Repository via SSH Deploy Key / Token HTTPS.
# ==============================================================================

set -e

# Warna Output Terminal
GREEN='\033[0;32m'
BLUE='\033[0;34m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

echo -e "${BLUE}================================================================${NC}"
echo -e "${BLUE}  🚀 VOCAB Platform — Master VPS Automated Setup                ${NC}"
echo -e "${BLUE}================================================================${NC}"

# Cek apakah dijalankan sebagai root / sudo
if [ "$EUID" -ne 0 ]; then
    echo -e "${RED}❌ Harap jalankan skrip ini sebagai root atau dengan sudo:${NC}"
    echo "   sudo bash setup_vps.sh"
    exit 1
fi

# ── 0. Bantuan Akses Private Repository (SSH Deploy Key) ───────
echo -e "\n${CYAN}🔑 [0/8] Pengaturan Akses Private Repository...${NC}"

SSH_KEY_PATH="/root/.ssh/id_ed25519"
if [ ! -f "$SSH_KEY_PATH" ]; then
    echo "Membuat SSH Key baru untuk VPS..."
    mkdir -p /root/.ssh
    ssh-keygen -t ed25519 -C "vps-deploy-key@vocab" -f "$SSH_KEY_PATH" -N ""
    ssh-keyscan github.com >> /root/.ssh/known_hosts 2>/dev/null || true
fi

echo -e "\n${GREEN}Salin SSH Public Key berikut dan pasang di GitHub:${NC}"
echo -e "${YELLOW}----------------------------------------------------------------${NC}"
cat "${SSH_KEY_PATH}.pub"
echo -e "${YELLOW}----------------------------------------------------------------${NC}"
echo -e "Langkah memasang di GitHub:"
echo -e "1. Buka Repository GitHub Anda"
echo -e "2. Masuk ke ${CYAN}Settings${NC} -> ${CYAN}Deploy keys${NC} -> ${CYAN}Add deploy key${NC}"
echo -e "3. Beri judul (contoh: ${CYAN}VPS Vocab Server${NC}) dan Paste key di atas"
echo -e "4. Klik ${CYAN}Add key${NC}\n"

read -p "Tekan [ENTER] jika sudah memasang Deploy Key di GitHub..."

REPO_URL="${1:-}"
DB_PASS="${2:-}"

# Input Interaktif jika argumen tidak diberikan
if [ -z "$REPO_URL" ]; then
    echo -e "\n${CYAN}Gunakan format SSH URL jika menggunakan Deploy Key:${NC} git@github.com:username/repo.git"
    read -p "Masukkan URL Git Repository: " REPO_URL
fi

if [ -z "$DB_PASS" ]; then
    read -s -p "Tentukan Password Database PostgreSQL baru: " DB_PASS
    echo ""
fi

# ── 1. Update OS & Paket Dasar ────────────────────────────────
echo -e "\n${YELLOW}📦 [1/8] Update OS & Install Paket Dasar (Nginx, Git, Unzip)...${NC}"
apt update && apt upgrade -y
apt install -y software-properties-common curl git unzip ufw certbot python3-certbot-nginx

# ── 2. Install PHP 8.3 & Ekstensi ─────────────────────────────
echo -e "\n${YELLOW}📦 [2/8] Install PHP 8.3 & Ekstensi Lengkap...${NC}"
add-apt-repository -y ppa:ondrej/php
apt update
apt install -y php8.3-fpm php8.3-cli php8.3-pgsql php8.3-gd php8.3-mbstring \
php8.3-xml php8.3-curl php8.3-zip php8.3-intl php8.3-bcmath

# ── 3. Install Composer & Node.js 20 LTS ───────────────────────
echo -e "\n${YELLOW}📦 [3/8] Install Composer & Node.js 20 LTS...${NC}"
if ! command -v composer &> /dev/null; then
    curl -sS https://getcomposer.org/installer | php
    mv composer.phar /usr/local/bin/composer
fi

if ! command -v node &> /dev/null; then
    curl -fsSL https://deb.nodesource.com/setup_20.x | bash -
    apt install -y nodejs
fi

# ── 4. Install & Konfigurasi PostgreSQL ────────────────────────
echo -e "\n${YELLOW}📦 [4/8] Setup Database PostgreSQL (Production & Staging)...${NC}"
apt install -y postgresql postgresql-contrib

sudo -u postgres psql <<EOF
DO \$\$
BEGIN
    IF NOT EXISTS (SELECT FROM pg_catalog.pg_roles WHERE rolname = 'vocab_user') THEN
        CREATE ROLE vocab_user WITH LOGIN PASSWORD '$DB_PASS';
    ELSE
        ALTER ROLE vocab_user WITH PASSWORD '$DB_PASS';
    END IF;
END
\$\$;

SELECT 'CREATE DATABASE vocab_production OWNER vocab_user'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_production')\gexec

SELECT 'CREATE DATABASE vocab_staging OWNER vocab_user'
WHERE NOT EXISTS (SELECT FROM pg_database WHERE datname = 'vocab_staging')\gexec
EOF

# ── 5. Setup Folder Project & Clone Repo ──────────────────────
echo -e "\n${YELLOW}📦 [5/8] Clone Repositori ke Production & Staging...${NC}"
mkdir -p /var/www

# Production (/var/www/vocab)
if [ ! -d "/var/www/vocab" ]; then
    echo "Cloning ke /var/www/vocab (Production)..."
    git clone "$REPO_URL" /var/www/vocab
fi

# Staging (/var/www/vocab-staging)
if [ ! -d "/var/www/vocab-staging" ]; then
    echo "Cloning ke /var/www/vocab-staging (Staging)..."
    git clone "$REPO_URL" /var/www/vocab-staging
fi

# ── 6. Konfigurasi .env Masing-Masing ──────────────────────────
echo -e "\n${YELLOW}📦 [6/8] Menyiapkan File .env...${NC}"

# Production .env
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
DB_USERNAME=vocab_user
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
EOF

# Staging .env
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
DB_USERNAME=vocab_user
DB_PASSWORD=$DB_PASS

SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=sync
EOF

# ── 7. Konfigurasi Nginx Server Blocks ─────────────────────────
echo -e "\n${YELLOW}📦 [7/8] Membuat Konfigurasi Virtualhost Nginx...${NC}"

# Virtualhost Production
cat <<'EOF' > /etc/nginx/sites-available/vocab.my.id
server {
    listen 80;
    server_name vocab.my.id www.vocab.my.id;
    root /var/www/vocab/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

# Virtualhost Staging
cat <<'EOF' > /etc/nginx/sites-available/staging.vocab.my.id
server {
    listen 80;
    server_name staging.vocab.my.id;
    root /var/www/vocab-staging/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;
    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.3-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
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
rm -f /etc/nginx/sites-enabled/default

nginx -t
systemctl restart nginx

# ── 8. Initial Deploy & Permission Setup ───────────────────────
echo -e "\n${YELLOW}📦 [8/8] Inisialisasi Aplikasi (Composer, Migrate, Vite Build)...${NC}"

# Setup Production
echo -e "\n${BLUE}👉 Menyiapkan Production (/var/www/vocab)...${NC}"
cd /var/www/vocab
git checkout main || true
composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
npm install --no-audit --prefer-offline
npm run build
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize
php artisan view:cache
php artisan event:cache

# Setup Staging
echo -e "\n${BLUE}👉 Menyiapkan Staging (/var/www/vocab-staging)...${NC}"
cd /var/www/vocab-staging
git checkout feat/ui-dashboard-and-pokedex 2>/dev/null || git checkout -b staging 2>/dev/null || true
composer install --no-interaction --prefer-dist --optimize-autoloader
php artisan key:generate --force
php artisan migrate --force
npm install --no-audit --prefer-offline
npm run build
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize
php artisan view:cache
php artisan event:cache

# Set Permissions
chown -R www-data:www-data /var/www/vocab /var/www/vocab-staging
chmod -R 775 /var/www/vocab/storage /var/www/vocab/bootstrap/cache
chmod -R 775 /var/www/vocab-staging/storage /var/www/vocab-staging/bootstrap/cache

echo -e "\n${GREEN}================================================================${NC}"
echo -e "${GREEN}  🎉 Server VPS & Aplikasi Berhasil Dikonfigurasi!              ${NC}"
echo -e "${GREEN}================================================================${NC}"
echo -e "Langkah Terakhir (Pasang SSL HTTPS):"
echo -e "Pastikan DNS 'vocab.my.id' dan 'staging.vocab.my.id' sudah mengarah ke IP VPS ini."
echo -e "Lalu jalankan:"
echo -e "   ${YELLOW}sudo certbot --nginx -d vocab.my.id -d www.vocab.my.id -d staging.vocab.my.id${NC}\n"

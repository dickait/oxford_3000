#!/bin/bash

# ============================================================
#  VOCAB Gamified Learning Platform — Deployment Script
#  Gunakan: bash scripts/deploy/deploy.sh [branch] [environment]
#  Contoh:
#    bash scripts/deploy/deploy.sh main production
#    bash scripts/deploy/deploy.sh feat/ui-dashboard-and-pokedex staging
#    bash scripts/deploy/deploy.sh (otomatis deteksi dari folder / .env)
# ============================================================

set -e

# ── 1. Deteksi Parameter & Environment ──
BRANCH="${1:-}"
ENVIRONMENT="${2:-}"

# Jika branch tidak diberikan, baca branch aktif saat ini atau default
if [ -z "$BRANCH" ]; then
    BRANCH=$(git rev-parse --abbrev-ref HEAD 2>/dev/null || echo "main")
fi

# Jika environment tidak diberikan, deteksi dari APP_ENV di file .env atau nama direktori
if [ -z "$ENVIRONMENT" ]; then
    if [ -f .env ]; then
        DETECTED_ENV=$(grep -E "^APP_ENV=" .env | cut -d '=' -f2 | tr -d ' "')
        ENVIRONMENT="${DETECTED_ENV:-production}"
    else
        PWD_DIR=$(basename "$PWD")
        if [[ "$PWD_DIR" == *"staging"* ]]; then
            ENVIRONMENT="staging"
        else
            ENVIRONMENT="production"
        fi
    fi
fi

echo "=================================================="
echo "  🚀 VOCAB Platform Deployment"
echo "  Target Environment : $ENVIRONMENT"
echo "  Target Branch      : $BRANCH"
echo "  Directory          : $PWD"
echo "=================================================="

# ── 2. Maintenance Mode ON ──
echo ""
echo "📦 [1/8] Mengaktifkan Maintenance Mode..."
php artisan down --retry=60 || true

# ── 3. Ambil Kode Terbaru ──
echo ""
echo "📦 [2/8] Mengambil kode dari origin/$BRANCH..."
git fetch origin "$BRANCH"
git checkout "$BRANCH"
git pull origin "$BRANCH"

# ── 4. Update PHP Dependencies ──
echo ""
echo "📦 [3/8] Menginstal Dependensi Composer..."
if [ "$ENVIRONMENT" = "production" ]; then
    composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader
else
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

# ── 5. Database Migration ──
echo ""
echo "📦 [4/8] Menjalankan Database Migration..."
php artisan migrate --force

# ── 6. Build Frontend Assets ──
echo ""
echo "📦 [5/8] Mengompilasi Aset Frontend (Vite)..."
npm install --no-audit --prefer-offline
npm run build

# ── 7. Optimasi Cache & Link Storage ──
echo ""
echo "📦 [6/8] Optimasi Cache Framework..."
php artisan storage:link || true
php artisan optimize:clear
php artisan optimize
php artisan view:cache
php artisan event:cache

# ── 8. Restart Queue Worker ──
echo ""
echo "📦 [7/8] Merestart Queue Worker..."
php artisan queue:restart || true

# Reload PHP-FPM OPcache jika service tersedia
if command -v systemctl &> /dev/null; then
    if systemctl is-active --quiet php8.3-fpm; then
        echo "     (Reloading PHP 8.3 FPM OPcache...)"
        sudo systemctl reload php8.3-fpm || true
    elif systemctl is-active --quiet php-fpm; then
        echo "     (Reloading PHP-FPM OPcache...)"
        sudo systemctl reload php-fpm || true
    fi
fi

# ── 9. Maintenance Mode OFF ──
echo ""
echo "📦 [8/8] Menonaktifkan Maintenance Mode (Live)..."
php artisan up

echo ""
echo "=================================================="
echo "  ✅ Deployment '$BRANCH' ke '$ENVIRONMENT' Berhasil!"
echo "=================================================="
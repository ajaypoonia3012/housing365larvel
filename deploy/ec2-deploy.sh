#!/usr/bin/env bash
set -euo pipefail

# Housing365 AWS EC2 Deploy Script (Ubuntu 26.04.1 LTS / PHP 8.5.4 / Nginx + php8.5-fpm)
# Usage: bash deploy/ec2-deploy.sh

APP_DIR="${APP_DIR:-/var/www/html}"
if [ ! -f "$APP_DIR/artisan" ]; then
    APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)"
fi

BRANCH="${BRANCH:-main}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
APP_USER="${APP_USER:-ubuntu}"
WEB_GROUP="${WEB_GROUP:-www-data}"
PHP_FPM_SERVICE="${PHP_FPM_SERVICE:-php8.5-fpm}"

cd "$APP_DIR"

run_priv() {
    if [ "$(id -u)" -eq 0 ]; then
        "$@"
    elif command -v sudo >/dev/null 2>&1; then
        sudo "$@"
    else
        return 1
    fi
}

fix_permissions() {
    mkdir -p \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache

    if [ "$(id -u)" -eq 0 ] || command -v sudo >/dev/null 2>&1; then
        run_priv chown -R "${APP_USER}:${WEB_GROUP}" storage bootstrap/cache || true
        run_priv find storage bootstrap/cache -type d -exec chmod 2775 {} + || true
        run_priv find storage bootstrap/cache -type f -exec chmod 664 {} + || true
    else
        chmod -R ug+rwX storage bootstrap/cache || true
    fi
}

clear_bootstrap_php_caches() {
    find bootstrap/cache -maxdepth 1 -type f -name '*.php' -delete 2>/dev/null || \
        run_priv find bootstrap/cache -maxdepth 1 -type f -name '*.php' -delete || true
}

bring_up_on_exit() {
    $PHP_BIN artisan up >/dev/null 2>&1 || true
}
trap bring_up_on_exit EXIT

echo "==> Putting app into maintenance mode (if bootable)..."
$PHP_BIN artisan down --retry=60 >/dev/null 2>&1 || true

echo "==> Pulling latest code from origin/${BRANCH}..."
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> Clearing stale bootstrap/cache/*.php & fixing permissions before Composer..."
fix_permissions
clear_bootstrap_php_caches

echo "==> Installing Composer dependencies (production)..."
$COMPOSER_BIN install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo "==> Verifying no stale legacy AdminPanelProvider references remain..."
if grep -q "App\\\\Providers\\\\Filament\\\\AdminPanelProvider" bootstrap/cache/*.php 2>/dev/null; then
    echo "ERROR: Stale App\\Providers\\Filament\\AdminPanelProvider found in bootstrap/cache!" >&2
    clear_bootstrap_php_caches
    $PHP_BIN artisan package:discover --ansi
fi

echo "==> Installing & building Vite frontend assets..."
if [ -f package-lock.json ]; then
    npm ci
else
    npm install
fi
npm run build

echo "==> Running database migrations..."
$PHP_BIN artisan migrate --force

echo "==> Linking storage & rebuilding Laravel / Filament caches..."
$PHP_BIN artisan storage:link || true
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan filament:assets
$PHP_BIN artisan filament:optimize
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

echo "==> Normalizing storage/ and bootstrap/cache/ permissions for ${APP_USER}:${WEB_GROUP}..."
fix_permissions

echo "==> Reloading ${PHP_FPM_SERVICE} OPcache & restarting queue workers..."
if command -v systemctl >/dev/null 2>&1; then
    run_priv systemctl reload "$PHP_FPM_SERVICE" 2>/dev/null || true
fi
$PHP_BIN artisan queue:restart || true
if command -v supervisorctl >/dev/null 2>&1; then
    run_priv supervisorctl restart housing365-worker:* 2>/dev/null || true
fi

echo "==> Bringing application back online..."
$PHP_BIN artisan up

echo "==> Deployment complete on $(git rev-parse --short HEAD)!"

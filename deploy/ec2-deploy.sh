#!/usr/bin/env bash
set -euo pipefail

# Housing365 AWS EC2 Zero-Stress Deploy Script
# Usage: bash deploy/ec2-deploy.sh

APP_DIR="${APP_DIR:-$(cd "$(dirname "${BASH_SOURCE[0]}")/.." && pwd)}"
BRANCH="${BRANCH:-main}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"

cd "$APP_DIR"

echo "==> Putting app into maintenance mode..."
$PHP_BIN artisan down --retry=60 || true

echo "==> Pulling latest code from origin/${BRANCH}..."
git fetch origin "$BRANCH"
git pull --ff-only origin "$BRANCH"

echo "==> Installing Composer dependencies (production)..."
$COMPOSER_BIN install --no-dev --prefer-dist --no-interaction --optimize-autoloader

echo "==> Installing & building Vite frontend assets..."
if [ -f package-lock.json ]; then
    npm ci
else
    npm install
fi
npm run build

echo "==> Running database migrations..."
$PHP_BIN artisan migrate --force

echo "==> Linking storage & optimizing Laravel / Filament caches..."
$PHP_BIN artisan storage:link || true
$PHP_BIN artisan optimize:clear
$PHP_BIN artisan filament:assets
$PHP_BIN artisan filament:optimize
$PHP_BIN artisan config:cache
$PHP_BIN artisan route:cache
$PHP_BIN artisan view:cache

echo "==> Restarting queue workers (if running)..."
$PHP_BIN artisan queue:restart || true

echo "==> Bringing application back online..."
$PHP_BIN artisan up

echo "==> Deployment complete!"

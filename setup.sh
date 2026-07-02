#!/usr/bin/env bash
# =============================================================================
# SIDMS-PRO v2 — One-shot local setup script (XAMPP / Linux / macOS)
# Run from the project root: bash setup.sh
# =============================================================================
set -e

echo "📦 Installing PHP dependencies..."
composer install --no-interaction

echo "📦 Installing JS dependencies..."
npm install

if [ ! -f .env ]; then
  echo "⚙️  Creating .env from .env.example..."
  cp .env.example .env
  php artisan key:generate
fi

echo "🗄️  Running migrations..."
php artisan migrate --force

echo "🌱 Seeding roles, departments, and enterprise users..."
php artisan db:seed --force

echo "🔗 Linking storage..."
php artisan storage:link || true

echo "🏗️  Building frontend assets..."
npm run build

cat << 'EOF'

✅ SIDMS-PRO v2 setup complete!

Next steps:
  1. Start the app:        php artisan serve
  2. Start WebSockets:     php artisan reverb:start
  3. Start queue worker:   php artisan queue:work --tries=3

Default login (CHANGE IMMEDIATELY):
  superuser1@sidms.local / SuperUser@1234!

See README.md for the full credential list and feature guide.
EOF

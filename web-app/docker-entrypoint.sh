#!/bin/bash
# Stop execution if any command fails
set -e

echo "🚀 Starting Deployment Tasks..."

# 1. Create the SQLite Database in the ephemeral /tmp folder
# Cloud Run wipes /tmp on restart, so we must recreate it every time.
if [ ! -f /tmp/database.sqlite ]; then
    echo "📄 Creating database file..."
    touch /tmp/database.sqlite
    chmod 666 /tmp/database.sqlite
fi

# 2. Run Migrations & Seeds
# We use --force because we are in 'production' mode
echo "🔄 Migrating database..."
php artisan migrate:fresh --force

echo "🌱 Seeding database..."
php artisan db:seed --force

# 3. Optimize Laravel for Production
echo "⚡ Clearing and caching configuration..."
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Start Apache (The Main Process)
echo "✅ Setup complete. Starting Apache."
exec apache2-foreground

##############################################################
# Portal HRIS — Docker Entrypoint
# Runs before PHP-FPM starts:
#   1. Wait for MySQL
#   2. Run migrations
#   3. Seed (first boot only)
#   4. Clear caches
#   5. Link storage
#   6. Hand off to supervisord
##############################################################

#!/bin/bash
set -e

echo "▶ [Entrypoint] Portal HRIS backend starting..."

# ── 1. Wait for MySQL ─────────────────────────────────────────
echo "⏳ Waiting for MySQL at ${DB_HOST}:${DB_PORT}..."
until php -r "
    \$conn = @mysqli_connect(
        '${DB_HOST}', '${DB_USERNAME}', '${DB_PASSWORD}',
        '${DB_DATABASE}', ${DB_PORT}
    );
    exit(\$conn ? 0 : 1);
" 2>/dev/null; do
    echo "   MySQL not ready yet, retrying in 3s..."
    sleep 3
done
echo "✅ MySQL is ready."

# ── 2. Run migrations ─────────────────────────────────────────
echo "▶ Running database migrations..."
php artisan migrate --force --no-interaction
echo "✅ Migrations complete."

# ── 3. Seed on first boot (flag file prevents re-seeding) ─────
SEED_FLAG="/var/www/html/storage/.seeded"
if [ ! -f "$SEED_FLAG" ]; then
    echo "▶ First boot: running database seeder..."
    php artisan db:seed --force --no-interaction
    touch "$SEED_FLAG"
    echo "✅ Seeding complete."
else
    echo "ℹ️  Seeder already ran — skipping."
fi

# ── 4. Cache clearing & optimisation ─────────────────────────
echo "▶ Optimising Laravel..."
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan event:cache
echo "✅ Laravel optimised."

# ── 5. Storage link ───────────────────────────────────────────
if [ ! -L /var/www/html/public/storage ]; then
    php artisan storage:link
    echo "✅ Storage linked."
fi

# ── 6. Hand off to supervisord ────────────────────────────────
echo "🚀 Starting supervisord (PHP-FPM + Queue Workers)..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf

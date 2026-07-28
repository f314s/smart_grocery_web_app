#!/bin/sh
set -e

# Ensure Laravel writable directories exist and are owned by www-data.
# The bind mount from the host may shadow the image's ownership, so we
# fix it on every container start. This is idempotent.

mkdir -p \
    /var/www/html/bootstrap/cache \
    /var/www/html/storage/framework/cache/data \
    /var/www/html/storage/framework/sessions \
    /var/www/html/storage/framework/testing \
    /var/www/html/storage/framework/views \
    /var/www/html/storage/logs \
    /var/www/html/storage/app/public

chown -R www-data:www-data \
    /var/www/html/bootstrap/cache \
    /var/www/html/storage

chmod -R 775 \
    /var/www/html/bootstrap/cache \
    /var/www/html/storage

# Generate APP_KEY if missing.
if [ -z "${APP_KEY}" ] && [ -f /var/www/html/artisan ]; then
    echo "[entrypoint] APP_KEY not set — generating..."
    php artisan key:generate --force || true
fi

# Run migrations on first boot (idempotent; --force allows production env).
if [ -f /var/www/html/artisan ]; then
    echo "[entrypoint] Running migrations..."
    php artisan migrate --force --no-interaction || echo "[entrypoint] migrations skipped (DB unreachable?)"

    # Seed the catalog so /products and /recipes/plan aren't empty on a fresh
    # clone. DatabaseSeeder is idempotent (ProductSeeder upserts by name_en,
    # RecipeSeeder deletes-then-reinserts per recipe), so this is safe to run
    # on every boot. `|| true` so a DB blip doesn't break container start.
    echo "[entrypoint] Seeding catalog (idempotent)..."
    php artisan db:seed --force --no-interaction || echo "[entrypoint] seed skipped (DB unreachable?)"
fi

exec "$@"
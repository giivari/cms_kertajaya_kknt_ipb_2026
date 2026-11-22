#!/bin/sh
# Render boot sequence. Fail closed: any failing step aborts the boot.
set -eu

cd /var/www/html

ensure_runtime_dirs() {
    mkdir -p \
        storage/app/private \
        storage/app/public \
        storage/framework/cache/data \
        storage/framework/sessions \
        storage/framework/views \
        storage/logs \
        bootstrap/cache
    chown -R www-data:www-data storage bootstrap/cache
    chmod -R ug+rwX storage bootstrap/cache
}

ensure_runtime_dirs

php artisan config:cache
php artisan route:cache
php artisan view:cache

php artisan migrate --force

if [ -n "${INIT_ADMIN_EMAIL:-}" ]; then
    php artisan admin:provision \
        --name="${INIT_ADMIN_NAME:-Admin Desa}" \
        --username="${INIT_ADMIN_USERNAME:-admin}" \
        --email="$INIT_ADMIN_EMAIL" \
        --if-missing \
        -n
fi

if [ "${RUN_SEED_ON_BOOT:-false}" = "true" ]; then
    # Exit 0 = main content already exists; exit 1 = empty (safe to seed).
    if php -r '
        require "vendor/autoload.php";
        $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        exit(App\Models\News::query()->exists()
            || App\Models\Page::query()->exists()
            || App\Models\Location::query()->exists() ? 0 : 1);
    '; then
        echo "Main content already present; skipping KertajayaSeeder."
    else
        php artisan db:seed --class=KertajayaSeeder --force
    fi
fi

# Artisan ran as root above; hand runtime files (logs, compiled views) back
# to Apache's user so requests can write to them.
ensure_runtime_dirs

exec apache2-foreground

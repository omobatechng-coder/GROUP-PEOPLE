#!/usr/bin/env bash
set -euo pipefail

# Adapt Apache listen port for PaaS platforms (Render / Railway / Cloud Run set $PORT)
PORT="${PORT:-80}"
sed -ri "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -ri "s/:80>/:${PORT}>/g" /etc/apache2/sites-available/000-default.conf

# Ensure SQLite database file exists if DB_CONNECTION=sqlite
if [ "${DB_CONNECTION:-sqlite}" = "sqlite" ]; then
    DB_PATH="${DB_DATABASE:-/var/www/html/database/database.sqlite}"
    mkdir -p "$(dirname "$DB_PATH")"
    if [ ! -f "$DB_PATH" ]; then
        touch "$DB_PATH"
    fi
    chown www-data:www-data "$DB_PATH"
    chmod 664 "$DB_PATH"
fi

# Ensure APP_KEY is always a valid 32-byte base64 Laravel AES-256-CBC key
if [ -z "${APP_KEY:-}" ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(random_bytes(32));')"
elif [[ "${APP_KEY}" != base64:* ]] && [ "${#APP_KEY}" -ne 32 ]; then
    export APP_KEY="base64:$(php -r 'echo base64_encode(hash("sha256", getenv("APP_KEY"), true));')"
fi

# Run migrations cleanly
php artisan migrate --force --no-interaction

# Seed ONLY genuine baseline configuration (3 companies, 9 roles, retention policies — ZERO demo staff or accounts)
COMPANY_COUNT=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo \App\Models\Company::count();
' 2>/dev/null || echo "0")

if [ "$COMPANY_COUNT" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

# Safely remove any legacy demonstration records on existing live databases (backs up first, never touches genuine records)
HAS_DEMO=$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    $demoPeople = \App\Models\Person::where("is_demo", true)->count();
    $demoUsers = \App\Models\User::where("email", "like", "%@teamhub.ng")
        ->orWhere("email", "like", "%-demo.ng")
        ->count();
    echo ($demoPeople + $demoUsers) > 0 ? "1" : "0";
' 2>/dev/null || echo "0")

if [ "$HAS_DEMO" = "1" ]; then
    php artisan teamhub:purge-demo --force --no-interaction
fi

chown -R www-data:www-data /var/www/html/storage /var/www/html/bootstrap/cache /var/www/html/database
php artisan config:clear
php artisan view:clear

exec apache2-foreground

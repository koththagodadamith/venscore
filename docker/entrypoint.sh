#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Render provides PORT dynamically (defaults to 10000).
PORT="${PORT:-10000}"
export PORT

sed -i "s/^Listen .*/Listen ${PORT}/" /etc/apache2/ports.conf
sed -i "s/<VirtualHost \*:[0-9]*>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

# Ensure Laravel runtime directories exist and are writable by Apache.
mkdir -p \
    storage/app/private \
    storage/app/public \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

# Fail fast if APP_KEY is missing in production.
if [[ "${APP_ENV:-production}" == "production" && -z "${APP_KEY:-}" ]]; then
    echo "ERROR: APP_KEY is not set. Configure APP_KEY in Render Environment Variables." >&2
    exit 1
fi

# Cache configuration, routes, and views using runtime environment variables.
php artisan config:clear --no-interaction
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Safe opt-in migration hook for Render Free (which lacks Pre-Deploy Commands).
# Never runs migrate:fresh or migrate:reset.
if [[ "${RUN_MIGRATIONS:-false}" == "true" ]]; then
    if [[ "${DB_CONNECTION:-}" == "pgsql" && -n "${DB_SCHEMA:-}" && "${DB_SCHEMA}" != "public" ]]; then
        echo "Ensuring dedicated PostgreSQL schema '${DB_SCHEMA}' exists..."
        php -r '
            $schema = getenv("DB_SCHEMA");
            if (!preg_match("/^[a-zA-Z_][a-zA-Z0-9_]*$/", $schema)) {
                fwrite(STDERR, "ERROR: Invalid DB_SCHEMA identifier.\n");
                exit(1);
            }
            $host = getenv("DB_HOST") ?: "127.0.0.1";
            $port = getenv("DB_PORT") ?: "5432";
            $db = getenv("DB_DATABASE") ?: "postgres";
            $user = getenv("DB_USERNAME") ?: "postgres";
            $pass = getenv("DB_PASSWORD") ?: "";
            $sslmode = getenv("DB_SSLMODE") ?: "require";
            $dsn = "pgsql:host={$host};port={$port};dbname={$db};sslmode={$sslmode}";
            $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
            $pdo->exec("CREATE SCHEMA IF NOT EXISTS \"{$schema}\"");
        '
    fi
    echo "Running safe database migrations (php artisan migrate --force)..."
    php artisan migrate --force --no-interaction
fi

exec apache2-foreground


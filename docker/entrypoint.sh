#!/bin/sh
set -e
cd /var/www/html

# Render provides DATABASE_URL; Laravel reads it via DB_URL (config/database.php)
if [ -z "$DB_URL" ] && [ -n "$DATABASE_URL" ]; then
  export DB_URL="$DATABASE_URL"
fi
export APP_URL="${APP_URL:-$RENDER_EXTERNAL_URL}"
if [ -z "$DB_CONNECTION" ]; then
  case "$DATABASE_URL" in
    mysql://*) export DB_CONNECTION=mysql ;;
    *) export DB_CONNECTION=pgsql ;;
  esac
fi

php artisan config:clear
php artisan migrate --force
php artisan db:seed --class=ProductionSeeder --force
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache
export PHP_CLI_SERVER_WORKERS=4

exec php artisan serve --host=0.0.0.0 --port="${PORT:-10000}"

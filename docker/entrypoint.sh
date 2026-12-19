#!/bin/bash
set -euo pipefail

echo "Waiting for MySQL at ${DB_HOST:-mysql}:${DB_PORT:-3306}..."
until php -r '
    $host = getenv("DB_HOST") ?: "mysql";
    $port = getenv("DB_PORT") ?: "3306";
    $db = getenv("DB_DATABASE") ?: "";
    $user = getenv("DB_USERNAME") ?: "";
    $pass = getenv("DB_PASSWORD") ?: "";
    try {
        new PDO("mysql:host={$host};port={$port};dbname={$db}", $user, $pass, [
            PDO::ATTR_TIMEOUT => 3,
        ]);
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, $e->getMessage() . PHP_EOL);
        exit(1);
    }
'; do
    sleep 2
done

if [ -n "${REDIS_HOST:-}" ]; then
    echo "Waiting for Redis at ${REDIS_HOST}:${REDIS_PORT:-6379}..."
    until php -r '
        $host = getenv("REDIS_HOST") ?: "redis";
        $port = (int) (getenv("REDIS_PORT") ?: 6379);
        $fp = @fsockopen($host, $port, $errno, $errstr, 2);
        if ($fp) { fclose($fp); exit(0); }
        fwrite(STDERR, $errstr.PHP_EOL);
        exit(1);
    '; do
        sleep 2
    done
fi

cd /var/www/html

if [ ! -f .env ]; then
    echo "Laravel .env is missing in /var/www/html" >&2
    exit 1
fi

if [ ! -d vendor ]; then
    composer install --no-interaction --prefer-dist --optimize-autoloader
fi

if ! grep -qE '^APP_KEY=base64:.+' .env; then
    php artisan key:generate --no-interaction
fi

mkdir -p storage/framework/{cache,sessions,views} storage/logs storage/app/public bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwx storage bootstrap/cache

if [ "${SKIP_APP_BOOTSTRAP:-0}" != "1" ]; then
php artisan migrate --force --no-interaction

USER_COUNT="$(php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
    echo App\Models\User::query()->count();
')"

if [ "${USER_COUNT}" = "0" ]; then
    php artisan db:seed --force --no-interaction
fi

php artisan storage:link --force --no-interaction || php artisan storage:link --no-interaction
php artisan filament:upgrade --no-interaction || true
fi

exec "$@"

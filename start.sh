#!/bin/sh
set -e

echo "🚀 Starting Laravel application..."

if [ ! -d vendor ]; then
  echo "📦 Installing composer dependencies"
  composer install --no-interaction --prefer-dist
fi

if ! grep -q "APP_KEY=base64" .env; then
  echo "🔑 Generating APP_KEY"
  php artisan key:generate
fi

echo "⏳ Waiting for database (PDO)..."
php -r '
$host = getenv("DB_HOST") ?: "db";
$port = getenv("DB_PORT") ?: "3306";
$db   = getenv("DB_DATABASE") ?: "tmdb_app";
$user = getenv("DB_USERNAME") ?: "laravel";
$pass = getenv("DB_PASSWORD") ?: "laravel";
$dsn = "mysql:host=$host;port=$port;dbname=$db";
for ($i=0; $i<60; $i++) {
  try { new PDO($dsn, $user, $pass); echo "✅ Database is ready\n"; exit(0); }
  catch (Exception $e) { sleep(2); }
}
fwrite(STDERR, "❌ Database not ready after 120s\n"); exit(1);
'

echo "🗄 Running migrations"
php artisan migrate --force

echo "📬 Starting queue worker"
php artisan queue:work --tries=3 --backoff=60 &

echo "🌍 Starting dev server"
php artisan serve --host=0.0.0.0 --port=8000

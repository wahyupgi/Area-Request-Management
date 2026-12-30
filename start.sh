#!/usr/bin/env bash
set -e

# Configure Apache to listen on Render's dynamic PORT (defaults to 8080)
PORT=${PORT:-8080}
sed -i "s/Listen 80/Listen ${PORT}/g" /etc/apache2/ports.conf
sed -i "s/:80/:${PORT}/g" /etc/apache2/sites-available/000-default.conf

# Cache Laravel config, routes, and views
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Run database migrations
php artisan migrate --force

# Ensure storage symlink exists
rm -rf /var/www/html/public/storage
php artisan storage:link

# Run background queue worker when an async queue connection is configured
if [ "${QUEUE_CONNECTION:-sync}" != "sync" ]; then
    (while true; do php /var/www/html/artisan queue:work --tries=3 --sleep=3 --timeout=30 --max-time=3600 || true; sleep 5; done) &
fi

# Start Apache in foreground
exec apache2-foreground

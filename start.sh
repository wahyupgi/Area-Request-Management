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

# Start Apache in foreground
exec apache2-foreground

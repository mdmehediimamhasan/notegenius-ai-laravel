#!/bin/sh
set -e
cd /var/www/html

# Render's generated secret is a base64 value; Laravel expects it with a "base64:" prefix.
case "$APP_KEY" in
  base64:*|"") ;;
  *) export APP_KEY="base64:$APP_KEY" ;;
esac

# Render tells the app its public URL; use it unless APP_URL was set by hand.
if [ -z "$APP_URL" ] && [ -n "$RENDER_EXTERNAL_URL" ]; then
  export APP_URL="$RENDER_EXTERNAL_URL"
fi

# The default Apache image already listens on 80; only listen on $PORT.
sed -i 's/^Listen 80$//' /etc/apache2/ports.conf

php artisan storage:link --force >/dev/null 2>&1 || true
php artisan migrate --force
php artisan config:cache
php artisan route:cache
php artisan view:cache
chown -R www-data:www-data storage bootstrap/cache

exec apache2-foreground

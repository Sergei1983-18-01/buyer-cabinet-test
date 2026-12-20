#!/bin/sh
set -eu
cd /var/www/html
: "${APP_KEY:?Set a persistent Laravel key}"
: "${RAILWAY_PUBLIC_DOMAIN:?Generate a public domain on port 8080}"
[ "${RAILWAY_VOLUME_MOUNT_PATH:-}" = /data ] && mountpoint -q /data || {
    echo "A persistent volume mounted at /data is required" >&2
    exit 1
}
export APP_URL="https://$RAILWAY_PUBLIC_DOMAIN" FRONTEND_URL="https://$RAILWAY_PUBLIC_DOMAIN"
export SANCTUM_STATEFUL_DOMAINS="$RAILWAY_PUBLIC_DOMAIN"

mkdir -p /data/files/private/invoices /data/files/public
ln -sfnT /data/files storage/app
ln -sfnT /data/files/public public/storage
if [ ! -e "$DB_DATABASE" ]; then
    [ ! -f /data/.initialized ] || { echo 'Missing SQLite file on initialized volume' >&2; exit 1; }
    touch "$DB_DATABASE"
fi
chown www-data:www-data /data "$DB_DATABASE" /data/files /data/files/private /data/files/private/invoices /data/files/public
chmod 600 "$DB_DATABASE"

runuser -u www-data -- php artisan migrate --force --no-interaction
if [ ! -f /data/.initialized ]; then
    runuser -u www-data -- php artisan db:seed --force --no-interaction
    touch /data/.initialized
fi
unset ADMIN_PASSWORD
runuser -u www-data -- php artisan optimize
exec apache2-foreground

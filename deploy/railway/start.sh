#!/bin/sh
set -eu
cd /var/www/html
: "${APP_KEY:?Set a persistent Laravel key}"
: "${PORT:?Set the HTTP port}"
if [ "${RENDER:-}" = true ]; then
    domain=${RENDER_EXTERNAL_HOSTNAME:?Render public hostname is missing}
    # Verify the live revision without publishing the private repository's commit ID.
    if [ -n "${RENDER_GIT_COMMIT:-}" ]; then
        printf '%s' "$RENDER_GIT_COMMIT" | sha256sum | cut -d' ' -f1 > public/build/release.sha256
    fi
    if ! mountpoint -q /data; then
        echo "Render demo: SQLite and invoices are ephemeral. A fresh instance restores the fixtures." >&2
    fi
else
    domain=${RAILWAY_PUBLIC_DOMAIN:?Generate a Railway public domain}
    [ "${RAILWAY_VOLUME_MOUNT_PATH:-}" = /data ] && mountpoint -q /data || {
        echo "A persistent volume mounted at /data is required on Railway" >&2
        exit 1
    }
fi
export APP_URL="https://$domain" FRONTEND_URL="https://$domain"
export SANCTUM_STATEFUL_DOMAINS="$domain"

[ "$DB_CONNECTION" = sqlite ] && [ "$DB_DATABASE" = /data/database.sqlite ] && [ -z "${DB_URL:-}" ] || {
    echo "This demo requires the built-in SQLite settings. Remove DB_CONNECTION, DB_DATABASE and DB_URL overrides." >&2
    exit 1
}
if [ ! -f /data/.initialized ]; then
    : "${ADMIN_EMAIL:?Set a valid email for the first administrator}"
    : "${ADMIN_PASSWORD:?Set a password of at least 16 characters}"
fi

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

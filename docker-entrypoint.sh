#!/bin/sh

set -eu

PORT="${PORT:-10000}"
case "$PORT" in
    ''|*[!0-9]*)
        echo "PORT must contain only digits." >&2
        exit 1
        ;;
esac

sed -ri "s/Listen [0-9]+/Listen ${PORT}/" /etc/apache2/ports.conf
sed -ri "s/<VirtualHost \\*:[0-9]+>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf

DB_CONNECTION="${DB_CONNECTION:-sqlite}"
DB_DATABASE="${DB_DATABASE:-/var/data/database.sqlite}"
PUBLIC_STORAGE_PATH="${PUBLIC_STORAGE_PATH:-/var/data/storage/app/public}"

if [ -z "${APP_KEY:-}" ]; then
    echo "APP_KEY must be configured before starting the production container." >&2
    exit 1
fi

if [ "${APP_DEBUG:-false}" != "false" ]; then
    echo "APP_DEBUG must be false in the production container." >&2
    exit 1
fi

if [ "${MAIL_MAILER:-}" != "smtp" ] \
    || [ -z "${MAIL_HOST:-}" ] \
    || [ -z "${MAIL_USERNAME:-}" ] \
    || [ -z "${MAIL_PASSWORD:-}" ] \
    || [ -z "${MAIL_FROM_ADDRESS:-}" ]; then
    echo "Configure the SMTP mailer and credentials before starting the production container." >&2
    exit 1
fi

if [ "$DB_CONNECTION" != "sqlite" ]; then
    echo "This Render service requires DB_CONNECTION=sqlite." >&2
    exit 1
fi

case "$DB_DATABASE" in
    /var/data/*) ;;
    *)
        echo "DB_DATABASE must be located on the persistent /var/data disk." >&2
        exit 1
        ;;
esac

case "$PUBLIC_STORAGE_PATH" in
    /var/data/*) ;;
    *)
        echo "PUBLIC_STORAGE_PATH must be located on the persistent /var/data disk." >&2
        exit 1
        ;;
esac

umask 0007
mkdir -p "$(dirname "$DB_DATABASE")" "$PUBLIC_STORAGE_PATH" \
    storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache

if [ ! -e "$DB_DATABASE" ]; then
    touch "$DB_DATABASE"
fi

if [ ! -f "$DB_DATABASE" ]; then
    echo "DB_DATABASE must point to a regular SQLite database file." >&2
    exit 1
fi

chown www-data:www-data /var/data "$(dirname "$DB_DATABASE")" "$DB_DATABASE" "$PUBLIC_STORAGE_PATH"
chmod 0770 /var/data "$(dirname "$DB_DATABASE")" "$PUBLIC_STORAGE_PATH"
chmod 0660 "$DB_DATABASE"
chown -R www-data:www-data storage bootstrap/cache

if [ -L public/storage ]; then
    if [ "$(readlink public/storage)" != "$PUBLIC_STORAGE_PATH" ]; then
        echo "public/storage points to a different target than PUBLIC_STORAGE_PATH." >&2
        exit 1
    fi
elif [ -e public/storage ]; then
    echo "public/storage exists and is not the expected persistent symlink." >&2
    exit 1
else
    gosu www-data php artisan storage:link
fi

gosu www-data php artisan migrate --force
gosu www-data php artisan optimize

exec "$@"

#!/bin/sh
# Builds CodeIgniter's .env from Fly secrets when the container starts, so the encryption key
# is never baked into the image. Then hands over to the real command (Apache, or spark for releases).
set -eu

if [ -z "${DB_PASS:-}" ]; then
    echo "DB_PASS is not set. Run: fly secrets set DB_PASS=..." >&2
    exit 1
fi

# The 2FA secrets are encrypted with this key: it must be exactly 64 hex characters and must never change.
case "${ENCRYPTION_KEY:-}" in
    ""|*[!0-9a-fA-F]*)
        echo "ENCRYPTION_KEY is missing or not hex. Run: fly secrets set ENCRYPTION_KEY=\$(openssl rand -hex 32)" >&2
        exit 1
        ;;
esac
if [ "${#ENCRYPTION_KEY}" -ne 64 ]; then
    echo "ENCRYPTION_KEY must be 64 hex characters (openssl rand -hex 32)." >&2
    exit 1
fi

APP_DIR=/var/www/html
umask 077
{
    echo "CI_ENVIRONMENT = production"
    echo "app.baseURL = '${APP_BASE_URL:-http://localhost:8080/}'"
    echo "encryption.key = hex2bin:${ENCRYPTION_KEY}"
} > "$APP_DIR/.env"
chown www-data:www-data "$APP_DIR/.env"
chown -R www-data:www-data "$APP_DIR/writable"

exec "$@"

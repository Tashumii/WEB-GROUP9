#!/bin/sh
# Creates the .env file that docker-compose.yml reads, with fresh random secrets.
# Run it yourself in your own SSH session (not through an AI tool: it prints the secrets).
#   sh deploy/hostinger/make-env.sh yourdomain.com
set -eu

DOMAIN="${1:-}"
if [ -z "$DOMAIN" ]; then
    echo "Usage: sh deploy/hostinger/make-env.sh yourdomain.com" >&2
    exit 1
fi
if [ -e .env ]; then
    echo ".env already exists, so I will not overwrite it. ENCRYPTION_KEY must never change once anyone has enabled 2FA." >&2
    exit 1
fi

umask 077
DB_PASS=$(openssl rand -hex 16)
MYSQL_ROOT_PASSWORD=$(openssl rand -hex 16)
ENCRYPTION_KEY=$(openssl rand -hex 32)

cat > .env <<EOF
APP_BASE_URL=https://${DOMAIN}/
DB_PASS=${DB_PASS}
MYSQL_ROOT_PASSWORD=${MYSQL_ROOT_PASSWORD}
ENCRYPTION_KEY=${ENCRYPTION_KEY}
EOF

echo ".env created (readable only by you). Copy these lines into your password manager now:"
echo
cat .env

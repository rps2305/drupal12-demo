#!/usr/bin/env bash
# Writes .env with random secrets. Never overwrites an existing file.
set -euo pipefail
cd "$(dirname "$0")/.."
[ -e .env ] && { echo ".env exists, leaving it alone"; exit 0; }
umask 077
sed -e "s/^DB_PASSWORD=.*/DB_PASSWORD=$(openssl rand -hex 24)/" \
    -e "s/^DRUPAL_HASH_SALT=.*/DRUPAL_HASH_SALT=$(openssl rand -hex 48)/" .env.example > .env
echo "Wrote .env"

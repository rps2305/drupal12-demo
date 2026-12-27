#!/usr/bin/env bash
# Database, public and private files, configuration and deployment settings.
# Usage: scripts/backup.sh   (BACKUP_DIR and RETENTION_DAYS are optional)
set -euo pipefail
cd "$(dirname "$0")/.."
umask 077
BACKUP_DIR=${BACKUP_DIR:-$PWD/backups}
RETENTION_DAYS=${RETENTION_DAYS:-14}
stamp=$(date +%Y%m%d-%H%M%S)
target="$BACKUP_DIR/$stamp"
mkdir -p "$target"

docker compose exec -T db sh -c 'exec mariadb-dump --single-transaction --quick -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"' | gzip > "$target/database.sql.gz"
# Generated derivatives and aggregates are rebuilt by Drupal.
docker compose exec -T drupal tar -C /var/www/html -czf - --exclude='*/files/styles' --exclude='*/files/php' --exclude='*/files/css' --exclude='*/files/js' --exclude='private/credentials.txt' web/sites/default/files private > "$target/files.tar.gz"
docker compose exec -T drupal tar -C /var/www/html -czf - config/sync > "$target/config.tar.gz"
tar -czf "$target/deployment.tar.gz" .env compose*.yaml

(cd "$target" && sha256sum ./*.gz > SHA256SUMS && sha256sum -c --quiet SHA256SUMS)
for f in "$target"/*.gz; do gzip -t "$f"; done
echo "Backup written to $target"

# Only directories that this script named are ever pruned.
find "$BACKUP_DIR" -mindepth 1 -maxdepth 1 -type d -name '[0-9]*-[0-9]*' -mtime +"$RETENTION_DAYS" -exec rm -rf {} +

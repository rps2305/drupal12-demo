#!/usr/bin/env bash
# Restore a backup.
#   scripts/restore.sh --test <dir>      into a throwaway, isolated project
#   scripts/restore.sh --replace <dir>   over the running site (destructive)
set -euo pipefail
cd "$(dirname "$0")/.."
mode=${1:?--test or --replace}
source=$(cd "${2:?backup directory}" && pwd)
(cd "$source" && sha256sum -c --quiet SHA256SUMS)

case $mode in
  --test)
    # Own project name, own volumes, no published ports, no proxy.
    export COMPOSE_PROJECT_NAME=drupal12-restore-test COMPOSE_FILE=compose.yaml
    trap 'docker compose down -v >/dev/null 2>&1' EXIT
    ;;
  --replace)
    read -r -p "Overwrite the live database and files with $source? Type 'restore': " answer
    [ "$answer" = restore ] || exit 1
    docker compose stop cron
    ;;
  *) echo "unknown mode $mode" >&2; exit 2 ;;
esac

docker compose up -d --wait db drupal
docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" -e "DROP DATABASE \`$MARIADB_DATABASE\`; CREATE DATABASE \`$MARIADB_DATABASE\`"'
gunzip -c "$source/database.sql.gz" | docker compose exec -T db sh -c 'exec mariadb -u"$MARIADB_USER" -p"$MARIADB_PASSWORD" "$MARIADB_DATABASE"'
docker compose exec -T drupal tar -C /var/www/html -xzf - --no-overwrite-dir < "$source/files.tar.gz"
docker compose exec -T drupal dr cache:rebuild

if [ "$mode" = --test ]; then
  docker compose exec -T drupal dr ev 'foreach (["node", "media", "canvas_page", "user"] as $t) { echo $t, " ", count(\Drupal::entityQuery($t)->accessCheck(FALSE)->execute()), "\n"; }'
  docker compose exec -T drupal sh -c 'test -s web/sites/default/files/demo/orbit-earthrise.jpg && echo "files OK"'
  docker compose exec -T drupal curl -fsS -o /dev/null -w "home page %{http_code}\n" -H 'Host: localhost' http://127.0.0.1:8080/
  echo "Restore test passed; removing the test project."
else
  docker compose up -d
fi

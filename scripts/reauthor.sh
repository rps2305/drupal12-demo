#!/usr/bin/env bash
# Rebuild configuration from scripts/build-config.php, export it, then prove a
# fresh production install from config/sync works. Local only: it deletes the
# local test database.
set -euo pipefail
cd "$(dirname "$0")/.."
./scripts/dev-rebuild.sh
export COMPOSE_FILE=compose.yaml:compose.local.yaml:compose.dev.yaml
rm -f config/sync/*.yml
docker compose exec -T drupal dr config:export -y
export COMPOSE_FILE=compose.yaml:compose.local.yaml
docker compose down -v
docker compose up -d --build --wait
docker compose exec -T drupal ./scripts/install.sh
docker compose exec -T drupal dr config:status

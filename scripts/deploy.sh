#!/usr/bin/env bash
# Copy the working tree to the server, build there, start and install/update.
# Usage: DEPLOY_HOST=root@host [SSH_KEY=~/.ssh/key] scripts/deploy.sh
set -euo pipefail
cd "$(dirname "$0")/.."
: "${DEPLOY_HOST:?set DEPLOY_HOST}"
DIR=${DEPLOY_DIR:-/opt/stacks/drupal12-demo}
SSH="ssh ${SSH_KEY:+-i $SSH_KEY} -o BatchMode=yes"

$SSH "$DEPLOY_HOST" "mkdir -p '$DIR'"
# .env and backups live only on the server and are never touched.
rsync -az --delete -e "$SSH" \
  --exclude=.git --exclude=.ddev --exclude=.env --exclude=backups --exclude=private --exclude=vendor \
  --exclude=web/core --exclude='web/modules/contrib' --exclude='web/themes/contrib' --exclude='web/profiles/contrib' \
  --exclude='web/sites/default/files' --exclude=tests --exclude=docs/screenshots \
  ./ "$DEPLOY_HOST:$DIR/"

$SSH "$DEPLOY_HOST" "set -e; cd '$DIR'
  if [ ! -e .env ]; then
    ./scripts/init-env.sh
    proxy=\$(docker network inspect traefik_web -f '{{(index .IPAM.Config 0).Subnet}}')
    sed -i \"s#^DRUPAL_REVERSE_PROXIES=.*#DRUPAL_REVERSE_PROXIES=\$proxy#\" .env
    echo 'COMPOSE_FILE=compose.yaml:compose.traefik.yaml' >> .env
  fi
  docker compose build
  docker compose up -d --wait db drupal
  if docker compose exec -T drupal dr state:get install_task 2>/dev/null | grep -q done; then
    ./scripts/backup.sh
    docker compose exec -T drupal dr deploy -y
  else
    docker compose exec -T drupal ./scripts/install.sh
  fi
  docker compose up -d --wait
  docker compose ps"

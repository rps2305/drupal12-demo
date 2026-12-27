#!/usr/bin/env bash
# Runs "dr" on a deployed stack: DEPLOY_HOST and SSH_KEY as for deploy.sh.
exec ssh ${SSH_KEY:+-i "$SSH_KEY"} -o BatchMode=yes "${DEPLOY_HOST:?}" "cd ${DEPLOY_DIR:-/opt/stacks/drupal12-demo} && docker compose exec -T drupal dr $(printf '%q ' "$@")"

#!/usr/bin/env bash
# Installs the site from config/sync and the content definitions. Safe to rerun:
# an installed site only gets missing content; nothing edited is overwritten.
#
# Run inside the web container, from the project root:
#   ddev exec ./scripts/install.sh
#   docker compose exec drupal ./scripts/install.sh
set -euo pipefail
cd "$(dirname "$0")/.."

fresh=$(php scripts/install-site.php | tee /dev/stderr | grep -c '^Installed\.' || true)

if [ "$fresh" = 1 ]; then
  uuid=$(sed -n 's/^uuid: //p' config/sync/system.site.yml)
  dr config:set -q system.site uuid "$uuid"
  # Entities the minimal profile creates would block the import.
  dr config:import -y
fi
dr cache:rebuild -q
dr php:script ../scripts/create-users.php
dr php:script ../scripts/seed-content.php
dr php:script ../scripts/page-meta.php
dr cache:rebuild -q
echo "Done."

# Development

See the README for DDEV. If your DNS does not resolve `*.ddev.site`, the first
`ddev start` needs your password to add a hosts entry, so run it in a terminal. Local settings are in `web/sites/default/settings.php`;
personal overrides go in `settings.local.php` (ignored). No production data or
credentials are needed.

## Without DDEV

    ./scripts/init-env.sh
    export COMPOSE_FILE=compose.yaml:compose.local.yaml
    docker compose up -d --build --wait
    docker compose exec drupal ./scripts/install.sh     # http://localhost:8099

## Changing configuration

Change it in the UI and export (`dr config:export -y`). `scripts/build-config.php`
is the script that first authored it; `scripts/reauthor.sh` reruns it, exports and
verifies a fresh install. It deletes the local test database.

## Content

Add an article as `content/articles/<slug>.html` (front matter plus HTML), then
rerun the seeder. Existing items are never updated or recreated if present.
An item that was deleted by hand is created again on the next run.

## Photography

The current photos are Unsplash images shipped with Mercury Styler. To use Pexels:

    PEXELS_API_KEY=... php scripts/fetch-pexels.php

This has **not been run** (no key was available). The seeder only uses the new
files for media that do not exist, so apply them on a fresh install.

## Tests

    cd tests && npm install && npx playwright install chromium
    npx playwright test                      # against http://localhost:8099
    BASE_URL=https://... npx playwright test styles switcher

`roles.spec.js` creates an article and a media item. Against a server, set
`DR=./remote-dr.sh DEPLOY_HOST=... SSH_KEY=...` and delete them afterwards.

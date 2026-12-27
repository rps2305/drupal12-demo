#!/usr/bin/env bash
# Fresh local database for authoring configuration (production image, local only).
set -euo pipefail
cd "$(dirname "$0")/.."
export COMPOSE_FILE=compose.yaml:compose.local.yaml:compose.dev.yaml
docker compose down -v
docker compose up -d --wait
x() { docker compose exec -T drupal "$@"; }
x php scripts/install-site.php
themes=mercury,default_admin
for s in encore flatpack hometown junction meadow mixdown mosaic orbit plinth tangram vitrine zine; do themes=$themes,mercury_$s; done
x dr ex:install -y canvas,mercury_styler,menu_link_content,menu_ui,views,views_ui,field_ui,media,media_library,responsive_image,taxonomy,datetime,link,options,path,dynamic_page_cache,page_cache,big_pipe,breakpoint,navigation,ckeditor5,editor,help,contact,metatag,metatag_open_graph,pathauto,drupal12_theme_showcase
x dr ex:install -y "$themes"
for r in image_media_type basic_html_format_editor full_html_format_editor standard_responsive_images; do x dr recipe:apply -n "core/recipes/$r"; done
x dr php:script ../scripts/build-config.php
x dr php:script ../scripts/create-users.php
x dr php:script ../scripts/seed-content.php
x dr cr

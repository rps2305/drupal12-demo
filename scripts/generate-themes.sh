#!/usr/bin/env bash
# Generates the twelve Mercury Styler themes. Existing themes are left alone.
# Run inside the web container, from the project root.
set -euo pipefail
for style in encore flatpack hometown junction meadow mixdown mosaic orbit plinth tangram vitrine zine; do
  theme="mercury_$style"
  [ -d "web/themes/custom/$theme" ] && { echo "$theme exists"; continue; }
  dr mercury-styler:generate "$style" "$theme" --name="Mercury ${style^}" --no-sample
done

# Architecture

| Part | Version |
|---|---|
| Drupal core | 12.0.1 |
| PHP | 8.5.14 (image), 8.5 (DDEV) |
| MariaDB | 11.8.10 (core minimum 10.11) |
| Drupal Canvas | 1.14 |
| Mercury / Mercury Styler | 1.0.6 / 1.0.0 |
| Drush | 15.0 |

Exact versions are in `composer.lock`.

- **Content** exists once. Canvas pages and page variants are built from the
  components of the contributed `mercury` theme. The twelve generated themes
  supply tokens, fonts and logo, so one layout renders under any of them.
- **Page variants**: `site` (breadcrumb, title, tabs) and `landing` (Canvas pages).
- **Configuration** is in `config/sync`. **Content** is defined in `content/` and
  created by `scripts/seed-content.php` with fixed UUIDs.
- **Custom code**: `web/modules/custom/drupal12_theme_showcase`.

## Known limitations

- `chi-teck/drupal-code-generator` is required as `4.x-dev` (locked commit):
  Drush 15 needs it and no tagged release accepts Drupal 12's Symfony 8.
- `webform` has no Drupal 12 release; contact uses the `contact` module, which
  left core. No mail transport is configured, so messages are not delivered.
- Mercury's testimonial card errors without an image; always give it one.
- Mercury has no tabs, alerts, table, form or pagination components; the
  component page shows those as core-style elements in a custom block.
- Page variants edited in the UI are overwritten by the next deployment unless
  exported to `config/sync` first.
- Canvas pages and media are content, not configuration.

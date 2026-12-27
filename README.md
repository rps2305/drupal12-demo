# Drupal 12 Demo Site

One set of content shown in twelve [Mercury Styler](https://www.drupal.org/project/mercury_styler) themes, with Drupal Canvas.

- Production: https://drupal12.thuis.ronaldpunt.nl (home network and VPN only)
- Local (DDEV): https://drupal12.ddev.site
- Theme showcase `/theme-showcase`, component library `/components`, login `/user/login`

## Quick start (DDEV)

    ddev start
    ddev composer install
    ddev exec ./scripts/install.sh
    ddev launch

`install.sh` installs Drupal, imports `config/sync`, creates the accounts and the
demonstration content. Rerunning it only adds what is missing.

Daily commands: `ddev exec dr cr`, `ddev exec dr config:export -y`,
`ddev exec dr config:import -y`, `ddev exec dr status`, `ddev xdebug on`,
`ddev mailpit`. Drush 15 registers its commands in core's `dr` tool; the
`drush` binary itself only says so, so `ddev drush ...` does not work.

## Accounts

| User | Role | Can |
|---|---|---|
| admin | Administrator | everything |
| editor | Content Editor | content, media, Canvas pages |
| designer | Site Builder | the above plus Canvas components, page templates, menus |
| demo | Demo User | look around only |

Initial passwords are generated at install into `private/credentials.txt`
(mode 0600, never in Git or backups). Read them, store them in a password
manager and delete the file:

    docker compose exec drupal cat private/credentials.txt

Reset a password, or make a one-time login link:

    docker compose exec drupal dr user:password editor 'NEW-PASSWORD'
    docker compose exec drupal dr user:login --name=admin --url=https://drupal12.thuis.ronaldpunt.nl

## Documentation

[Architecture](docs/architecture.md) · [Development](docs/development.md) ·
[Deployment](docs/deployment.md) · [Mercury Styler](docs/mercury-styler.md) ·
[Theme showcase](docs/theme-showcase.md) · [Backup and restore](docs/backup-restore.md)

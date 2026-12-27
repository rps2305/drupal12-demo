# Deployment

    DEPLOY_HOST=root@192.168.178.54 SSH_KEY=~/.ssh/sq_rsa.key ./scripts/deploy.sh

Copies the working tree to `/opt/stacks/drupal12-demo`, builds there and, on an
installed site, takes a backup and runs `dr deploy` (updates, config import,
cache rebuild). `.env` is created once on the server and never overwritten.

| Container | Image | Volume |
|---|---|---|
| drupal12-demo-drupal-1 | drupal12-demo:1.0.0 | public_files, private_files |
| drupal12-demo-cron-1 | drupal12-demo:1.0.0 (cron every 15 min) | same |
| drupal12-demo-db-1 | mariadb:11.8.10 | db_data |

The database is only on the project's internal network. Traefik (existing,
network `traefik_web`, resolver `le`) terminates TLS.

## Access

`ALLOWED_RANGES` in `.env` limits who may connect: LAN `192.168.178.0/24`, VPN
`100.64.0.0/10` and `83.83.92.56/32`, the home public address, because the router
presents LAN requests with it (the same rule as Home Assistant on this host).
**If the provider changes that address, update `.env`** and run
`docker compose up -d`. Making the site public means widening this range.

Images are labelled so Watchtower leaves them alone. To update, change the tags in
`Dockerfile` / `compose.yaml` and deploy.

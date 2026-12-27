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

**The site is public** (opened on 2026-12-27): the server's `.env` has
`ALLOWED_RANGES=0.0.0.0/0,::/0`. The host's Traefik applies CrowdSec, rate
limiting and security headers to every HTTPS request. To restrict it to home and
VPN again, set `ALLOWED_RANGES=192.168.178.0/24,100.64.0.0/10,83.83.92.56/32` and
run `docker compose up -d` (83.83.92.56 is the home public address, which the
router presents for LAN requests).

Images are labelled so Watchtower leaves them alone. To update, change the tags in
`Dockerfile` / `compose.yaml` and deploy.

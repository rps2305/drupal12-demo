# Backup and restore

On the server, in `/opt/stacks/drupal12-demo`:

    ./scripts/backup.sh                        # backups/<timestamp>/
    ./scripts/restore.sh --test    backups/<timestamp>   # isolated, then removed
    ./scripts/restore.sh --replace backups/<timestamp>   # overwrites the live site

A backup holds the database, public and private files, configuration and the
deployment files **including `.env`**, with SHA-256 sums. Keep it private and copy
it off the host. `BACKUP_DIR` and `RETENTION_DAYS` (default 14) are configurable.

Optional schedule (not installed), in root's crontab:

    15 3 * * * cd /opt/stacks/drupal12-demo && ./scripts/backup.sh >> /var/log/drupal12-backup.log 2>&1

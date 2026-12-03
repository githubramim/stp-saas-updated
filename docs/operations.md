# Operations runbook

This is the day-2 guide for running STP SaaS in staging and production. It
assumes a standard Laravel deployment: nginx → PHP-FPM → PostgreSQL, with Redis
for cache/queues and S3-compatible object storage.

## 1. Runtime components

| Component | Where it runs | Config |
| --- | --- | --- |
| Web app | nginx + PHP-FPM | `deploy/nginx/stp.conf` |
| Queue workers | Supervisor | `deploy/supervisor/stp-worker.conf` |
| Scheduler | Supervisor | `deploy/supervisor/stp-scheduler.conf` |
| Database | Managed PostgreSQL | `.env` `DB_*` |
| Cache / queues | Redis | `CACHE_STORE=redis`, `QUEUE_CONNECTION=redis` |
| Uploads / backups | S3 or compatible | `FILESYSTEM_DISK=s3`, `OPS_BACKUP_DISK=s3` |
| Monitoring | Uptime probe + logs + optional Sentry | `/health`, `LOG_CHANNEL` |

## 2. First deploy

1. Provision the host, database, Redis and bucket.
2. Copy `.env.production.example` to `.env` and fill in every secret.
3. Point nginx at `public/`, install the Supervisor programs, and start them.
4. Run:

   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=PlanSeeder --force
   php artisan db:seed --class=SuperAdminSeeder --force
   php artisan config:cache && php artisan route:cache && php artisan view:cache
   php artisan queue:restart
   ```

5. Check `GET /health` returns `200` with `"status":"ok"`.
6. Follow `docs/launch-checklist.md` before opening signups.

## 3. Health endpoint

`GET /health` is public by default. Set `OPS_HEALTH_TOKEN` to require
`X-Health-Token` (or `?token=`) and configure your load balancer/monitor with it.

```json
{
  "status": "ok",
  "checks": {
    "database": {"status": "ok", "detail": "connected"},
    "cache": {"status": "ok", "detail": "read/write"},
    "storage": {"status": "ok", "detail": "writable"},
    "queue": {"status": "ok", "detail": "3 pending"},
    "scheduler": {"status": "ok", "detail": "healthy (1m ago)"}
  }
}
```

- `fail` → HTTP 503 (database/cache/storage unavailable).
- `degraded` → HTTP 200 (queue backlog or stale scheduler heartbeat).
- Alert on two consecutive 503s, and on `scheduler` warnings older than 15 minutes.

## 4. Backups and restore drills

Backups are scheduled nightly at 02:30 and verified immediately. A restore
drill runs every Monday at 03:30. Manual runs:

```bash
php artisan ops:backup --verify
php artisan ops:restore-drill
php artisan ops:restore-drill --path=backups/stp-20261203-023000.sql.gz
```

Backups are gzipped SQL (`pg_dump`/`mysqldump`) or a gzipped SQLite file, stored
on `OPS_BACKUP_DISK` and pruned after `OPS_BACKUP_RETENTION_DAYS`.

**Restore procedure**

1. Take a fresh backup of the current database (even a damaged one).
2. Put the app in maintenance mode: `php artisan down --retry=60`.
3. Restore into a new empty database:
   - PostgreSQL: `gunzip -c backup.sql.gz | psql -h HOST -U USER -d DB`
   - MySQL: `gunzip -c backup.sql.gz | mysql -h HOST -u USER -p DB`
   - SQLite: `gunzip -c backup.sqlite.gz > database/database.sqlite`
4. Point `.env` at the restored database and run `php artisan migrate --force`.
5. Run `php artisan ops:restore-drill` and spot-check a tenant login.
6. `php artisan up` and announce recovery.

The drill result is cached under `ops:backup:last_drill` for 30 days.

## 5. Logs and error tracking

- Production logging uses daily files (`LOG_CHANNEL=daily`, `LOG_DAILY_DAYS=30`).
  Ship `storage/logs/laravel.log` to your log platform and alert on `ERROR`.
- Optional Sentry: `composer require sentry/sentry-laravel`, publish its config,
  then set `SENTRY_LARAVEL_DSN`. The env keys are already in
  `.env.production.example`.
- Failed jobs: `php artisan queue:failed`. Retry with `queue:retry all` after a
  fix, then `queue:flush` only when you are sure.

## 6. Deploys

`.github/workflows/deploy.yml` runs the test suite, then calls
`deploy/scripts/deploy.sh` over SSH.

Required GitHub environment secrets:

| Secret | Purpose |
| --- | --- |
| `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_PATH` | SSH target and app root |
| `DEPLOY_SSH_KEY` | Private key for the deploy user |
| `DEPLOY_URL` | Public base URL for the smoke test |
| `HEALTH_TOKEN` | Matches `OPS_HEALTH_TOKEN` |

Push to `master` deploys to **staging**; a `v*` tag (or manual dispatch) deploys
to **production**. Production uses `artisan down/up` around the release.

**Rollback:** redeploy the previous tag/sha with the workflow, or on the host:

```bash
git reset --hard <previous-sha>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force   # only if the release added migrations
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```

## 7. Tenant support

- Platform console → Tenants → search by name/code/email.
- **Impersonate** to reproduce a user issue (audit the session afterwards).
- **Export tenant data** downloads a full JSON snapshot.
- **Delete tenant** is permanent and requires typing the institute code. An
  immutable row is written to `tenant_deletions`.
- Subscription issues: extend trial, apply a plan (records a settled manual
  invoice), suspend/reactivate.

## 8. Routine maintenance

| Task | Command / cadence |
| --- | --- |
| Audit retention | `php artisan compliance:prune-audit-logs` (daily 04:30) |
| Backup verification | `php artisan ops:restore-drill` (weekly) |
| Cache warm | `php artisan optimize` after config changes |
| Queue restart | `php artisan queue:restart` after every deploy |
| Dependency patching | monthly; run `composer audit` and `npm audit` |
| SSL renewal | automated via certbot/acme; monitor expiry |

## 9. Incident checklist

1. Confirm scope with `/health` and the uptime monitor.
2. Check `storage/logs/laravel.log`, nginx/PHP-FPM logs and `queue:failed`.
3. If the database is the cause, follow the restore procedure above.
4. If a bad release is the cause, roll back before debugging.
5. Post an update to affected tenants within 30 minutes; use the support email.
6. Write a short incident note: timeline, cause, fix, follow-up owner.

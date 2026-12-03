# Deployment guide

This project ships with GitHub Actions CI and a deploy workflow.

## Workflows

- `.github/workflows/ci.yml` - runs the test suite on pushes and pull requests, and can be reused by other workflows via `workflow_call`.
- `.github/workflows/deploy.yml` - runs CI, then deploys over SSH and smoke-tests `/health`.

## Environments

Configure GitHub environments named `staging` and `production` with these secrets:

| Secret | Description |
| --- | --- |
| `DEPLOY_HOST` | SSH host |
| `DEPLOY_USER` | SSH user |
| `DEPLOY_PATH` | Application root on the server (contains `.env`, `deploy/`, `artisan`) |
| `DEPLOY_SSH_KEY` | Private key for the deploy user |
| `DEPLOY_URL` | Public base URL, e.g. `https://staging.example.com` |
| `HEALTH_TOKEN` | Must match `OPS_HEALTH_TOKEN` on the server |

## Deploy behavior

- Push to `main`/`master`: deploys to **staging**.
- Push a `v*` tag or run the workflow manually: can target **staging** or **production**.
- The remote script `deploy/scripts/deploy.sh` pulls the release SHA, installs Composer/NPM deps, builds assets, runs migrations, caches config/routes/views/events, and restarts queue workers.
- Production deploys run `php artisan down` / `up` around the release.

## Server prerequisites

- PHP 8.3+ with required extensions, Composer, Node 22+, nginx, Supervisor.
- PostgreSQL (recommended), Redis, and an S3-compatible bucket for production.
- A populated `.env` based on `.env.production.example` or `.env.staging.example`.
- Supervisor programs from `deploy/supervisor/` installed and running.
- Nginx vhost from `deploy/nginx/stp.conf` with TLS configured.

## Rollback

Redeploy the previous known-good tag/SHA through GitHub Actions, or manually on the host:

```bash
git reset --hard <previous-sha>
composer install --no-dev --optimize-autoloader
npm ci && npm run build
php artisan migrate --force
php artisan config:cache && php artisan route:cache && php artisan view:cache
php artisan queue:restart
```

See `docs/operations.md` for runtime operations and `docs/launch-checklist.md` for go-live gates.

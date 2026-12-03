#!/usr/bin/env bash
#
# Remote release script. Run from the application root on the staging or
# production host. It is intentionally boring: pull, install, migrate, cache,
# restart workers, then let the deploy workflow smoke-test /health.
#
# Required environment:
#   DEPLOY_ENV   staging | production
#   RELEASE_SHA  git sha being deployed (used for logging only)
#
set -euo pipefail

APP_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$APP_DIR"

DEPLOY_ENV="${DEPLOY_ENV:-staging}"
RELEASE_SHA="${RELEASE_SHA:-unknown}"
PHP_BIN="${PHP_BIN:-php}"
COMPOSER_BIN="${COMPOSER_BIN:-composer}"
NPM_BIN="${NPM_BIN:-npm}"

echo "==> Deploying ${RELEASE_SHA} to ${DEPLOY_ENV} (${APP_DIR})"

if [ ! -f .env ]; then
    echo "Missing .env on the server. Copy .env.${DEPLOY_ENV}.example and fill in secrets." >&2
    exit 1
fi

if [ "$DEPLOY_ENV" = "production" ]; then
    "$PHP_BIN" artisan down --render="errors::503" --retry=60 || true
fi

cleanup() {
    if [ "$DEPLOY_ENV" = "production" ]; then
        "$PHP_BIN" artisan up || true
    fi
}
trap cleanup EXIT

echo "==> Fetching source"
git fetch --all --prune
git reset --hard "$RELEASE_SHA"

echo "==> Installing dependencies"
"$COMPOSER_BIN" install --no-dev --no-interaction --prefer-dist --optimize-autoloader
"$NPM_BIN" ci
"$NPM_BIN" run build

echo "==> Migrating"
"$PHP_BIN" artisan migrate --force

echo "==> Warming caches"
"$PHP_BIN" artisan config:cache
"$PHP_BIN" artisan route:cache
"$PHP_BIN" artisan view:cache
"$PHP_BIN" artisan event:cache

echo "==> Restarting workers"
"$PHP_BIN" artisan queue:restart

echo "==> Release complete: ${RELEASE_SHA}"

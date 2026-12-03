# Staging groundwork

Staging is a **non-production, HTTPS-only** deployment used to rehearse
migrations, seeders and billing flows before release.

## First deployment

1. Copy `.env.staging.example` to `.env` on the staging host and fill in the
   secrets (never commit the real `.env`).
2. Run:

   ```bash
   composer install --no-interaction --prefer-dist
   npm ci && npm run build
   php artisan key:generate
   php artisan migrate --force
   php artisan db:seed --class=PlanSeeder --force
   php artisan config:cache
   php artisan route:cache
   ```

3. Point the web server at `public/` and terminate TLS at the proxy/load
   balancer. `ForceHttps` plus trusted-proxy headers keep every URL on HTTPS.
4. Create a super admin with `php artisan db:seed --class=SuperAdminSeeder`.
   Its 2FA challenge is emailed to the seeder account address.

## Release rehearsal checklist

- `php artisan migrate --force` on a restored production snapshot.
- `php artisan test` (also runs in GitHub Actions on every push/PR).
- Register a throwaway tenant and verify:
  - one branch, admin owner and a 14-day `trialing` subscription are created;
  - the owner can log in only after the emailed 2FA code;
  - a second tenant cannot see any of its records.
- Confirm `APP_DEBUG=false`, HTTPS redirects, and rate limits on login,
  register and password reset endpoints.

## Tenant data rule

Staging may contain **only synthetic data**. Never copy production tenant
records into staging; use `db:seed` and test factories instead.

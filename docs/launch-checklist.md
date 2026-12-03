# Go-live checklist

Work through this list in order. Do not open public signups until every
blocking item is checked.

## 1. Infrastructure

- [ ] Production host sized and hardened (firewall, fail2ban, unattended upgrades).
- [ ] PostgreSQL is managed or backed up independently of the app host.
- [ ] Redis reachable with a password and `maxmemory-policy noeviction` for queues.
- [ ] S3/compatible bucket created; lifecycle rule for `backups/` matches retention.
- [ ] `deploy/nginx/stp.conf` installed, `server_name` and TLS paths updated.
- [ ] `stp-worker` and `stp-scheduler` Supervisor programs running (`supervisorctl status`).
- [ ] `php artisan about` shows `production`, debug off, correct cache/queue/session drivers.

## 2. DNS, TLS and email

- [ ] `A`/`AAAA` records point at the load balancer; `www` redirects to apex (or vice versa).
- [ ] TLS certificate valid for at least 60 days; auto-renewal tested.
- [ ] `APP_URL` uses `https://` and HTTP redirects to HTTPS.
- [ ] SPF record includes the transactional mail provider.
- [ ] DKIM signature published and verified by the provider.
- [ ] DMARC record published (`p=none` first, then tighten).
- [ ] Send a test verification email and password reset to Gmail/Outlook; check spam score.
- [ ] `MAIL_FROM_ADDRESS` uses the authenticated domain.

## 3. Application configuration

- [ ] `.env` copied from `.env.production.example`; no default/test secrets.
- [ ] `APP_KEY` generated and backed up in the secret manager.
- [ ] `TWO_FACTOR_ENABLED=true`; super-admin and institute-admin 2FA verified.
- [ ] `PlanSeeder` and `SuperAdminSeeder` run once.
- [ ] Rate limits active on login, register, password reset and `/demo`.
- [ ] Force HTTPS and trusted proxies configured for the load balancer.
- [ ] `php artisan config:cache route:cache view:cache event:cache` run on the release.

## 4. Billing

- [ ] SSLCommerz account approved; live store ID/password set with `SSLCOMMERZ_SANDBOX=false`.
- [ ] Sandbox checkout completed end-to-end (success, failure, cancel).
- [ ] IPN reaches `POST /billing/ipn` from the public internet (not just localhost).
- [ ] Signature/validation check rejects a tampered `val_id`.
- [ ] Duplicate IPN does not create a second payment (`gateway_events` unique key).
- [ ] Trial start, upgrade, annual invoice and manual settlement each tested.
- [ ] Invoice numbering, currency and VAT display reviewed with finance.
- [ ] Refund/cancellation policy documented and linked from pricing.

## 5. Data protection and reliability

- [ ] Nightly backup completed and `php artisan ops:restore-drill` passed.
- [ ] Restore performed into a scratch database and a tenant login verified.
- [ ] Backup retention and off-site copy confirmed.
- [ ] Audit pruning scheduled; retention approved by legal.
- [ ] Tenant export downloaded and opened; no password/token fields present.
- [ ] Tenant deletion tested on a throwaway tenant; `tenant_deletions` row written.
- [ ] Terms, Privacy and Help pages reviewed by legal/support.
- [ ] Cookie/session settings reviewed (secure, http-only, same-site).

## 6. Monitoring and on-call

- [ ] Uptime monitor hits `/health` every minute from outside the network.
- [ ] Alerts route to a real person (email + chat + phone) with escalation.
- [ ] Alert on 503, scheduler heartbeat stale, queue failed jobs and disk > 80%.
- [ ] Error tracking (Sentry or log alerting) receiving test events.
- [ ] On-call rota published; primary and backup named for launch week.
- [ ] Status page or status email ready to announce incidents.
- [ ] Runbook (`docs/operations.md`) reviewed with the on-call engineer.

## 7. Load and security testing

- [ ] `tests/load/k6/core-flows.js` run against staging at expected peak.
- [ ] Login, dashboard, fee payment and exam flows meet the agreed p95 target.
- [ ] Rate limits and 429 behaviour verified under load.
- [ ] `composer audit` and `npm audit` clean or accepted with owners.
- [ ] Cross-tenant probe: tenant A cannot fetch tenant B's records by ID.
- [ ] File upload restrictions and storage visibility checked.

## 8. Support readiness

- [ ] `MARKETING_SUPPORT_EMAIL`, sales email and phone monitored by a human.
- [ ] Demo requests appear in Platform → Demo requests and email arrives.
- [ ] Help centre answers the top 10 support questions.
- [ ] Refund, data export and deletion request procedures documented.
- [ ] First-week customer onboarding calls scheduled.

## 9. Launch and rollback

- [ ] Staging rehearsal complete on a production-like dataset.
- [ ] Previous release tag recorded; rollback steps tested.
- [ ] Maintenance-mode page reviewed (`errors::503`).
- [ ] Database migration duration measured; deploy window agreed.
- [ ] Launch announcement, pricing page and signup link checked on mobile.
- [ ] Post-launch: watch errors, queue depth, payment success rate and signups hourly for 24h.

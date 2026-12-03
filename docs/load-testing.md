# Load testing

Run core flows against **staging** (never production) before a launch or a
major release. The goal is to catch slow queries, lock contention and queue
backpressure while the fix is still cheap.

## Prerequisites

1. A disposable tenant with:
   - one admin user (2FA disabled for this staging user or a long-lived session),
   - at least one course, batch and student fee plan with an open installment,
   - a few exams.
2. [k6](https://k6.io/docs/get-started/installation/) installed locally or in CI.
3. Staging matching production for database size and cache/queue drivers.

## Run

```bash
BASE_URL=https://staging.example.com \
LOAD_EMAIL=load-test@example.com \
LOAD_PASSWORD='use-a-throwaway-password' \
k6 run tests/load/k6/core-flows.js
```

Add a real fee write only on a disposable tenant:

```bash
FEE_INSTALLMENT_ID=123 k6 run tests/load/k6/core-flows.js
```

## What is measured

| Flow | Endpoint | p95 target |
| --- | --- | --- |
| Login | `POST /login` | < 1500 ms |
| Dashboard | `GET /dashboard` | < 2000 ms |
| Fee dashboard | `GET /fees` | < 2500 ms |
| Fee payment (optional) | `POST /fees/installments/{id}/payments` | < 2500 ms |
| Exams | `GET /exams` | < 2500 ms |

The default profile ramps to 50 concurrent browsers and adds 5 logins/second
for 5 minutes. Adjust the stages for your expected peak (for example 2× the
largest institute's morning attendance rush).

## Reading results

- `http_req_failed > 1%` — investigate before launch; check nginx/PHP-FPM 502s.
- Rising `http_req_duration` with stable VUs — look for N+1 queries or missing
  indexes (`EXPLAIN ANALYZE` the slow endpoint).
- Queue backlog during the run — add worker processes; confirm Redis latency.
- 429 responses — rate limits working as designed; exclude them from failure
  budget only if the load profile intentionally exceeds the limit.

## After the run

1. Record the date, commit, staging size and p95 numbers in the launch ticket.
2. Restore the staging database from a snapshot if the run created data.
3. Re-run after any performance fix; keep the script in the repo as a regression
   harness.

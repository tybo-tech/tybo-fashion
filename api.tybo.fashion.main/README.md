# Tybo Fashion API (PHP 8.1 + MySQL 8)

## Local development

```bash
podman-compose up
```

The API is served by Apache at `http://localhost:8080`, MySQL on `3306`,
phpMyAdmin on `8081`.

## Configuration

Copy `.env.example` to `.env` and adjust. `.env` is git-ignored and must never
be committed. Real environment variables always win over `.env`.

Key settings: `DB_*`, `CORS_ALLOWED_ORIGINS`, `SESSION_TTL`,
`SESSION_COOKIE_SECURE`, `APP_BASE_URL`, `MAIL_SERVICE_URL`.

## Database migrations

Apply new SQL files from `database/migrations/` in order, e.g.:

```bash
mysql -h 127.0.0.1 -u docker -p tybo_fashion < database/migrations/20261219_auth_sessions_and_password_reset.sql
```

Each migration documents its rollback at the bottom.

## Auth (v2)

Server-side sessions, hashed passwords, single-use password resets:

| Endpoint | Method | Body | Notes |
|---|---|---|---|
| `/api/v2/auth/login.php` | POST | `{Email, Password}` | Returns `{user, token, expiresAt}` and sets an HttpOnly cookie |
| `/api/v2/auth/me.php` | GET | - | Requires `Authorization: Bearer <token>` (or cookie) |
| `/api/v2/auth/logout.php` | POST | - | Revokes the current session |
| `/api/v2/auth/request-password-reset.php` | POST | `{Email}` | Always a generic answer; emails a 1-hour single-use link |
| `/api/v2/auth/reset-password.php` | POST | `{Token, Password}` | Consumes the link and revokes all sessions |

The legacy `user/login.php` keeps its response shape but no longer returns
`Password`/`UserToken`, and now starts the same server-side session.

## Endpoint protection

Admin endpoints include `api/_auth_guard.php` and call
`require_api_user($db, $CompanyId, array('Admin', 'Staff'))`. They require
`Authorization: Bearer <token>` (or the session cookie) and reject a
`CompanyId` that does not belong to the signed-in user with 403.

`SUPER_ADMIN_EMAILS` (comma-separated) lets platform admins operate across
companies. Public storefront reads stay public; multi-context endpoints
(checkout, receipts, uploads) are being migrated endpoint by endpoint.

`api/email/general-email.php` has been retired (it was an unauthenticated
open mail relay); transactional mail goes through `common/Mailer.php`.

Passwords are stored with `password_hash()`. Legacy plaintext rows are upgraded
automatically on the next successful login.

## Order integrity

- `job/place-order.php` recomputes item subtotals, shipping and totals server-side
  (`models/OrderPlacement.php`), re-validates discounts by code + company + window,
  discards client-claimed payments and issued JOB/INV numbers from an atomic
  per-company counter (`models/DocumentCounter.php`). Job, items, customer and the
  idempotency key are written in one transaction.
- `job/count.php` now returns the last issued number (callers display +1); it is a
  preview only - the server assigns the real number.
- PayFast ITN: `POST /api/v2/payments/payfast-itn.php` validates the signature,
  merchant id and source, then stores the notification idempotently by
  `pf_payment_id` and credits `job.Metadata.payments`. Configure
  `PAYFAST_MERCHANT_ID`, `PAYFAST_PASSPHRASE` and `PAYFAST_SANDBOX` in `.env`.
  The browser never marks an online payment as paid.

## Tests

Script-style tests (no Composer required). The DB-backed sections skip when no
database is reachable:

```bash
php tests/AuthTest.php
php tests/JobTransactionIntegrationTest.php
php tests/HomeFeedTest.php
php tests/CastTest.php
php tests/OccasionCatalogTest.php
php tests/JobTotalsTest.php
```
# Payments - open items

Status as of 2026-12-20. The P2 foundation is in place:

- Server recomputes item subtotals, shipping and totals in `job/place-order.php`
  (`models/OrderPlacement.php`).
- Discounts are re-fetched and re-validated server-side.
- JOB/INV numbers come from an atomic per-company counter
  (`models/DocumentCounter.php`).
- Client-claimed payments are discarded; the browser never marks an online
  payment as paid.
- PayFast ITN is handled by `POST /api/v2/payments/payfast-itn.php`
  (`models/Payfast.php`, `models/PaymentNotification.php`), verified and stored
  idempotently, then credited to the job.

## 1. PayFast credentials in the frontend

`src/app/home/payfast/payfast.component.ts` still contains `merchantId` and
`merchantKey`. These are not the secret (the passphrase is, and it is now
server-side only), but they should not be hardcoded in the bundle.

Plan:
- Add a small public config endpoint (e.g. `GET /api/v2/payments/payfast-config.php`)
  returning `merchantId`, `merchantKey`, `payUrl` (sandbox or live) from
  `PAYFAST_*` environment values.
- The Angular component fetches it instead of hardcoding.
- Rotate the merchant key once the new flow is live.
- Never expose `PAYFAST_PASSPHRASE`.

## 2. Create the order before the PayFast redirect

Today the order is created on the PayFast return page. If the buyer pays and
never returns, the ITN is stored but no order exists to credit.

Plan:
- On "Pay now", create the order in a `PendingPayment` state server-side and
  get the JOB/INV number.
- Send `m_payment_id = JobId` (or the invoice number) to PayFast.
- The ITN credits the existing order and moves it to `Paid` / `Partial`.
- The return page only displays status; it never places the order.
- Handle ITN arriving before the redirect completes, cancelled payments and
  abandoned pending orders (expiry job).
- Keep the current flow as a fallback until this is live.

## 3. Money columns

`job.TotalCost`, `job.ShippingPrice`, `jobitem.UnitPrice/SubTotal` are `varchar`.
The PHP layer casts consistently (`models/Cast.php`), but the database should
enforce numeric values.

Plan: migrate to `DECIMAL(12,2)` with a backfill + reconciliation report that
compares each job's stored total with the recomputed `JobTotals` value before
dropping the old columns.

## 4. Payment ledger

Payments still live in `job.Metadata.payments` (the admin UI's ledger).
`payment_notification` now records verified provider payments separately.
A dedicated `payment` table (job, amount, method, status, reference, proof,
verified by/at) is the long-term shape; until then both stores must stay
consistent.

## 5. Order confirmation email

The confirmation emails are still composed and sent by the Angular
`OrderEmailHelper` after the order succeeds. They should be a server-side
outbox + cron job (`common/Mailer.php` already exists).

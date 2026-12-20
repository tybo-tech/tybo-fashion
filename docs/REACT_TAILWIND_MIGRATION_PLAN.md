# React + Tailwind Migration Plan

**Repo:** `tybo-fashion-mat` (Angular 16 frontend + PHP/MySQL API)
**Status:** Analysis and plan only. No source changes.
**Date:** 2026-12-19

> **Direction update (2026-12-19):** The chosen path is now:
> 1. finish backend hardening, 2. upgrade Angular to the latest, 3. remove Bootstrap
> and adopt Tailwind. The React migration below is kept as a deferred option, not the
> current plan.

---

## 1. Repo analysis

### 1.1 What this product is

A multi-vendor fashion marketplace, not a single storefront. One Angular app bundles four surfaces:

1. **Public storefront** - Tybo marketing home (`/`), designer shop pages (`/:slug`), product pages, collections/categories, work gallery, occasions, explore-designers.
2. **Customer portal** - sign-up/sign-in, password reset, profile modals (contact, address, measurements, password, orders, favourites), cart, 3-step checkout, PayFast / bank transfer, order confirmation.
3. **Store admin** (`/store/admin/*`) - dashboard, jobs, job items, job cards, customers, staff/users, products, categories, collections, discounts, work gallery, settings.
4. **Super admin** (`/super/admin/*`) - companies and image cleanup; partially stubbed.

The central domain quirk: **`Job` is simultaneously the cart, the order, the invoice and the production project.** Everything (totals, payments, discounts, shipping, items) hangs off it, much of it inside `Job.Metadata` JSON.

### 1.2 Scale (measured)

| Area | Size |
|---|---|
| Angular components | **231** (134 home/storefront, 87 admin, 10 elsewhere) |
| Component files (ts/html/scss) | ~887 files, ~1 MB |
| Frontend services | 25 (~1,800 lines) |
| NgModules | 7; only 10 standalone components |
| PHP endpoints | **99** files under `api/` |
| PHP models | 30 files; largest `Customer.php` 983 lines, `Job.php` 572, `User.php` 560 |
| Database | 20 tables, `db.sql` is 8,328 lines |
| Spec files | 206 - but scaffold "should create" tests only, i.e. **no real frontend coverage** |

### 1.3 Frontend shape

- Angular 16, **NgModule-based** (`HomeModule`, `AdminModule`), lazy-loaded.
- State lives in RxJS `BehaviorSubject`s inside services; server state and client state are mixed together.
- Bootstrap 5.3 CSS + **Bootstrap JS bundle** (modals, offcanvas) + Bootstrap Icons, plus a large custom SCSS layer.
- Models are PascalCase interfaces that mirror database columns and are passed around whole (`User`, `Job`).
- Session/user is a JSON blob in `localStorage` (`LocalUser`), including the password and user token.
- PWA via Angular service worker (`ngsw-config.json`).

### 1.4 Backend shape

- Raw PHP 8.1, one file per endpoint, no router, no Composer, no framework, no `.htaccess`.
- PDO with prepared statements in models; JSON request bodies; `Content-Type: application/json`.
- MySQL 8. Single database. Company/tenant scoping is done by passing `CompanyId` from the client.
- **Zero authentication or authorization checks** in endpoint code. No sessions, no tokens, no rate limiting. CORS is `Access-Control-Allow-Origin: *`.
- Passwords are stored and compared in plaintext (`user` table dump confirms real plaintext passwords).
- Some domain logic is already server-side: lean paginated endpoints (`get-admin-jobs.php`, `get-admin-customers.php`, `get-admin-customer-detail.php`), transactional job-item mutations (`JobItemTransaction.php`, Sprint 5), index migrations under `database/migrations/`.
- Custom script-style tests exist (`tests/*.php` run directly against MySQL) but no PHPUnit setup.

### 1.5 What is already good

- Prepared statements are used throughout the models.
- Clear separation of model classes per domain (`Job`, `Customer`, `ProductQuery`, `JobTotals`, `DiscountManager`, ...).
- Several recent endpoints already follow the right pattern: lean list contracts, server-side pagination/search, scoped detail reads, transactional mutations with authoritative totals.
- Excellent written documentation (`docs/MASTER-DOC.md`, workflow baselines, sprint records). This is the migration's biggest asset - behaviour is documented.
- The admin design system is already specified with tokens and interaction patterns.

### 1.6 Critical findings

| # | Severity | Finding | Evidence |
|---|---|---|---|
| 1 | **P0** | No auth/authorization on any endpoint; anyone can read/write all companies, jobs, customers, users | 0 of 99 endpoints check a token/session |
| 2 | **P0** | Plaintext passwords stored, returned to clients, kept in `localStorage` | `user.Password`, `UserService`, DB dump |
| 3 | **P0** | Payment integrity: PayFast success is marked paid by the client hitting a URL; the notify callback is an empty shell; merchant credentials are in the client bundle | `payfast-callback.component.ts`, `shoping-callback.component.ts` |
| 4 | **P0** | `api.tybo.fashion.main/db.sql` is committed with real customer records and plaintext passwords; `error_log` is committed too | `git ls-files` |
| 5 | **P0** | Production DB credentials hardcoded in `config/Database.php` | commented live DSN |
| 6 | **P1** | Invoice numbers derived from `count(jobs)+1` in the browser - race-prone and collision-prone | checkout/payments |
| 7 | **P1** | Money is `varchar` in MySQL and totals are computed/authoritative in the browser | `job.TotalCost varchar(100)`, `ShippingPrice varchar(10)` |
| 8 | **P1** | `Job.Metadata` / `User.Metadata` JSON used as the ledger: payments, draft orders, favourites, shifts, discount state | models |
| 9 | **P1** | Duplicate identity: `User` and `Customer` rows created from the same person per order | `place-order.php`, `job.service.ts` |
| 10 | **P1** | No server-side tenant enforcement; `CompanyId` comes from the request body | all admin endpoints |
| 11 | **P1** | Upload endpoints lack robust validation/size limits and do client-side resizing | `upload.service.ts`, `api/upload/*` |
| 12 | **P2** | Dead/legacy code and duplicate flows (OrderService, legacy Products/MyShop/ProductDetails/Invoice components, super-admin stubs, duplicate login/signup modals) | functional audit |
| 13 | **P2** | Angular 16 is out of support; no meaningful frontend tests; hardcoded production URLs and `Id=1` bugs | `package.json`, `job-cards.component.ts` |

---

## 2. Target architecture

### 2.1 Frontend stack

| Concern | Choice | Why |
|---|---|---|
| Build | **Vite + React 19 + TypeScript (strict)** | SPA, static hosting compatible with the current cPanel/PHP deployment |
| Routing | **React Router v7 (data mode)** | Closest mental model to Angular Router; nested layouts, loaders, lazy routes |
| Styling | **Tailwind CSS v4** + CSS-first `@theme` tokens | Replaces Bootstrap SCSS; design tokens port cleanly |
| Server state | **TanStack Query v5** | Replaces RxJS service subjects; caching, retries, cancellation, pagination |
| Client state | **Zustand** | Auth/session, cart, UI state - small and explicit |
| Forms | **React Hook Form + Zod** | Replaces Angular reactive forms; Zod also validates API responses |
| UI primitives | **Radix UI** (shadcn-style local components) | Accessible dialog/sheet/dropdown/tabs to replace Bootstrap JS |
| Icons | **lucide-react** | Bootstrap Icons are not React-friendly |
| Toasts | **Sonner** | Replaces `AdminToastComponent` / UX service |
| PWA | **vite-plugin-pwa (Workbox)** | Replaces `ngsw` |
| Dates/money | **date-fns** + a single `money.ts` helper | Centralise formatting until totals are server-owned |
| Unit tests | **Vitest + React Testing Library + MSW** | Fast, colocated |
| E2E | **Playwright** | Already used conceptually for the workflow baselines |

### 2.2 Frontend structure

```
web/
  src/
    app/                 # router, providers, query client
    layouts/             # StorefrontLayout, AccountLayout, AdminLayout, SuperAdminLayout
    routes/              # route modules mirroring the URL tree (thin)
    features/            # auth, cart, checkout, jobs, job-items, customers,
                         # products, categories, collections, discounts,
                         # staff, settings, work-gallery, uploads
    entities/            # user, job, job-item, customer, product, category, company
    shared/
      ui/                # button, input, select, dialog, sheet, table, badge, toast...
      api/               # fetch client, endpoint modules, DTOs, mappers
      lib/               # money, dates, permissions, storage, validation
      hooks/
    styles/              # tailwind.css, tokens.css
```

Rule: **routes stay thin, features own behaviour, entities own types, shared owns UI/API plumbing.** No global "services" folder that mixes everything.

### 2.3 Angular → React mapping

| Angular today | React target |
|---|---|
| NgModule + lazy routes | React Router route objects + `lazy()` |
| Service with `BehaviorSubject` | TanStack Query for server data; Zustand for client state |
| `HttpClient` + `environment.api` | typed fetch client + `VITE_API_URL` |
| Reactive forms | React Hook Form + Zod |
| Bootstrap components/JS | Radix primitives styled with Tailwind |
| Global SCSS + Bootstrap theme | Tailwind v4 `@theme` tokens |
| `switchMap` + debounce search | `useDebouncedValue` + query cancellation (`AbortSignal`) |
| Route guards (none today) | Router loaders + `<RequireAuth>` / `<RequireRole>` |
| `ngsw` PWA | Workbox via `vite-plugin-pwa` |
| Karma/Jasmine | Vitest + RTL, Playwright for flows |

### 2.4 Backend target: keep PHP, add a hardened v2 edge

Do **not** rewrite the PHP models. Strengthen around them.

```
api.tybo.fashion.main/
  public/index.php            # /api/v2 front controller
  src/
    Core/                     # Request, Response, Router, Container, Config
    Http/Controllers/         # thin, per use case
    Http/Middleware/          # Auth, Role, Tenant, RateLimit, CORS, Error
    Domain/                   # commands/queries wrapping existing models
    Infrastructure/           # mail, payments, storage
  models/                     # existing model classes (kept)
  migrations/                 # versioned SQL
  tests/                      # PHPUnit unit + integration
  composer.json
```

**Security and correctness work, in priority order:**

1. **Secrets and repo hygiene (immediate):** rotate every credential exposed in git (DB, PayFast, mail), move config to environment variables, stop committing `db.sql`/`error_log`, purge them from history, restrict CORS to the real origins. Treat the leaked customer passwords as a breach (POPIA).
2. **Auth:** `password_hash`/`password_verify` (rehash legacy plaintext on next login), opaque session tokens stored hashed with expiry, HttpOnly+Secure+SameSite cookie (or Bearer with refresh), `/me` endpoint, logout/revoke, rate-limited login and reset. Stop returning `Password`/`UserToken`.
3. **Authorization:** role (`PlatformAdmin`, `CompanyAdmin`, `Staff`, `Customer`) + tenant scope resolved server-side from the session, never from the body. Every admin query filters by the authenticated company.
4. **Payment integrity:** server-side totals, atomic invoice counter, `PlaceOrder` in one transaction, PayFast ITN endpoint with signature/amount verification and idempotency, payment rows instead of `Metadata.payments`.
5. **Schema hardening:** money as `DECIMAL(12,2)`, real `DATETIME` for due dates, `payment`, `draft_order`, `user_favorite`, `user_shift`, `job_comment`, `session` and `audit_log` tables; unique `(CompanyId, Email)` on customer; indexes from the existing migration pattern.
6. **Media and email:** validated uploads (mime whitelist, size caps, random names, server-side resize), transactional email through an outbox table + cron worker instead of browser-sent mail.
7. **Testing/CI:** PHPUnit + integration tests against MySQL, contract tests for v2 endpoints, CI on every PR.

**Contract strategy:** add `/api/v2` alongside the existing endpoints. Keep response field names as they are (PascalCase) so the DB and PHP models do not churn; React maps them once in `shared/api/mappers`. Never break a legacy endpoint until its last Angular/React caller is gone. The current lean endpoints (`get-admin-jobs`, `get-admin-customers`, `get-admin-customer-detail`) are already close to the v2 shape - promote their patterns rather than inventing a new style.

### 2.5 Design system strategy

- Port the **admin tokens** from `docs/admin-ui-patterns.md` into Tailwind `@theme`: accent `#e6b505`, ink `#16181d`, background `#f6f7f9`, surface `#fff`, border `#e5e7eb`, radius `10px`, plus semantic success/warning/danger.
- Keep yellow for primary actions/active nav only; status badges never use it.
- Port the two layout families: storefront (editorial/marketing) and admin workspace (list rows, bottom nav, routed editors).
- **Parity first, redesign second.** Reproducing 231 screens while redesigning them doubles the risk. Ship the same information architecture and visual language; iterate afterwards.
- Establish one font source of truth (currently `index.html` loads Mulish while a recent commit claims Poppins).

---

## 3. Migration strategy

### 3.1 Principles

1. **Strangler, not big bang.** React takes routes over incrementally while Angular keeps serving the rest.
2. **Parity first.** Each migrated route has a written parity checklist and Playwright flows copied from the workflow baselines.
3. **Backend-first where trust matters.** Auth and payment integrity land before any public checkout is served by React.
4. **Vertical slices.** Every slice goes route → feature → API → tests, so the architecture is proven early.
5. **Delete as you go.** Do not port dead code.

### 3.2 Deployment topology

Current app is one Angular SPA + PHP API on the same domain. Two viable paths:

- **A. Path split (recommended):** React owns `/`, `/home/*`, `/product/*`, shop/collection routes and later admin routes; Angular remains for not-yet-migrated prefixes. Two builds, one Apache rewrite table per prefix, namespaced asset folders. Needs a small deployment spike in Phase 0 to validate base-href and service-worker isolation.
- **B. Preview subdomain:** deploy React to `next.tybofashion.co.za`, test with staff, then cut over section by section at DNS/rewrite level.

Avoid a single all-at-once cutover unless the schedule forces it.

### 3.3 Triage: port / redesign / drop

**Drop (do not port):** legacy `OrderService` and `order/*` screens, `invoice` stub, `super-users`/`super-user` stubs, legacy `MyShop`/`ProductDetails`/`Landing`/`Index` components that are no longer routed, duplicate login/signup modals, `job-work.php` client methods, unused variation endpoints, `user/get-shop.php`, `user/get-admin-stat.php`.

**Redesign while porting:** checkout/payments (new server-authoritative flow), auth screens, super-admin shell, product editor layout, measurement capture.

**Port as-is:** storefront pages, shop product page, cart, profile modals, admin jobs list/detail, customers list/detail, job cards, categories, collections, discounts, work gallery, settings.

---

## 4. Phased plan

| Phase | Outcome | Rough effort |
|---|---|---|
| **P0** | Baseline, decisions, deployment spike | 3-5 days |
| **P1** | Backend security foundation: secrets, auth, authorization, session model | 2-3 weeks |
| **P2** | Money, order and payment integrity + schema hardening | 2-3 weeks |
| **P3** | React foundation: Vite, Tailwind, router, query, UI kit, auth shell | 1-2 weeks |
| **P4** | Pilot vertical slice: Admin Jobs (list → detail → item editor) | 3-4 weeks |
| **P5** | Public storefront | 2-3 weeks |
| **P6** | Customer account and checkout | 2-3 weeks |
| **P7** | Remaining admin: catalogue, customers, staff, settings, discounts, gallery | 4-5 weeks |
| **P8** | Super admin, cutover, Angular decommission, legacy API retirement | 1-2 weeks |

**Ballpark:** 4-6 months solo; roughly 2.5-4 months with two developers. Excludes a visual redesign.

### Phase details

**P0 - Baseline**
- Decide: parity vs redesign, first slice, deployment topology, environments.
- Record Playwright flows for the golden paths: shop → product → cart → checkout → bank payment; admin job create → item add/edit → payment.
- Create a route inventory with owners (Angular vs React) and a parity checklist template.
- Deployment spike: two SPAs on one domain with isolated assets/service workers.

**P1 - Backend security foundation** (blocks everything)
- Rotate and purge leaked secrets; env-based config; CORS allowlist.
- Password hashing + transparent rehash on login; session/token table; `/api/v2/auth/*` (`login`, `register`, `logout`, `me`, `request-reset`, `reset-password`).
- Middleware: Auth, Role, Tenant. Apply to every admin route; close the super-admin hole.
- Stop returning sensitive fields; drop the full user object from responses.
- PHPUnit bootstrap + auth tests.

**P2 - Money and order integrity**
- `DECIMAL` money migration with backfill/reconciliation script.
- Atomic invoice counter; `PlaceOrder` transaction; server-computed totals; discount validation server-side.
- Payment rows + `RecordPayment`; PayFast ITN verification endpoint (rotate merchant key); idempotency keys.
- Email outbox + cron sender.
- Integration tests for checkout and payment.

**P3 - React foundation**
- `web/` workspace, Vite, strict TS, Tailwind v4 tokens, ESLint/Prettier.
- API client with Zod DTO validation + error envelope; Query client conventions.
- UI kit: Button, Input, Select, Dialog, Sheet, Table/ListRow, Badge, Toast, EmptyState, Loading, ErrorRetry.
- Layouts: storefront, account, admin (sidebar + bottom nav + offcanvas), super admin.
- Auth store + route guards; login screen as the first React route.
- Vitest + MSW + Playwright harness.

**P4 - Pilot slice: Admin Jobs**
- `/admin/jobs` URL-driven list (`page`, `q`, `status`) with TanStack Query - mirrors the behavior already specified in `docs/admin-ui-patterns.md`.
- `/admin/jobs/:id` detail with server totals, payments, shipping, status.
- `/admin/jobs/:id/items/new` and `/:id/items/:itemId/edit` routed editors using the transactional endpoints.
- Exit criterion: feature parity with the Angular flow, E2E green, no full-collection downloads.

**P5 - Public storefront**
- Home/sell/occasions/explore designers/shop page/product/collections/collection items/work gallery/cart page.
- SEO: keep current URLs; decide whether to add build-time prerender for marketing routes (recommended later, not blocking).
- Favourites and session-aware nav.

**P6 - Customer account and checkout**
- Sign-up/sign-in/forgot/reset; profile modals; measurements; favourites.
- Cart → checkout → payments (bank + PayFast) → confirmation, using P2's server-authoritative flow.
- Playwright: full purchase with mocked PayFast, plus bank-proof upload.

**P7 - Remaining admin**
- Dashboard, customers list/detail, new job picker, job cards/production board, users/staff/shifts, products list/editor, categories, collections, discounts, work gallery, settings hub.
- Migrate `upload` flows to the hardened media endpoint.

**P8 - Cutover and cleanup**
- Super admin (companies, image cleanup), 404 page, PWA, redirects.
- Remove Angular build, `ngsw`, Bootstrap, dead assets; archive the repo tag.
- Retire unused legacy endpoints after confirming zero callers in logs.
- Monitoring, error reporting, backups, deployment runbook.

---

## 5. Quality gates

- Every migrated route: parity checklist + at least one E2E flow + unit tests for money/permissions.
- No endpoint ships without auth middleware once P1 lands (enforced by a test that fails if an endpoint lacks a guard).
- API contract tests validate the JSON shape the React client expects (Zod schema shared in the plan, duplicated in PHPUnit).
- Accessibility: keyboard paths for admin list/editor and checkout; visible focus states.
- Performance budgets: route-level code splitting; storefront LCP budget; no full-table payloads.
- Security: dependency audit, no secrets in the client bundle, CORS allowlist, rate limits on auth and uploads.

## 6. Risks and mitigations

| Risk | Mitigation |
|---|---|
| Auth migration breaks existing clients | Dual-mode period: legacy endpoints keep working, v2 issues tokens; migrate caller by caller |
| Money/metadata migration corrupts balances | Backfill + reconciliation report; compare old vs new totals per job before cutover |
| PayFast changes need merchant access/credentials | Confirm access early in P0; rotate keys; test with sandbox |
| Two SPAs on one domain (routing/assets/PWA) | Deployment spike in P0; if it fights back, use the preview subdomain |
| Scope creep from redesign | Parity-first rule; redesign tracked separately |
| Hidden Angular behaviour not documented | Golden-path Playwright baselines before each slice; port with tests |
| Data privacy incident from committed dump | Immediate rotation + history purge + POPIA assessment |
| Long migration with mixed stacks | Route ownership table; one owner per prefix; delete Angular routes as React ships |

## 7. Decisions

**Confirmed (2026-12-19):**

1. **First slice:** Admin Jobs - list, detail, item editor.
2. **Visual approach:** strict parity port first, redesign later.

**Still open:**

3. **Deployment topology:** path split (recommended) vs preview subdomain vs single cutover.
4. **Backend scope:** full hardening in P1-P2 (recommended) vs only what the React slices need.
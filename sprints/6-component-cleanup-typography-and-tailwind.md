# Sprint 6 — Component Cleanup, Typography & Tailwind Completion

> **Program**: Storefront modernization (post-Bootstrap/Tailwind migration)
> **Status**: Locked — ready for implementation
> **Duration**: Multi-phase (6 phases, sequential execution)
> **Previous work**: Angular 16→22 migration, Tailwind v4 migration, Bootstrap CSS/JS removal (`7c34b76`), `app-icon` + fluid type scale (`cf71a34`), home feed redesign (`408ed60`), component audit (`e95a5c2`, `docs/component-audit.md`)

---

## Objective

Turn the codebase we audited into a clean, modern foundation for the storefront redesign:

1. Delete the 59 unreachable/duplicate components and other proven dead code (keeping super-admin intact for a later refinement sprint).
2. Retire the invoice stub route and the unlinked playground module.
3. Adopt a clean, modern type system (self-hosted **Inter Variable** + **Instrument Serif**) and extend theme tokens with radius/spacing rhythm.
4. Consolidate live duplicate components and give duplicate class/selector names one canonical, properly named home each.
5. Complete the Tailwind migration: enable preflight, drop the transitional `!important` utilities, remove the legacy global SCSS layer, and remove unused dependencies.
6. Sweep all Bootstrap Icons usage onto `app-icon` and remove `bootstrap-icons`.

Audit source: `docs/component-audit.md` (§ references below).

---

## Existing Foundation (Locked)

- Angular 22 application (NgModules for feature areas, standalone components supported and used).
- Tailwind v4 theme lives in `src/tailwind.css`; brand tokens stay: navy `#081830`, yellow `#e6b505` (no palette overhaul in this sprint).
- `app-icon` (`src/app/shared/components/app-icon/app-icon.ts`) is the single icon component; `ICON_PATHS` is its only path source.
- Two storefront entry surfaces (`/` feed, `/:slug` store profile) and `docs/storefront-redesign.md` phases remain the design direction.
- Admin shell (sidebar/topbar/offcanvas/bottom nav + `admin/admin/nav-routes.ts`) and all live admin routes stay.
- All `/super/admin/**` routes and components stay untouched (reserved for refinement in a later sprint).
- Public route URLs stay stable — especially PayFast callback paths (`home/shoping-successful/:id`, `home/shoping-callback/:id`, `home/shoping-cancelled/:id`). File/class renames must not change URLs.
- PHP backend and API contracts are untouched.
- `environment.ts` in git must point at the production API (`https://tybofashion.co.za/api/api`); local overrides are temporary and never committed.

---

## Business Capabilities

| Capability | Phase |
|---|---|
| No dead components/routes ship; smaller bundles and clearer modules | 1 |
| Clean modern typography (Inter for UI, Instrument Serif for editorial headings), self-hosted | 2 |
| One canonical component per concern; no duplicate class/selector names | 3 |
| Tailwind preflight + normal utilities; no legacy global SCSS or `!important` bridge | 4 |
| One icon system (`app-icon`); no icon font | 5 |
| Verified build, route regression, updated docs | 6 |

---

## Domain Model (Component Topology)

### Component Sources (Collections)

| Area | Live after Phase 1 | Owner |
|---|---|---|
| Admin | 76 core + super-admin kept | `AdminModule` |
| Storefront | 88 core incl. `t-ui`, `shop-v2` | `HomeModule` |
| Shared / shell | `app`, `shared/*`, `loading`, `not-found` | `AppModule` / feature imports |

### Shared Primitives (Lookup)

| Primitive | Canonical file after Phase 3 |
|---|---|
| Icon | `shared/components/app-icon/app-icon.ts` |
| Product card | `shared` or storefront card component (`ProductCardComponent`) — single store-first card |
| Quantity stepper | `QtyComponent` — one component, cart + product variants |
| Footer | one footer component with variant input |
| Storefront input | `InputComponent` (+ `InputErrorComponent`) |
| Admin input | `AdminInputComponent` |
| Upload input | one storefront `UploadInputComponent` |

### Component Links (Template Relationships)

- Every routed component is a root; every child component is reached through its parent template selector.
- A component with zero inbound references from live components/routes is dead and must not remain declared.
- Duplicate selectors are only valid across isolated Angular modules temporarily; Phase 3 removes them.

### Invariants

- Zero component classes declared in a module without a reachable parent/route.
- One class name and one selector per concept across `src/app` after Phase 3.
- Zero `bi bi-*` classes and zero icon-font dependency after Phase 5.
- Zero `.scss` source files after Phase 4 (theme lives in `src/tailwind.css`).
- Every phase ends with a green build and the 26-route regression (12 admin + 14 storefront, 0 console errors).

---

## Architecture Decisions

- **A1 — Deletion is mechanical and evidence-based.** Delete exactly the components in audit §2 plus the explicitly retired routes; recompute reachability if any doubt. Keep super-admin untouched.
- **A2 — Fonts are self-hosted** via Fontsource npm packages (`@fontsource-variable/inter`, `@fontsource/instrument-serif`), loaded through `angular.json` styles — no Google Fonts network dependency, no Mulish references.
- **A3 — Type roles:** `--font-sans` (Inter Variable) is the global UI/body font; `--font-display` (Instrument Serif) is the editorial display face applied deliberately to storefront hero and section headings (not blanket-applied to admin/dense UI).
- **A4 — Theme token additions:** add `--font-display`, `--radius-panel` (16px), `--radius-hero` (28px), and a `--spacing-section` fluid rhythm token in `src/tailwind.css`; keep existing semantic colours.
- **A5 — Consolidate without visual regressions.** When merging duplicate components, preserve current rendered content and behaviour on every consuming screen; only the canonical component owns markup/styles afterwards.
- **A6 — Tailwind completion is the last CSS step before icon sweep.** Enable preflight and remove `important` only after dead/legacy components are gone, then fix fallout screen by screen.
- **A7 — Icon brand marks** (Facebook, Instagram, TikTok, WhatsApp) are added as filled brand paths alongside the stroked outline paths in the same `app-icon` component; one component remains the only icon source.
- **A8 — Route stability:** route URLs stay unchanged in this sprint. Legacy route paths for PayFast callbacks remain even if folders/classes are renamed.

---

## Routes

No new routes. Removed routes:

- `/store/admin/invoice/:id` — retired with `InvoiceComponent` (Phase 1).
- `/playground` (plus `/playground/chat-ui`, `/playground/dashboard`) — lazy module retired (Phase 1).

All other routes (storefront + admin + `/super/admin/**`) stay unchanged. `:id` store-profile route moves below static `home/*` routes in `home-routing.module.ts` with `pathMatch: 'full'` (Phase 1 cleanup, no URL change).

---

## Phases

### Phase 1 — Dead-code removal & route retirement

Delete everything proven unreachable in `docs/component-audit.md` §2 and retire the invoice/playground stubs.

#### Tasks

- [x] **1.1** Delete the 58 audit-dead components (46 home, 11 admin, 1 `type-fashion-nav`) with their `.ts`, `.html`, `.scss`, `.spec.ts`; delete the duplicate `admin/upload-input` component (effective dead; home copy stays).
- [x] **1.2** Retire `/store/admin/invoice/:id`: delete `InvoiceComponent` files, remove route from `admin-routing.module.ts` and declaration/import from `admin.module.ts`.
- [x] **1.3** Retire `/playground`: delete `src/app/playground/**`, remove lazy route from `app-routing.module.ts`; delete now-dead `shared/chat-card` (ChatCardComponent) and remove it from `AdminModule` imports.
- [x] **1.4** Remove dead component imports/declarations/imports-array entries from `HomeModule` and `AdminModule`; remove dangling `QuickFromComponent` import in `home/shop-v2/category-card/category-card.component.ts`; delete empty folders.
- [x] **1.5** Delete orphan files: `src/app/shared/list-row.scss`, `src/constants/cats.backup.ts`, `src/services/order.service.ts`, `src/models/shipping.model.ts`, `src/services/product-variation.service.ts`, `src/services/chip.add.service.ts`, `src/services/variation-option.service.ts`, `src/services/job.helper.ts` (re-grep each first).
- [x] **1.6** Move the store-profile catch-all `:id` route below the static `home/*` routes and add `pathMatch: 'full'` (no URL change).
- [x] **1.7** Restore `src/environments/environment.ts` API URL to production before committing (it was accidentally committed as local in `cf71a34`/`408ed60`).
- [x] **1.8** Build green + 26-route regression (12 admin + 14 storefront) with 0 console errors; super-admin companies route still renders.

> **Completed**: 245 files changed (238 deleted, 7 modified), -7,669 lines; build green; 26/26 routes pass with 0 console errors; super-admin preserved.

#### Exit Criteria

- [x] `grep` for every deleted component class/selector returns no live references.
- [x] `src/app/home/home.module.ts` and `src/app/admin/admin.module.ts` contain no references to deleted files; `npx ng build --configuration development` exits 0.
- [x] `/store/admin/invoice/:id` and `/playground` are gone; `/super/admin/companies` still renders.
- [x] 26/26 regression routes load expected content with 0 console errors.
- [x] `git show HEAD:src/environments/environment.ts` points to `https://tybofashion.co.za/api/api`.

---

### Phase 2 — Typography & theme tokens

Lock and adopt the new font pairing and add the missing rhythm tokens.

#### Tasks

- [x] **2.1** Install and wire self-hosted fonts: `@fontsource-variable/inter` (UI) and `@fontsource/instrument-serif` 400 + 400 italic (display). Add their CSS entries to `angular.json` styles before app styles; remove Google Fonts Mulish links and preconnects from `src/index.html`.
- [x] **2.2** Extend `src/tailwind.css`: `--font-sans: "Inter Variable", "Inter", ui-sans-serif, system-ui, sans-serif;` and `--font-display: "Instrument Serif", Georgia, serif;` in `@theme inline`; add `--radius-panel: 16px`, `--radius-hero: 28px`, `--spacing-section: clamp(2.5rem, 5vw, 4rem)` tokens.
- [x] **2.3** Apply Inter globally (body, form controls inherit) and update legacy `src/styles.scss` font variables to Inter; remove all `Mulish` references.
- [x] **2.4** Apply `font-display` (Instrument Serif) deliberately to storefront editorial headings: home hero `h1`, feed/section `h2` headings (`TuiNewIn`, stores rail, featured designer, occasions, trust/sell), and store-profile hero/name + product title are polished in their redesign phases. Keep admin headings in Inter.
- [x] **2.5** Clean `src/index.html`: single `charset`/`viewport`, `theme-color` set to brand `#081830`, title/description kept; no external font requests.
- [x] **2.6** Verify built CSS references the woff2 font assets; computed body font is Inter Variable and hero heading uses Instrument Serif; 26/26 regression clean.

> **Completed**: self-hosted `@fontsource-variable/inter` + `@fontsource/instrument-serif`; Inter Variable is the UI font, Instrument Serif (400) applied to storefront editorial headings; new radius/spacing tokens in `tailwind.css`; Mulish/Google Fonts removed; build emits woff2 assets; 26/26 routes pass with 0 console errors.

#### Exit Criteria

- [x] `grep -ri "mulish\|fonts.googleapis\|fonts.gstatic" src angular.json` returns 0 hits.
- [x] Build emits Inter Variable + Instrument Serif woff2 assets; no font package network requests in built output.
- [x] Computed `font-family` of `body` starts with `Inter Variable`; one verified storefront hero heading uses `Instrument Serif`.
- [x] 26/26 regression routes pass with 0 console errors.

---

### Phase 3 — Duplicate consolidation & naming

One canonical component per concern, with unambiguous class/file names.

#### Tasks

- [ ] **3.1** Rename same-name admin/home components and selectors: `admin/collection` → `AdminCollectionComponent`, `admin/collections` → `AdminCollectionsComponent`; `home/collection` → `StoreCollectionComponent`, `home/collections` → `StoreCollectionsComponent`; update module declarations, routing imports, and any template references.
- [ ] **3.2** Consolidate product cards: `ProductCardComponent` becomes the single store-first card (renders store identity chip when designer data exists, independent store link + product link); migrate `TuiNewInComponent` / `TuiFeaturedDesignerComponent` and delete `TuiProductCardComponent`; keep legacy product payloads working (defensive fields).
- [ ] **3.3** Consolidate quantity steppers: one `QtyComponent` supporting the cart row and product-page variants (inputs/props); migrate `ProductBettaComponent`; delete `MainQtyComponent`.
- [ ] **3.4** Consolidate footers: one footer component with a `variant` input (`site` | `store`) preserving both current layouts/content; delete `StoreFooterComponent`; update 4 store-profile consumers.
- [ ] **3.5** Standardize form primitives: move storefront `home/shared/input` to `src/app/shared/ui/input/` (clear name, e.g. `InputComponent` remain), keep `AdminInputComponent` admin-only, and share `InputErrorComponent`; delete any unused duplicate.
- [ ] **3.6** Rename live `shoping-*` folders/classes to consistent `shopping-*` names (e.g. `PaymentSuccessfulComponent`, `PaymentCallbackComponent`, `ShoppingCancelledComponent`) while keeping public route URLs unchanged; comment the URL-stability rule.
- [ ] **3.7** Build green; grep confirms zero duplicate component class names and zero duplicate selectors across `src/app`.

#### Exit Criteria

- [ ] Exactly one component exists for product card, qty stepper, footer, storefront input, admin input, upload input.
- [ ] Duplicate class/selector-name scan returns 0 collisions.
- [ ] All consuming screens render the same content/behaviour as before (26/26 regression, 0 console errors).
- [ ] PayFast callback URLs still resolve to their components.

---

### Phase 4 — Tailwind completion & legacy CSS removal

Finish the migration: normal-priority utilities, preflight on, zero legacy global SCSS, zero component SCSS.

#### Tasks

- [ ] **4.1** Enable Tailwind preflight in `src/tailwind.css` (`@import "tailwindcss/preflight.css" layer(base);`) and remove `important` from the utilities layer import.
- [ ] **4.2** Convert the last legacy global class usages to Tailwind (`cloud`, `image-raised`, `image-placeholder`, `app-overlay`/`my-modal`, `btn-primary`, `grid-3`, `loading`); verify each screen visually/DOM-level.
- [ ] **4.3** Delete `src/styles.scss` and all six `src/assets/styles/_*.scss` partials; remove `src/styles.scss` from `angular.json`; port any still-required keyframes into `src/tailwind.css` or component markup.
- [ ] **4.4** Convert remaining live component SCSS to Tailwind utility classes and remove `styleUrls` entries; delete all `.scss` under `src/app`. Target: zero `.scss` files under `src/`.
- [ ] **4.5** Remove unused dependencies from `package.json` (`bootstrap`, `@popperjs/core`, `@angular/animations`); keep `ngx-image-compress` (used by admin upload) and `bootstrap-icons` until Phase 5.
- [ ] **4.6** Build + full regression; fix any fallout from preflight (borders, headings margins, images, buttons, form controls).

#### Exit Criteria

- [ ] Built Tailwind utilities contain no `!important` bridge; preflight base rules present in built CSS.
- [ ] `Get-ChildItem src -Recurse -Filter *.scss` returns 0 files; `angular.json` styles = font CSS entries + `bootstrap-icons.css` (until Phase 5) + `src/tailwind.css`.
- [ ] 26/26 regression routes pass with 0 console errors; no broken layouts from preflight (forms, tables, buttons, images checked).

---

### Phase 5 — Icon sweep & bootstrap-icons removal

Replace the icon font with the single `app-icon` system.

#### Tasks

- [ ] **5.1** Extend `ICON_PATHS` with the ~42 missing outline names from audit §7 (snapshot/pin/share/chat/credit-card/building/upload/download/etc.); add brand marks (Facebook, Instagram, TikTok, WhatsApp) as filled paths handled by `AppIconComponent` (stroke for outline map, fill for brand map).
- [ ] **5.2** Replace all 315 live `bi bi-*` occurrences across ~104 templates with `<app-icon name="kebab-name" class="text-[…]">`, using the alias map (e.g. `three-dots-vertical` → `ellipsis-vertical`, `funnel` → `filter`, `house` → `home`, `person` → `user`, `telephone` → `phone`, `image` → `photo`, `heart-fill` → `heart`). Preserve click handlers; icon-only buttons get `type="button"`, `aria-label` and `title`.
- [ ] **5.3** Remove `node_modules/bootstrap-icons/font/bootstrap-icons.css` from `angular.json` and remove `bootstrap-icons` from `package.json`; remove any remaining `bi` / `bi-*` classes.
- [ ] **5.4** Build + regression; verify icons render at intended sizes via font-size utilities.

#### Exit Criteria

- [ ] `grep -rn "bi bi-\|bootstrap-icons" src angular.json package.json` returns 0 hits (excluding lockfile churn only for package removal).
- [ ] Every `<app-icon>` name resolves to an entry in `ICON_PATHS` or the brand map; build has no unknown-icon warnings.
- [ ] 26/26 regression routes pass with 0 console errors.

---

### Phase 6 — Regression, docs & handoff

Close the sprint with evidence.

#### Tasks

- [ ] **6.1** Run the full 26-route regression (12 admin + 14 storefront) + production build (`npx ng build`); record results.
- [ ] **6.2** Verify super-admin routes still render untouched; note super-admin refinement as next-sprint candidate (background/colour/layout, working `SuperNav` routes, user stubs).
- [ ] **6.3** Update `docs/component-audit.md` with completed status per section and `docs/storefront-redesign.md` progress notes; tick this sprint's tasks.
- [ ] **6.4** Commit each phase separately and push; confirm tree clean with `environment.ts` at production API.

#### Exit Criteria

- [ ] All prior phase exit criteria satisfied.
- [ ] Production build exits 0; docs updated; `git status` clean.

---

## Execution Order

```
Phase 1 ──> Dead-code removal & route retirement
    │
    ▼
Phase 2 ──> Typography & theme tokens
    │
    ▼
Phase 3 ──> Duplicate consolidation & naming
    │
    ▼
Phase 4 ──> Tailwind completion & legacy CSS removal
    │
    ▼
Phase 5 ──> Icon sweep & bootstrap-icons removal
    │
    ▼
Phase 6 ──> Regression, docs & handoff
```

Each phase must satisfy its **Exit Criteria** before the next phase begins. Commit per phase.

---

## Target File Structure

```
src/
├── index.html                      # cleaned meta, no Google font tags
├── tailwind.css                    # single theme entry: preflight + theme + normal utilities + font tokens
├── environments/
│   └── environment.ts              # production API URL committed
├── app/
│   ├── shared/
│   │   ├── components/app-icon/    # outline + brand maps
│   │   └── ui/                     # shared primitives (input, etc.)
│   ├── admin/                      # live admin + super-admin kept; dead legacy removed
│   └── home/                       # live storefront; duplicates consolidated; shopping-* renamed
sprints/
└── 6-component-cleanup-typography-and-tailwind.md
```

No `.scss` files remain under `src/` after Phase 4.

---

## Out of Scope

- **Super-admin refinement** — kept intact (routes + components + current styles); background/colour/layout redesign, working `SuperNav` links, and super-users/super-user stubs are a later sprint.
- **Storefront screen redesign polish** — store profile hero/content polish, product/collection page polish, home feed refinements continue separately per `docs/storefront-redesign.md`.
- **Palette overhaul / dark mode / redesigned colour system** — brand navy/yellow tokens stay; only type + radius/spacing token groundwork lands.
- **Backend work** — payments open items, API changes, migrations untouched.
- **Architecture migration** — NgModules → standalone app bootstrap, Karma → Vitest, generated spec cleanup beyond deleted components.
- **New features** — no new screens, routes, or capabilities beyond cleanup/consolidation.

---

## Future Modules (Reserved)

- **Super-admin refinement**: background/colour pass, working nav destinations (`/super/admin/products`, `orders`, `payments`, `reports`, `settings`, `logout` currently undefined), build or retire `super-users`/`super-user` stubs.
- **Storefront polish continuation**: store profile polish (`my-shop-betta`), product/collection polish, store-first card rollout on remaining surfaces, home feed refinement.
- **Design modernization pass**: background and colour refresh, expanded radius/spacing application, optional dark editorial treatment.
- **Test modernization**: replace boilerplate Karma specs with meaningful tests (Vitest candidate).

---

## Definition of Done

The sprint is complete when:

- [ ] All 6 phases are complete and every phase exit criterion is checked.
- [ ] Dead code deleted (59 components + invoice/playground/chat-card + orphan files); super-admin untouched.
- [ ] Inter Variable + Instrument Serif are self-hosted and applied (UI vs editorial display); no Mulish/Google Fonts references.
- [ ] Duplicate components consolidated; zero duplicate class/selector collisions.
- [ ] Tailwind preflight is active; utilities no longer use `!important`; no `.scss` files remain under `src/`; unused deps removed.
- [ ] Zero `bi bi-*` usage; `bootstrap-icons` removed from build and package.json; every icon renders via `app-icon`.
- [ ] Development and production builds exit 0; 26/26 regression routes pass with 0 console errors.
- [ ] `environment.ts` committed with the production API URL; docs and sprint checkboxes updated; commits pushed per phase.
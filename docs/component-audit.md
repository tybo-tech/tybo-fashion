# Component audit & cleanup plan

Date: 2026-12-24 · Status: analysis only (no code changed in this pass)

## Method

- Inventoried every `@Component` under `src/app` (232).
- Parsed the real routes in `app-routing`, `home-routing`, `admin-routing` and `playground.module` (comments stripped), resolving each imported class to its component file.
- Built a selector-usage graph from every external and inline template, then walked it from the route/bootstrap roots.
- Checked programmatic/lazy creation and, for every retirement candidate, searched live templates and TS for inbound links.
- Deduplicated by file path (admin and home contain same-named classes such as `CollectionComponent`).

## 1. Snapshot

| Metric | Value |
|---|---|
| Components total | **232** |
| Effective live components | **172** |
| Dead components (not reachable, no inbound refs) | **58** |
| Effective dead duplicate (`admin/upload-input`) | **1** |
| Pending icon system (`app-icon`) | **1** (deliberately unused until the icon sweep) |
| Dead-code footprint | **59 components · 216 files · ~5,074 lines** (177 `.ts/.html/.spec.ts` + 39 `.scss`) |
| Routes parsed | 76 route records / 61 routed root components |
| Templates still using Bootstrap Icons (`bi bi-*`) | **315 occurrences in 104 files**, 99 distinct names (live only) |
| `app-icon` paths defined / used | 42 / 0 |
| Component SCSS files | 58 → 18 on live components, 39 dead, 1 orphan (`src/app/shared/list-row.scss`) |
| Generated spec files | 204 (all default `should create` boilerplate, ~122 KB) |

Live split: **admin 75**, **home 88**, shell/shared **9** (app, shared ×4, loading, not-found, playground ×2). `app-icon` 1 pending.

## 2. Unreachable components — deletion candidates (59)

Reachability includes transitive template use: several of these are referenced only by other dead components (e.g. `ProductDetailsComponent` pulls in five dead children), so they go together.

### Admin (12)
| Component | Folder in `src/app/admin/` |
|---|---|
| `AdminQtyComponent` | `admin-qty` |
| `BackComponent` | `back` |
| `CheckboxComponent` | `checkbox` |
| `ProductCategorySelectorComponent` | `product-category-selector` |
| `ProductFormComponent` | `product-form` |
| `ProductVariationSelectorComponent` | `product-variation-selector` |
| `ProductsComponent` (legacy list) | `products` |
| `SettingsComponent` (legacy) | `settings` |
| `StringOptionPickerComponent` | `string-option-picker` |
| `TagsComponent` | `tags` |
| `UserShiftsComponent` | `user-shifts` |
| `UploadInputComponent` (effective dead duplicate) | `upload-input` — not routed, no admin template uses `<app-upload-input>`; `ShowBankingDetailsComponent` resolves the home copy |

### Home / storefront (46)
`about-shop` (AboutShop), `bread` (Bread), `cards-carousel` (CardsCarousel), `collection-banner` (CollectionBanner), `collection-card` (CollectionCard), `collection-items` (CollectionItems), `custom-product-note` (CustomProductNote), `customer-job-details` (CustomerJobDetails), `delivery-method` (DeliveryMethod), `forgot-password-modal` (ForgotPasswordModal), `home-shared/nav` (Nav), `home-shared/nav/logo` (Logo), `image-slider` (ImageSlider), `join-us-cta` (JoinUsCta), `list-icon-home` (ListIconHome), `list-job-items` (ListJobItems), `login-modal` (LoginModal), `my-shop-content` (MyShopContent), `my-shop` (MyShop), `new-in` (NewIn), `phone-nav` (PhoneNav), `phone-top-bar` (PhoneTopBar), `product-bread` (ProductBread), `product-description` (ProductDescription), `product-details` (ProductDetails), `product-images` (ProductImages), `product-measurements` (ProductMeasurements), `product-related` (ProductRelated), `product-slider` (ProductSlider), `radio` (Radio), `select-size` (SelectSize), `shipping-info` (ShippingInfo), `shop-contact` (ShopContact), `shop-cta` (ShopCta), `shop-featured` (ShopFeatured), `shop-nav` (ShopNav), `shop-placeholder` (ShopPlaceholder), `shop-stat` (ShopStat), `shop-v2/product-variation-options` (ProductVariationOptions), `shop-v2/quick-from` (QuickFrom), `sign-up-modal` (SignUpModal), `testimonials` (Testimonials), `top-collections` (TopCollections), `v.2025/navigation` (Navigation), `verify-email` (VerifyEmail), `view-user-contact` (ViewUserContact).

### Other (1)
- `type-fashion-nav/type-fashion-nav.component.ts` (TypeFashionNav)

Notes:
- `AppIconComponent` (`shared/components/app-icon`) is also graph-unreachable but is **kept** — it is the replacement icon system.
- `QuickFromComponent` is dead but still imported (unused) in the live `home/shop-v2/category-card/category-card.component.ts` — remove that dangling import during deletion.
- Deleting the dead set first removes 60 dead `bi` usages (38 distinct icons) before the icon sweep.

## 3. Live navigation map (already consolidated)

| Nav | File | Used by |
|---|---|---|
| `TuiNavComponent` | `home/t-ui/tui-nav` | 17 storefront routes (home, store profile, product, collections, shops, auth, occasions, gallery, sell) |
| `ProfileNavComponent` | `home/profile-nav` | nested inside `TuiNavComponent` |
| `CheckoutNavComponent` | `home/checkout-nav` | cart, checkout, payments, order-successful |
| `SuperNavComponent` | `home/super-nav` | `SuperDashboardComponent` only (contains links to routes that do not exist — see §5) |
| Admin layout | `admin/layout/admin-{sidebar,topbar,offcanvas-nav,bottom-nav,nav-list,toast,confirm-modal}` | `AdminComponent` (shared active-state logic in `admin/admin/nav-routes.ts`) |

All legacy navigation bars are dead and land in §2: `Nav`, `Logo`, `PhoneNav`, `PhoneTopBar`, `ShopNav`, `Navigation` (`v.2025`), `TypeFashionNav`.

## 4. Duplicates & naming collisions (live)

### 4.1 Overlapping components

| Concern | Components | Used by | Recommendation |
|---|---|---|---|
| Product card | `ProductCardComponent` (`home/product-card`, no store link) vs `TuiProductCardComponent` (`home/tui-product-card`, store chip + `/product` link) | ProductCard: product page, collection, products list, featured section, favourites · TuiProductCard: home feed sections | Consolidate into one canonical store-first card (the design in `tui-product-card`) and retire the duplicate selector |
| Quantity stepper | `QtyComponent` (`home/qty`) vs `MainQtyComponent` (`home/main-qty`) | cart page + cart summary vs product page | Merge into one stepper |
| Footer | `FooterComponent` (`home/footer`) vs `StoreFooterComponent` (`home/shop-v2/store-footer`) | 7 general storefront pages vs 4 store-profile pages | Keep two only if the visual split is intentional; otherwise one footer with variant input |
| Text input | `InputComponent` (`home/shared/input`, 98-line template) vs `AdminInputComponent` (`admin/admin-input`, 143-line template) + `InputErrorComponent` | profile/modal forms vs admin forms | Admin/storefront split is reasonable; move `home/shared/input` to a clear path (`ui/` or `shared/`) and share the error primitive |
| Upload input | `home/upload-input` (live) vs `admin/upload-input` (dead) | `ShowBankingDetailsComponent` | Delete admin copy (§2) |

### 4.2 Same class + selector declared twice

| Class / selector | Files | Note |
|---|---|---|
| `CollectionComponent` / `app-collection` | `admin/collection`, `home/collection` | Both live in separate modules; rename to `AdminCollectionComponent` / `StoreCollectionComponent` |
| `CollectionsComponent` / `app-collections` | `admin/collections`, `home/collections` | Both live; rename likewise |
| `UploadInputComponent` / `app-upload-input` | `admin/upload-input`, `home/upload-input` | Delete the admin copy |

### 4.3 Naming / structure smells

- Double-named folders: `admin/admin/admin.component.ts`, `home/home/home.component.ts` (storefront shell + toast host).
- Newer storefront components live under `home/shop-v2` and `home/t-ui`, while legacy ones use bare names — mix of generations in one `HomeModule` declaring ~160 components.
- Misspellings in live paths: `home/shoping-successful`, `home/shoping-callback`, `home/shoping-cancelled` (and routes `home/shoping-*`). Rename folders/classes, but **keep the PayFast callback route URLs working** (add redirects if the URLs are ever renamed, since the provider may call them).
- Dead misspellings disappear with deletion: `socail-settings`, `testimaonails-settings`.
- `UploadInput`/`Input`/`InputError` scattered between `admin/`, `home/` and `home/shared/`; a `shared/ui/` home for form primitives would be cleaner.

## 5. Routes & stub screens

| Route | Component | State | Inbound links from live UI | Recommendation |
|---|---|---|---|---|
| `/store/admin/invoice/:id` | `InvoiceComponent` | `<p>invoice works!</p>` stub | none | Retire route + component |
| `/super/admin/users`, `/super/admin/user/:id` | `SuperUsersComponent`, `SuperUserComponent` | "This screen is not built yet." stub | none outside super tree | Retire stubs + routes; trim `SuperNav` |
| `/super/admin` (`companies`, `company/:id`, `clean-up-images`) | Super* components | Built, isolated | none outside super tree | Keep only if super-admin is a real near-term surface; `SuperNav` links to **undefined** routes (`products`, `orders`, `payments`, `reports`, `settings`, `logout`) |
| `/playground`, `/playground/chat-ui`, `/playground/dashboard` | lazy `PlaygroundModule` | Demo chat UI + dashboard | none (only self-links) | Retire route + module (as planned in `docs/storefront-redesign.md`) |
| Legacy admin redirects `job/:id` → `jobs/...` | — | redirects | — | Keep |

Route-order note: in `home-routing.module.ts` the catch-all `:id` (store profile) sits above `home/checkout`, `home/collections`, etc. It works only because `:id` has no children. Move `:id` below the static routes and set `pathMatch: 'full'` before the store-profile polish.

## 6. Styles, Tailwind follow-through & dependencies

- Bootstrap CSS/JS is gone from the build (`7c34b76`), but the migration cleanup is unfinished:
  - `src/tailwind.css` still imports `tailwindcss/utilities.css` with `important` and omits preflight (comment says "remove once Bootstrap's CSS is gone"). Next styling step: enable preflight + drop `important`, then fix fallout (legacy globals and remaining `!important` rules in `styles.scss` / component SCSS).
  - `src/styles.scss` (164 lines) and 6 partials (798 lines: `_boot` 85, `_keyframes` 389, `_layout` 54, `_overlay` 151, `_scroller` 33, `_utils` 86) are still loaded from `angular.json`. Most legacy globals are already unused; only ~8 are still referenced by live templates: `cloud` (2 files), `image-raised` (image-grid), `image-placeholder` (profile-job-item), `app-overlay` + `my-modal` (home-measurements), `btn-primary` (see-more), `grid-3` (admin-products + playground), `loading` (loading component). Convert those → delete `styles.scss` + partials.
  - Component SCSS still on 18 live components: `app.component`, `admin/invoice`*, `home/home-measurements`, `home/mobile-back`, `home/modal-header-home`, `home/occasions`, `home/profile-job-item`, `home/see-more`, `home/shared/input`, `home/shoping-successful/payfast-callback`, `home/super-dashboard`, `home/toggle-button`, `home/upload-input`, `loading/loading`, `not-found/not-found`, `playground/chat-ui`*, `playground/dashboard`*, `shared/chat-card` (* = retire candidates). 39 scss belong to dead components; 1 orphan: `src/app/shared/list-row.scss`.
- `angular.json` still loads `node_modules/bootstrap-icons/font/bootstrap-icons.css` (remove after the icon sweep).
- Unused dependencies (0 source hits): `bootstrap`, `bootstrap-icons`, `@popperjs/core`, `@angular/animations`. `ngx-image-compress` is used by `admin/upload/ImageResizerService.ts` → keep.
- Non-component orphans (no imports anywhere): `src/constants/cats.backup.ts` (442 lines), `src/services/order.service.ts` (115), `src/models/shipping.model.ts` (81), `src/services/product-variation.service.ts` (76), `src/services/chip.add.service.ts` (28), `src/services/variation-option.service.ts` (18), `src/services/job.helper.ts` (1).
- `src/index.html` cleanup: `theme-color` is still Bootstrap blue `#1976d2`, duplicate `charset`/`viewport`, canonical `tybofashion.com` vs live `.co.za`, `og:url` placeholder `page-url`. Only Mulish is loaded (Google Fonts).
- Tests: 204 `.spec.ts` are generated boilerplate; dead deletion removes 58; the rest give little assurance (Karma runner).

## 7. Icon sweep sizing

`app-icon` (`src/app/shared/components/app-icon/app-icon.ts`) defines 42 paths and has 0 template usages.

- **315** `bi bi-*` occurrences in **104** live templates; **99** distinct icon names (after deleting dead components, which remove 60 more occurrences / 38 names).
- Breakdown of the 99 live names:
  - **22** already exist in `ICON_PATHS` verbatim (e.g. `arrow-left`, `calendar`, `check`, `chevron-*`, `heart`, `pencil`, `search`, `share`, `trash`, `x`).
  - **35** map via rename (Bootstrap name → semantic name): e.g. `three-dots-vertical` → `ellipsis-vertical`, `funnel` → `filter`, `house` → `home`, `heart-fill` → `heart`, `pen` → `pencil`, `person`/`person-fill` → `user`, `people` → `users`, `telephone` → `phone`, `image` → `photo`, `lock-fill` → `lock-closed`, `info-fill` → `information-circle`, `check-lg`/`check2` → `check`, `calendar-check`/`calendar-event` → `calendar`, `arrow-clockwise`/`arrow-repeat` → `arrow-path`, `x-lg`/`x-circle` → `x`, `plus-lg`/`plus-circle` → `plus`, `dash` → `minus`.
  - **42** need new paths: `arrow-up-right-circle-fill`, `bag`, `box`, `box-seam`, `briefcase-fill`, `building`, `camera`, `chat`, `chat-dots`, `chat-left-text`, `cloud-upload`, `credit-card`, `download`, `facebook`, `file-earmark-check`, `files`, `folder2-open`, `geo-alt`, `graph-up-arrow`, `grid-1x2`, `instagram`, `kanban`, `lightbulb`, `lightning-charge`, `list`, `person-circle`, `person-lines-fill`, `person-plus`, `person-plus-fill`, `person-x`, `pin-angle`, `pin-angle-fill`, `question-circle`, `quote`, `rulers`, `shield-check`, `shop`, `stars`, `tiktok`, `tools`, `upload`, `whatsapp`.
    - `facebook`, `instagram`, `tiktok`, `whatsapp` are brand marks — they are filled logos, not outline shapes; decide whether to add filled brand icons to the SVG system or keep them as dedicated brand SVGs.
- Suggested order: dead-code deletion first (smaller sweep), then add missing paths, sweep screen by screen while polishing, finally remove `bootstrap-icons` from `angular.json` and `package.json`.

## 8. Design reference: mockups.tybo.co.za

Inspected the live site's compiled CSS (Vite build):

| Aspect | mockups.tybo.co.za |
|---|---|
| UI font | **Inter Variable** (100–900, variable woff2) |
| Display font | **Instrument Serif** 400 + italic (editorial serif) |
| Surfaces | `--bg:#0c0c0d`, `--bg-soft:#121214`, `--panel:#141416`, `--panel-2:#1a1a1d` |
| Lines | `--line:#ffffff14`, `--line-strong:#ffffff29` |
| Text | `--text:#f2efe8`, `--text-dim:#a4a19a`, `--text-faint:#706e68` |
| Accent | `--accent:#d7f25a` (lime), `--accent-ink:#15170a` |
| Radius | `--radius-lg:28px`, `--radius-md:16px`, `--radius-sm:10px` |
| Rhythm | gaps 7/8/12/14/16/18 px, padding 7–28 px, fluid `clamp(30px, 4vw, 48px)` |

This is a dark, lime-accented product site — the transferable value for Tybo Fashion is the **craft standard**, not the palette: a deliberate two-font pair (neutral sans UI + editorial serif display), a compact radius scale, a consistent spacing rhythm, and token discipline via CSS variables. Tybo Fashion today: Mulish only, brand navy `#081830` + yellow `#e6b505`, radius 10/6, fluid display/hero/h2/h3 added in `src/tailwind.css`.

Suggested direction (needs sign-off):
1. Adopt **Inter Variable** for UI and **Instrument Serif** for display headings/accents (fashion editorial feel, pairs well with the existing navy/yellow), replacing the single Mulish family. Requires a font-loading decision (Google Fonts link or self-hosted woff2).
2. Add a radius + spacing scale to `@theme inline` (e.g. card/panel/control radii, section rhythm) so screens stop using one-off pixel values.
3. Keep the brand navy/yellow light theme; optionally explore a dark editorial treatment for the home hero / store-profile hero only.

## 9. Proposed cleanup sequence

| Phase | Work | Impact |
|---|---|---|
| **0** | This audit | — |
| **A** | Delete 59 dead components + their 59 specs, 39 dead scss, orphan `shared/list-row.scss`, 7 orphan non-component files; remove declarations/imports from `HomeModule`/`AdminModule`; remove dangling `QuickFrom` import | **216 files / ~5.1k lines** for the dead components, plus 8 more orphan files — no behaviour change (verify build + all routes) |
| **B** | Rename same-name admin/home `Collection(s)` components; consolidate product card, qty stepper, footer, inputs; fix live folder misspellings (`shoping-*` folder/class names, keep PayFast route URLs stable) | One canonical component per concern |
| **C** | Retire `/store/admin/invoice/:id`, super-user stubs, `/playground`; trim dead `SuperNav` links; reorder `:id` route last | Remove stub screens |
| **D** | Enable Tailwind preflight, drop `important` from utilities, convert last ~8 legacy global class usages, delete `styles.scss` + 6 partials, drop unused package deps, clean `index.html` meta; keep converting component SCSS to Tailwind as screens are polished | Finish the Tailwind migration properly |
| **E** | Icon sweep: add missing paths (+ brand handling), replace 315 `bi` usages in 104 templates, remove `bootstrap-icons` from `angular.json` + `package.json` | One icon system |
| **F** | Design modernization using the reference standard + continue `docs/storefront-redesign.md` (product/collection polish, store profile, home feed refinement) | Modern look & feel |

Each phase ends with `ng build` and the 26-route regression (12 admin + 14 storefront, 0 console errors).

## 10. Decisions needed before Phase A

1. **Approve dead-code deletion** (59 components, 216 files, ~5.1k lines) — purely unreachable; behaviour-preserving.
2. **Super-admin & playground**: retire `/playground` and the super-user stubs and trim `SuperNav` to defined routes? Or keep super-admin isolated as-is?
3. **Duplicates**: consolidate product cards / qty / footer / inputs into single components (and when — during Phase B or together with the product-page polish)?
4. **Typography direction**: adopt Inter Variable + Instrument Serif (and self-host vs Google Fonts) or stay on Mulish for now?
5. **Tailwind completion**: enable preflight + drop `!important` in Phase D (expect visual fallout to fix screen by screen) — confirm sequencing.
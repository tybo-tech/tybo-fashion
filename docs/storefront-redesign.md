# Storefront redesign - architecture and plan

Status: analysis. No behaviour changes yet.

## Two entry surfaces

The platform is multi-designer, so every visitor arrives through one of two doors:

| Surface | Route | Job |
|---|---|---|
| **Platform home** | `/` | Discover designers and their work. A feed, not a social network. |
| **Store profile** | `/:slug` | One designer's shop. Shared links land here, so it must stand alone and keep today's feel - polished. |

Every screen below is judged by which door it serves.

## Platform home: a designer feed, not social media

The current home is an editorial marketing page. The vision is a **feed of what designers are creating**, without social features (no likes, comments or followers on the feed itself):

- **Hero** - short, one headline, one CTA (shop / explore designers). Keep it as the signature moment but compress it.
- **Designer feed** - the core. Mixed product cards from many stores, each carrying the store identity (logo, name, city) so a profile is one tap away. Group by recency ("Just dropped", "New this week").
- **Store spotlight rail** - active stores as profile cards (company/active.php).
- **Occasions rail** - keep, it is a strong discovery axis.
- **Trust strip + Sell CTA + footer** - keep.
- Data already exists: `products/home-feed.php` (`HomeFeed` model), `company/active.php`, `other_info` occasions.

Every card links to both `product/:id` and `/:slug`. Sharing a store link never routes through the home feed.

## Store profile: polish, don't rebuild

`my-shop-betta` keeps its structure - hero, pinned items, new arrivals, categories, slides, work gallery, intro, testimonials, store footer - and gets visual polish. It is the page a shared link opens, so it must look complete on its own (no dependency on the platform home).

## Screen triage

| Decision | Screens |
|---|---|
| **Keep + polish** | `home`, `my-shop-betta`, `product-betta`, `collections`, `collection`, `collection-items`, `products-betta`, `shops`, `occasion(s)`, `gallery-show-case-list`, `gallery-details`, `cart-page`, `checkout`, `payments`, `order-successful`, `sign-in`, `signup`, `forgot/reset-password`, `my-profile` + profile modals, `favourite`, `sell`, super-admin, `not-found` |
| **Redesign** | Home feed, store profile hero, product page gallery/details |
| **Retire** | Legacy `product-details`, `my-shop`, `my-shop-content`, `product-measurements`, `index/landing`, legacy register, duplicate login/sign-up modals, `invoice` stub, `super-users`/`super-user` stubs, `playground` |

Retiring means removing the route and the component in one change, after confirming nothing links to it.

## Icons

One system only: `app-icon` (inline SVG, `ICON_PATHS` map, semantic kebab-case names, `1em` sizing, `currentColor`).

- Bootstrap Icons is the only remaining icon font. Replace `bi bi-*` usages screen by screen with `<app-icon name="...">`.
- Remove `bootstrap-icons` from `angular.json` and `package.json` when zero usages remain.
- Never introduce another icon font.

## Phases

1. Foundation - theme type scale, `app-icon`, this triage (now)
2. Home feed redesign
3. Store profile polish
4. Product / collection polish
5. Retire the legacy screens
6. Icon sweep, then drop bootstrap-icons

## Success criteria

- Two distinct experiences, both complete on their own.
- A shared store link always opens a polished store page.
- Home reads as a designer feed with store identity on every card.
- Zero `bi bi-*` markup and no icon-font dependency at the end.
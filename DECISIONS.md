# DECISIONS.md

Why things are the way they are. Append new entries at the bottom; never rewrite history, supersede it.
Status: `accepted` | `proposed` (needs client/owner confirmation) | `superseded by D-xxx`.

| ID | Decision | Status |
|----|----------|--------|
| D-001 | Keep FleetCart (modular Laravel monolith). No rewrite and no SPA. | accepted |
| D-002 | Cosmetics data model: extend, don't fork (attributes + variations + new product columns). | proposed |
| D-003 | Storefront stays Blade + Alpine.js + SCSS; perfectobd.com is matched visually, not technically. | accepted |
| D-004 | Licence: the inherited FleetCart copy is a nulled build. Buy a licence before client delivery. | accepted (action pending) |
| D-005 | Repo hygiene: secrets, DB dumps, zips, uploads and build output are never committed. | accepted |
| D-006 | Payments for launch: COD + bKash (manual TrxID, already built). Nagad/SSLCommerz later. | proposed |
| D-007 | Bangla + English from day one; Bangla is the secondary locale. | proposed |
| D-008 | Harness follows the Mohibul Alam workshop pack (CLAUDE.md router, docs/, feature_list.json, progress file, init.sh, hooks, reviewer). | accepted |

---

## D-001 Keep FleetCart
**Context:** the client needs a store like perfectobd.com (catalogue, shades, flash deals, reviews, bKash/COD, BD addresses). FleetCart already ships ~40 modules covering products, variations, attributes, brands, flash sale, coupons, reviews, blog, wishlist, compare, PWA, multi-currency, and the previous project already added BD districts/thanas, bKash and Dhaka shipping.
**Decision:** build on top of it; add new modules (`Appointment`, `Loyalty`, `ProductQa`, `OrderTracking`) and extend existing ones through migrations/views.
**Consequences:** upgrades from upstream are not possible cheaply anyway (the licence is nulled, see D-004). We accept being a long-lived fork; keep custom code in clearly named files so diffs stay small.

## D-002 Cosmetics data model (proposed)
- **Shades / sizes** -> existing `Variation` (types `text`, `color`, `image`). Shade = `color` or `image` swatch; size/volume = `text`. Shoes use `text` for size and `color` for colour.
- **Skin type, skin concern, finish, concern, gender, country** -> existing `Attribute` sets with `is_filterable = true` (already drives sidebar filters).
- **Ingredients, how to use, benefits** -> new **translatable** columns on `product_translations` (so Bangla/English both work) and new tabs on the product page.
- **Country of origin, barcode (EAN), expiry/batch note, unit label (e.g. "100ml")** -> new non-translatable columns on `products` (`country_of_origin`, `barcode`, `unit_label`, `expiry_note`).
- **Brand tagline + banner** -> new `brand_translations.tagline`.
**Why:** zero new top-level concepts, so admin screens, search, filters and import keep working.
**Open:** client confirms the final attribute list (`docs/Functional_Requirements.md`, FR-2).

## D-003 Storefront tech
perfectobd.com is a JS-heavy SPA. We do not copy that. Reproduce layout, tokens and behaviours with Blade partials, Alpine components and SCSS in `modules/Storefront`. Reason: SEO and speed on cheap cPanel hosting, and the whole team already knows this stack.

## D-004 Licence
`app/License.php` returns `valid() = true` and `shouldCreateLicense() = false` (early `return`), and the repo contains `Downloaded-from-NULLEB.COM.html`. FleetCart is a paid Envato item (ID in `app/FleetCart.php`). Delivering a nulled build to a paying client is a legal and security risk. **Action:** purchase a licence for this client; keep the patch out of any delivered build once licensed. Details in `docs/Risks.md`.

## D-005 Repo hygiene
Excluded from git: `.env*` (except examples), `*.sql`, `*.zip`, `storage/app/public/*` (1.6 GB of uploads), `public/build*`, `public/storage`, `error_log`, `vendor/`, `node_modules/`, `Downloaded-from-NULLEB.COM.html`. The DB must be reproducible from the installer or a private dump shared out of band.

## D-006 Payments (proposed)
Launch with COD and the existing manual bKash flow (customer pays, enters TrxID, admin verifies). Add Nagad and an aggregator (SSLCommerz) after launch. Needs client input on merchant accounts.

## D-007 Languages (proposed)
Perfecto content mixes Bangla and English (product descriptions, FAQs, reviews). FleetCart supports locales via `mcamara/laravel-localization` and translatable models; enable `bn` and make every new string translatable.

## D-008 Harness
See `docs/Workflow.md`. Hooks block destructive commands and edits to protected paths; `scripts/verify.sh` is the single verification entry point.

## D-009 Bangla font (F19)
Added `@fontsource/noto-sans-bengali` (OFL licence, self-hosted, no network calls at runtime, Bengali subset only downloaded when a page uses Bengali glyphs) so Bangla renders even on devices without a Bangla system font. The font stack is `<display font>, "Noto Sans Bengali", sans-serif`.

## D-010 Shopping assistant (F21)
No new package: the Claude Messages API is called with Laravel's HTTP client, only when `ASSISTANT_ENABLED=true` and a key is set. Without a key the assistant is catalogue search only. Prompt context is limited to store facts, matched products and FAQs; the key lives in the environment, never in the repo.

## D-011 Real catalogue import
The catalogue lives as data (`database/catalogue/catalogue.json` + images) and is loaded by an idempotent artisan command (`beauty-basket:catalogue`) instead of a migration or the admin UI, so the same content can be loaded locally and in production and re-run safely. Products are matched by slug; admin edits to price, text and images on existing rows are overwritten on re-run except category logos, SEO text and the slider, which are only filled when empty. Demo content is soft-deleted, never hard-deleted. Prices that were not on the shop's own posters are marked `price_confirmed: false` as estimates.

## D-012 Footwear catalogue, multi-variation import and auto menu
Shoes live in their own file (`database/catalogue/footwear.json`); the import merges every `database/catalogue/*.json` (catalogue.json first) so category positions stay stable. A product spec may list several `variations`; the importer creates one variant per combination (FleetCart's own `uids` format: value uids sorted and joined with "."), and gives a colour's variants that colour's photo. Cards for Colour x Size products count colours ("5 Colours") instead of every combination. The header menu is generated from the categories only when no menu is configured, so an admin-built menu is never touched. Designs showing another brand's logo are not imported.

## D-013 Site name: Sharik's Vogue (replaced by D-019)
The owner chose "Sharik's Vogue" for the whole store, cosmetics included. The logo is the owner's own SV emblem (from the shop's logo post) next to a rose-gold wordmark that is readable on both the light and dark header, so the dark-mode colour inversion was removed. The favicon is a plain "SV" because the emblem is unreadable at 16px. Emails keep the name as white text: their header is a solid pink bar. The pink theme colour is unchanged. The repo, artisan command and database names stay `beauty-basket` because customers never see them.

## D-014 POS orders use their own service
Orders entered by staff do not go through the website checkout: that one is built on the visitor's session cart, so an admin's own cart would get mixed in. `PosOrderService` reads prices from the catalogue, locks the rows and refuses to sell more than the tracked stock. The orders share the `orders` table, so status changes, invoices, reports and stock returns on cancellation work unchanged.

## D-015 Meta Pixel sends product data only
The pixel (`Modules\Storefront\MetaPixel`, settings key `meta_pixel_id`) reports product IDs, quantities and prices, never a customer's name, phone, email or address. Meta's automatic collection (`autoConfig`) is off, and the pixel is not loaded on password reset, account and order tracking pages, nor on the page opened straight from a reset link, because the pixel also reports page addresses. "Decline" in the cookie bar turns it off for that visitor. POS orders are not reported.

## D-016 Steadfast through its HTTP API, booked by hand
The official package needs Laravel 12, so `SteadfastCourier` calls the API directly. Every booking is a real parcel, so staff check the details and press send; nothing is booked automatically or retried. The invoice is `SV-<order id>`, which Steadfast refuses to book twice. A delivered parcel completes the order; a cancelled one only shows its status, because cancelling the order would return the stock before the parcel is back. Keys are entered in the admin settings, never in the repo.

## D-017 Categories list what is below them
With two shops above the old main categories, products would have needed a link to every level. Instead a category page, the search box, the counts and the breadcrumb work out the levels from the tree (`Category::idsWithin()`, `Category::ancestorIds()`). A product only needs its own category, and moving a category in the admin moves its products with it.

## D-018 Old domains redirect in the app, page views only
The storefront calls its own API on `APP_URL`, so a second domain cannot serve the shop itself. `RedirectToMainDomain` sends GET requests from the hosts in `APP_REDIRECT_HOSTS` to the same page on `APP_URL`, keeping ad parameters such as `fbclid`. It is not done in Traefik, because a redirected POST loses its body and the courier webhook would stop on the old address.

## D-019 Site name: Beauty Basket
With the move to beautybasket-bd.com the owner renamed the store to "Beauty Basket" (2026-12-30). Sharik's Vogue stays as the shoe brand and as the root category for footwear. Logo and favicon use the basket of the Beauty Basket home slide and the upright Bodoni Moda lettering of the Sharik's Vogue slide (the client did not like the first, italic version); source: `../catalogue-import/build_site_logo.mjs`, previous files in `../catalogue-import/old-site-logo/`. `beauty-basket:brand` sets the name and logo on every deploy, so change them there, not in the admin.

## D-020 One service for stock, and profit from the price paid at the time
`Modules\Product\Services\Stock` is the only place that takes, returns or enters stock, and it writes each change to `stock_movements`. An order gets back what its own movements took, so cancelling twice, or cancelling an order from before the stock was tracked, adds nothing. It uses the query builder, because saving a `Product` model inside a request replaces the product's categories with what the request holds. Each order line keeps the buying price of that day (`unit_cost`); new goods at another price give a weighted average. Profit = completed orders by order date, after discounts, minus buying cost. Delivery and running costs (ads, rent, packaging) are left out, and sold pieces without a buying price are reported separately instead of counting as pure profit. `cost_price` and `unit_cost` are hidden on the models, because the storefront prints products as JSON.

# Gap Analysis: what to update

Compares **the codebase today** (FleetCart 4.5.3 + RAAHAAN customisations) with **perfectobd.com** and the client's needs (cosmetics + shoes). Evidence column says how the "today" claim was established. "Verify" means inferred from file names and must be confirmed when the feature is picked up.

Effort: **S** < 0.5 day, **M** 1-2 days, **L** 3-5 days, **XL** > 1 week.

## 1. Already there (reuse, reskin only)
| Capability | Where | Evidence |
|-----------|-------|----------|
| Products, categories, brands, tags, SEO meta | Product, Category, Brand, Tag, Meta | modules dir; 116 products, 8 categories, 4 brands in local DB |
| Variations (text / **color** / **image** swatches) | `Variation::TYPES = ['text','color','image']` | `modules/Variation/Entities/Variation.php:22` |
| Filterable attributes | `attributes.is_filterable`; sidebar renders them | `Attribute` migration; `products/index/filter.blade.php` |
| Flash sale (one active campaign) | FlashSale, home setting `storefront_active_flash_sale_campaign` | home view; `FlashSale/Routes` has admin only |
| Coupons, tax, currency (BDT), wishlist, compare, reviews, blog, newsletter, pages, menus, sliders | respective modules | modules.json |
| Home sections with admin toggles | `storefront_*_enabled` settings | `home/index.blade.php` |
| BD districts/thanas (64 + thanas), inside/outside Dhaka shipping, shop pickup | `bd_districts`, `ShippingServiceProvider` | local DB; migration files |
| COD + manual bKash TrxID | `Payment/Gateways/COD.php`, `Bkash.php` | files |
| PWA | `silviolleite/laravelpwa`, `public/pwa`, `serviceworker.js` | files |
| Multi-language plumbing | `Translatable`, `mcamara/laravel-localization`, `Translation` module | vendor + composer.json |
| Sitemap | `spatie/laravel-sitemap`, `Product implements Sitemapable` | Product entity |
| Account area (orders, addresses, wishlist, reviews, downloads) | Account | `Account/Routes/public.php` |

## 2. Gaps (the update backlog)
Legend for "FR": see `Functional_Requirements.md`. "F" ids are in `feature_list.json`.

| # | Capability | Perfecto has | Today | Work needed | Effort | FR / F |
|---|-----------|--------------|-------|-------------|--------|--------|
| 1 | Branding shell (logo, colours, name, footer, utility bar) | Yes | RAAHAAN, black theme | Settings + theme tokens + footer/header partials | M | FR-1 / F01 |
| 2 | Cosmetics product fields (unit label, origin, barcode, expiry note, ingredients, how-to, benefits) | Yes | Only description/short description | Migration + entity + admin tab + request validation + storefront tabs + `lang` en/bn | M | FR-2 / F02, F03 |
| 3 | Skin type / concern attributes + sidebar filters | Yes | Generic attributes only (6 sets today) | Seed attribute sets; ensure filters render for new sets; add counts | M | FR-2, FR-5 / F04, F11 |
| 4 | Shade swatches picker with names/codes and per-shade image | Yes | Colour/image variations exist; check UI shows names, "All Variants (N)", disabled OOS | Rework `show/variations.blade.php` + variant gallery | M | FR-4 / F06 |
| 5 | Card CTA "Preview Shades/Sizes" + quick view | Yes | Quick view absent (verify); card has wishlist/compare | New Alpine `QuickView` component + endpoint returning variations | L | FR-3 / F05 |
| 6 | Card badges and unit label (`NEW`, `% OFF`, `18 Shades`) | Yes | `is_new`, `special_price_percent` accessors exist; no variant count/unit label | Card partial + accessor `variants_count`, `unit_label` | S | FR-3 / F05 |
| 7 | Product page tabs: Ingredients / How to use / FAQ / Q&A, Benefits, trust box, Buy Now, "Save ৳X" | Yes | Tabs: description, specification, reviews | New tabs; per-product FAQ (repeatable); Buy Now route | L | FR-4 / F07, F08 |
| 8 | Listing filters: rating, categories with counts, brand, collapsible, clear, chips, sort options | Yes | Price + attributes (+ category/brand to verify) | Extend `QueryStringFilter` and filter view | L | FR-5 / F11 |
| 9 | SEO block + FAQ accordion on category/brand pages | Yes | No | New translatable fields on category/brand + view + JSON-LD | M | FR-5, FR-16 / F12 |
| 10 | Multiple named flash-deal campaigns with landing pages, home "Today's Best Offer", header pills | Yes (3 live) | One active campaign only | Route `/flash-deals/{slug}`, campaign list setting, countdown, pills in menu | L | FR-8 / F09 |
| 11 | Brand taglines, brand index, header "Brands" panel | Yes | Brand has logo only (verify) | `brand_translations.tagline`, brand panel component | M | FR-7 / F10 |
| 12 | Home composition (hero peek, brand tiles, best sellers with background banner, category circles, offer cards, dermatologist banner) | Yes | Different section set | New/updated section partials + settings tabs | L | FR-6 / F13 |
| 13 | Best-selling logic | Yes | Product tabs support latest/featured (verify "best selling") | Query by sold quantity (order_products) with cache | M | FR-6 / F13 |
| 14 | Footer trust badges, payment logos, Get App | Yes | Basic footer | Footer partial redesign + settings | S | FR-1 / F01 |
| 15 | Dark mode | Yes | No | CSS variables + toggle + persisted preference | M | FR-19 / F20 |
| 16 | Order tracking page | Yes | No (account order page only) | New `OrderTracking` module + courier fields | M | FR-13 / F14 |
| 17 | Loyalty points | Yes | No | New `Loyalty` module + checkout integration | XL | FR-12 / F16 |
| 18 | Product Q&A | Yes | No | New `ProductQa` module + admin moderation | L | FR-11 / F15 |
| 19 | Review histogram, verified badge, photos | Yes | Review module (approval); histogram not found | Extend Review + tab_reviews | M | FR-15 / F17 |
| 20 | Dermatologist appointment | Yes | No | New `Appointment` module | L | FR-14 / F18 |
| 21 | AI shopping assistant | Yes | No | Optional `Assistant` module (Claude API, server-side) | XL | FR-18 / F21 |
| 22 | Bangla locale + font | Yes (mixed) | `en` only (lang dirs have only `en`) | Add `bn` for all storefront/account/checkout strings; font; switcher | L | FR-17 / F19 |
| 23 | Shoes: size chart, size filter, per-size stock UX | n/a (client need) | Footwear catalogue exists (116 products) | Size-chart model + modal; ensure size variation UX | M | FR-9 / F22 |
| 24 | Checkout: Buy Now, free-shipping progress, BD phone validation | Partly | Checkout exists with BD address | Small additions; phone regex in `StoreOrderRequest` | M | FR-10 / F23 |
| 25 | Nagad / SSLCommerz | Likely | Not present | New gateways; needs merchant details | L each | D-006 |
| 26 | Admin: low-stock and near-expiry reports | n/a | `Report` module (sales/products) | New report pages | M | FR-21 / F24 |
| 27 | Demo/seed data for the new catalogue | n/a | Real RAAHAAN data only | Sanitised seeder | M | FR-22 / F25 |

## 3. Debt to fix first (before features)
| # | Item | Why | Ref |
|---|------|-----|-----|
| H1 | Repo hygiene + git init + `.gitignore` | 1.6 GB uploads, 3.3 GB zip and a DB dump sit in the project folder | Risks R-4 |
| H2 | Remove `/cpanel-setup` unauthenticated route and `check_logo.php` | Anyone can clear caches and rewrite `files.path` | Risks R-3 |
| H3 | Replace production credentials in local `.env` with a local-only `.env` | Local uses production DB name/pass and `APP_URL=https://raahaan.com` | Risks R-2 |
| H4 | Licence plan | Nulled core | Risks R-1 |
| H5 | `composer install` with dev deps so Pest/phpinsights can run | `vendor/` is a `--no-dev` install | Technical_Requirements |
| H7 | **Soft-404:** unknown URLs and missing products return HTTP 200 with a "Page Not Found" page (found by the smoke test) | Search engines index error pages; breaks NFR-E1 | `curl -i /definitely-not-a-page`; `scripts/verify.sh` warns until fixed |
| H6 | Product data from RAAHAAN must not leak into the new store (names, images, "BanglaDragon" text, orders, users) | Client confidentiality | Risks R-5 |

## 4. Recommended order (each step ends in a passing verification)
1. **Harness + hygiene**: H1-H5, baseline `verify.sh` green (done in this repo's first commit, except H2-H6 which are tickets).
2. **F01 Branding shell** -> visible progress, low risk.
3. **F02-F04 Data model** (fields, attribute sets, seed) -> unlocks everything else.
4. **F05-F08 Card, quick view, product page** -> the heart of the store.
5. **F11-F13 Filters, SEO block, home sections.**
6. **F09-F10 Flash deals and brands.**
7. **F14 Order tracking, F23 checkout polish, F19 Bangla.** -> launch candidate.
8. P1/P2: Q&A, loyalty, reviews upgrades, appointments, dark mode, AI assistant, extra gateways.

## 5. Estimation summary
Launch scope (P0) is roughly 8-10 developer-weeks with one engineer; P1/P2 adds 5-7 weeks. These are order-of-magnitude figures to be refined after F01-F04 reveal the real cost of touching the Storefront module.

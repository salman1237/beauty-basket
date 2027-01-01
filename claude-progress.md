# claude-progress.md

Session log. **Read at the start, update at the end.** Newest entry first. Keep it short: state, not story.

## Current state (2026-12-28)
- **Site name is "Sharik's Vogue"** (owner's decision, whole site, D-013). `beauty-basket:brand` applies name, header/admin logo and favicon from `resources/branding/` on every container start, so change them there, not in the admin. Internal names (repo, `beauty-basket:*` commands, DB) stay.
- **Header:** the top utility bar is removed (owner's request); language, dark mode and account are now in the main header on desktop, and the footer heading links to the contact page. The two banners beside the slider are filled by `beauty-basket:brand` only when empty, so banners set in the admin are kept. The same goes for the category photos (home tiles and category pages; five root categories, not Makeup and Health Care).
- **Contact:** store phone and WhatsApp are the same number (`store_phone`); the floating WhatsApp button (`layouts/whatsapp.blade.php`) builds its link from it.
- **Mobile home grid:** on phones (≤575px) home products, brand tiles and brand cards are two per row and category circles four per row; card button text shrinks at ≤400px. Styles in `_beauty.scss`. Checked at 360/390/430/768/1366.
- **Home sections off (owner, 2026-12-29):** brand tiles, dermatologist and promo tiles are switched off with their admin toggles (Storefront > home sections), not deleted. Popular Brands is one row moving right to left with all brands; it pauses on hover and stands still for reduced motion.
- **Order bar (owner, 2026-12-30):** product pages show price, chosen size/colour and an Order Now button that stay in view at ≤991px, for visitors from Facebook/Instagram ads. The first tap scrolls to the size and colour (a default is already selected), the next one goes to checkout (`orderFromBar`). While the cookie notice is open the bar sits below it, in place of the bottom navigation. The Buy Now button is hidden where the bar shows; desktop keeps it.
- **Size chart (owner, 2026-12-30):** only on Footwear products with a "Size" text variation (`SizeChart::isShownFor`), and only while the product's `show_size_chart` switch is on (Variations box, visible once a Footwear category is ticked). The numbers are edited in Storefront > General Settings > Product Page (`bb_size_chart`; empty = `config/size_chart.php`).
- **Popular Brands** shows logos only; a brand without a logo shows its name. **Shop by Category** has eight tiles on live (Perfume Gift Sets added), four per row on phones and tablets, eight on wide screens.
- **Translations are cached forever:** after adding a lang key run `php artisan cache:clear` locally, or the page shows the key.
- **Product tabs:** every tab keeps the same space above it and 35-50px below, before the trust badges strip (`_product-details-bottom.scss`). An old `-15px` margin made short tabs (How to use, Q&A) run into the strip on phones.
- **Two shops (owner, 2026-12-30):** the main categories are Sharik's Vogue (Footwear) and Beauty Basket (everything else), made by `beauty-basket:shops` (run by hand on the server and at the end of the catalogue import, never on container start). The header has its own menu for the two; the "All categories" panel and the home tiles still show the seven categories. The home slider is one slide per shop (`beauty-basket:shops --slider`, images `resources/branding/slide-*.jpg`, design at claude.ai/artifact/L4EHjZrUrxpB67qm21YmYm); the old three-slide slider is still in the admin.
- **Home order (owner, 2026-12-29):** slider, Popular Brands, Shop by Category, then products; order lives in `BeautyHome::SECTIONS`. Category photos are squares. The admin picks the categories and their order in Storefront > Sharik's Vogue Home (`bb_home_categories`; empty = all main categories). The two side banners stay hidden at ≤991px (owner's choice).
- **New Arrivals / Best Sellers (owner, 2026-12-30):** New Arrivals takes the newest 8 in turn from each main category; Best Sellers is units sold in 90 days (website and POS, 10-minute cache), filled up to 8 with other products. Products picked in Storefront > Sharik's Vogue Home (`bb_home_new_arrivals`, `bb_home_best_sellers`) replace either list.
- **Phone slider:** 12:5 at ≤767px (was 250-400px high), so a 1920x800 slide is shown whole; tablet and desktop heights are unchanged (owner's choice) and crop the sides.
- **Delivery charge (owner, 2026-12-26):** no free delivery; BDT 80 inside Dhaka district, BDT 130 outside, changed in admin > Settings > Inside / Outside Dhaka. `OrderService` picks the method from the district, whatever the browser sent. `beauty-basket:brand` now keeps settings the admin switched off (`keep()`).
- **POS (F26):** admin > Sales > POS enters shop/Facebook/phone orders (`PosOrderService`, permission `admin.orders.create`, `orders.source`; null = website). Stock only moves for products whose stock is tracked: none of the 71 products (398 variants) has a quantity yet, so the owner must enter them. POS does not support product options (none exist) and sends no new-order email or SMS.
- **Meta Pixel (F27):** live since 2026-12-28 with the client's pixel (ID in admin > Settings > Meta Pixel). Events: PageView, ViewContent, AddToCart, InitiateCheckout, Purchase (eventID `order-<id>`). Browser-side only: no Conversions API and no product feed. PageView, ViewContent, AddToCart and InitiateCheckout confirmed reaching Meta from a normal Chrome; Purchase only tested locally. Meta's script sends nothing from headless browsers, so test in a real one.
- **Steadfast Courier (F28):** admin > Settings > Shipping Methods > Steadfast Courier (keys, connection test, webhook URL and token), box on the order page. Off until the owner enters the keys. Only tested against a stand-in server, never against the real API. `STEADFAST_BASE_URL` points it elsewhere for tests.
- **Tests and cache:** `CoreServiceProvider` switches the cache back to `file`, so tests used to leave their settings in the local site's cache; `tests/TestCase.php` now forces `array`.
- **Migrations on the server** run with `APP_INSTALLED=false`, where `setting()` does not exist: a migration that calls it stops the deploy (the old version keeps running). Write settings in `beauty-basket:brand`. Try a new migration locally with `APP_INSTALLED=false php artisan migrate`.
- **Local port:** another app on this machine may hold port 8000; then run `php artisan serve --port=8010` with `APP_URL` and `BASE_URL` set to that port.
- **Districts and thanas:** `app/Support/BdLocations.php` is the source (64 districts, 503 upazilas incl. the eight of 2026, plus city police thanas); a migration loads it, `BdLocations::sync()` can be repeated. Names are English only; the checkout form's District/Thana labels are still hard-coded English (parked).
- **Deploys:** a build fails at `composer install` when the VPS has used its 60 unauthenticated GitHub API requests per hour. Wait for the reset and redeploy, or add a GitHub token to the build.
- **Brand logos:** `resources/branding/brands/{slug}.*` are attached by `beauty-basket:brand` when a brand has none. 7 are cut from the shop's own photos (`../catalogue-import/build_brand_logos.php`); 15 come from the brands' own websites (downloaded with the owner's OK; originals in `../catalogue-import/brand-logos-official/`, tiles by `../catalogue-import/build_official_logos.php`).
- **Shoe photos:** the old "Sharik's Style House" watermark is gone from the 14 photos that had it, and the join between the two capture halves is now aligned in all of them. Tools: `../catalogue-import/shoes/{build_images,retouch,build_logo}.php`, `../catalogue-import/rename_slides.php`. To update photos in production copy the JPGs into `storage/app/public/catalogue/` and touch `files.updated_at` (uploads are cached for a year; `File::path` adds `?v=` once a file was changed); do not re-run the import (it overwrites admin edits).
- **Real catalogue:** the demo catalogue is replaced by the shop's own products, captured from its Facebook page. `database/catalogue/catalogue.json` holds 47 products, 6 root categories with 16 subcategories, 22 brands, the 2 slider banners and 81 images in `database/catalogue/images/`. The raw captures and notes are outside the repo, in `../catalogue-import/`. Import it with `php artisan beauty-basket:catalogue --purge-demo`, which is idempotent; `--purge-demo` soft-deletes the 15 demo products and removes the demo brands, categories and flash sales. Only 9 prices are confirmed from the shop's posters (`price_confirmed: true`); the other 38 are **estimates the owner must confirm**. Stock is not tracked (`manage_stock` off).
- **Footwear catalogue:** `database/catalogue/footwear.json` adds 24 shoe products from the owner's "Sharik's Vogue" Facebook page (131 photos captured; notes and raw captures in `../catalogue-import/shoes/`). Root category Footwear with Heels, Flats, Mules & Slides, Sandals (`womens-sandals`) and Ankle Boots; brand Sharik's Vogue with its logo; a Sharik's Vogue slide on the home slider. Each shoe has Color x Size (36-41) variants, and each colour variant shows its own photo. All shoe prices are **estimates** (the page says "inbox to order"). The import also builds the header menu from the categories when no menu is configured.
- **Stock and profit (F29, 2027-01-01):** Products > Stock & Buying Prices, its history, and Reports > Profit & Loss. All stock changes go through `Modules\Product\Services\Stock` (D-020). The live shop has no stock or buying prices entered yet; the owner has to enter them. Sizes now decide whether a product is in stock (it was always "out of stock" in structured data and compare). `/checkout/{id}/payment-canceled` only removes unpaid orders; before, it deleted any order without a login.
- **Client round 2026-12-31:** `/categories` shows every subcategory as a photo card, grouped by main category (photo = the category's logo in Products > Categories); phones have a "বাংলা" / "English" link instead of the globe (the currency panel returns if a second currency is switched on); dark-mode icons on phones follow the text colour; the floating bag tab is desktop only. Slide sources: `../catalogue-import/slides/`. A changed slide image must be copied to the public disk on the server (`beauty-basket:shops --slider`, or replace the file and touch its `files` row).
- **Home spacing on phones (2026-12-30):** sections use 10px above and below instead of 24px (≤767px); "Shop by Category" has a "View all" link to `/categories`, which lists every category and subcategory.
- **Name:** the store is "Beauty Basket" again since 2026-12-30 (D-019); Sharik's Vogue is the shoe brand and category.
- **Live:** https://beautybasket-bd.com since 2026-12-30 (`APP_URL`). `www.` and the old `bb.salmandev.io` are listed in `APP_REDIRECT_HOSTS` and send page views to the same page on the main domain; POST requests (Steadfast webhook) still work on the old address. All three hosts are domains of the app in Dokploy. The store email in the footer is still `admin@bb.salmandev.io`; the admin login email was changed by the owner on 2026-12-30. (Dokploy, auto-deploys on push to `main` via the Dokploy GitHub provider). Commits are pushed.

## Earlier state (2026-12-21, Linux box)
- **Backlog complete:** every item in `feature_list.json` is `passing` (F00, H2, H7, F01-F25). `bash scripts/verify.sh full` is green with 0 warnings; Pest runs 66 tests.
- **Environment:** PHP 8.3 + MariaDB installed with apt; local DB `beauty_basket` (user in `scripts/env.local.sh`), `.env` copied from `.env.example` with APP_INSTALLED=true. Start the app with `bash scripts/serve.sh`; seed with `php artisan beauty-basket:brand && php artisan beauty-basket:demo` (idempotent). `public/storage` must be a symlink (`php artisan storage:link`). After translation or migration changes run `php artisan optimize:clear`.
- **Browser checks:** `scripts/e2e/*.mjs` (Playwright, not a project dependency; run from a folder that has `playwright` installed). Each feature has one (needs `ADMIN_PASSWORD` for admin ones).
- **Local admin:** `admin@beautybasket.test`, created by `App\Install` classes during setup; the password is NOT stored in the repo. New admin permissions are granted to the first (Admin) role by a User-module migration.

## Done
- 2026-12-21: F14 order tracking, F15 product Q&A, F16 loyalty points, F17 review histogram/verified/photos, F18 appointments, F19 Bangla (translations + self-hosted font), F20 dark mode, F21 optional assistant, F22 shoe sizes, F23 BD phone/free-shipping bar/COD defaults, F24 inventory reports (see `evidence` in `feature_list.json`).
- 2026-12-21 (earlier): F00-F13 and F25 (branding, cosmetic fields, attributes, quick view, shade picker, FAQs, flash deals, brands, filters, SEO blocks, home sections, demo catalogue), H2 and H7.
- Harness pack: CLAUDE.md router, AGENTS.md, `docs/*`, `feature_list.json`, `DECISIONS.md`, `init.sh`, `scripts/verify.sh`, `.claude/` settings + hooks + skills + reviewer.

## Next steps (in order)
1. Owner decision on **Risks R-1 (nulled core / licence)** (D-004). This is the one thing code cannot fix.
2. Review and push the local commits (`git log --oneline`), then deploy using `docs/Local_Setup.md` ("Deploy helpers"). Configure SMTP (appointment confirmation and order mail need it), SMS, real payment gateways (bKash is wired; Nagad/SSLCommerz need merchant details).
3. Optionally set `ASSISTANT_ENABLED=true` + `ANTHROPIC_API_KEY` for the shopping assistant (off by default).
4. Owner confirms the 38 estimated prices (`price_confirmed: false` in `catalogue.json`) and edits them in the admin.

## Parked (seen, not doing now)
- Currency shows "BDT 450.00" text, not the ৳ symbol (storefront `formatCurrency`).
- Checkout client-side validation uses `window.alert` with English-only text for the non-phone fields (inherited code); the phone message is translated.
- Appointment confirmation is email only (no SMS); email silently skips when SMTP is not configured (logged, admin action still succeeds).
- Loyalty points are earned only by logged-in customers (guest orders have no `customer_id`).
- Admin UI not browser-tested: home-section toggles, category SEO fields, brand tagline field, Q&A answer form with a customer-submitted question, appointment photo upload.
- Query count and image sizes on listing pages unmeasured (NFR-P2/P3). Algolia/Scout search type-ahead not verified.
- `.env` copy is local only; the previous client's production values must never be reused (R-2).
- Vite warns "css-syntax-error: Expected identifier but found *" during build (pre-existing CSS in a vendor/legacy file).

- `app/Install/App.php` sets `customer_role` to role ID 2, which is wrong when the role IDs do not start at 1 (production: Admin 69, Customer 70). Corrected in the production settings on 2026-12-26; a new install needs the same check, because saving Settings with a missing role selects Admin.
- PWA icons (`/pwa/icons/*.png`, also used as the iPhone home-screen icon) do not exist in the repo and return 404.
- Dark mode: a white fade shows at the right end of the header menu.
- `beauty.admin_home_tab` has no Bangla key (admin only).
- Shoe features (F22 size chart) are dormant: the real catalogue has no shoes yet. Pest still covers them with a temporary product.
- Hero side banners (`storefront_slider_banner_1/2`) are empty placeholders; the best-offer home section is hidden until a flash campaign exists.
- Listing price-filter max still shows 3490 (stale value from the demo data).
- Head & Shoulders 7-in-1 and Sunsilk appear on the Facebook page only in shared or third-party images; not imported.

- Excluded from the shoe import: designs carrying a luxury brand's logo (YSL-style flats and croc slides, GG-style "LuxeMule": photos 74-78, 82-84, 94, 113), a meme with a real person (73), a chat screenshot (10) and non-product posts. Owner decides whether to list them.
- Shoe post videos (4 posts) were not imported: Facebook videos cannot be saved from the page, and products have no video field.
- The header menu's last item ("Footwear") has its dropdown arrow clipped at 1366px; the dropdown itself works.

## Open questions
See the end of `docs/Functional_Requirements.md` (brand identity, categories, payments, courier, Bangla copy, hosting).

## Rebuild cost (NFR-M4)
Target: fresh session ready (start, test, see progress, pick next step) in < 10 minutes. Last measured: _not measured_. Record `date, minutes, blockers` here after the first fresh-clone run.

## Session history
| Date | Who | What | Verified by |
|------|-----|------|-------------|
| 2026-12-21 | agent | Local run, exploration, harness pack, first commit | see Done; `bash scripts/verify.sh` result recorded in `evidence` of F00 |
| 2026-12-23 | agent | Footwear catalogue from the Sharik's Vogue page (24 products, Color x Size variants, menu) | `bash scripts/verify.sh full` green, Pest 67 |
| 2026-12-23 | agent | Deploy to bb.salmandev.io; real catalogue from the shop's Facebook page replaces demo data | `bash scripts/verify.sh full` green (checks repointed to real products), Pest 66 |
| 2026-12-21 | agent | Autonomous run through the whole backlog F01-F25 | `bash scripts/verify.sh full` green, Pest 66 tests, per-feature Chromium scripts in `scripts/e2e/` |

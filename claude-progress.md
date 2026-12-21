# claude-progress.md

Session log. **Read at the start, update at the end.** Newest entry first. Keep it short: state, not story.

## Current state (2026-12-21, Linux box)
- **Backlog complete:** every item in `feature_list.json` is `passing` (F00, H2, H7, F01-F25). `bash scripts/verify.sh full` is green with 0 warnings; Pest runs 66 tests.
- **Environment:** PHP 8.3 + MariaDB installed with apt; local DB `beauty_basket` (user in `scripts/env.local.sh`), `.env` copied from `.env.example` with APP_INSTALLED=true. Start the app with `bash scripts/serve.sh`; seed with `php artisan beauty-basket:brand && php artisan beauty-basket:demo` (idempotent). `public/storage` must be a symlink (`php artisan storage:link`). After translation or migration changes run `php artisan optimize:clear`.
- **Browser checks:** `scripts/e2e/*.mjs` (Playwright, not a project dependency; run from a folder that has `playwright` installed). Each feature has one (needs `ADMIN_PASSWORD` for admin ones).
- **Local admin:** `admin@beautybasket.test`, created by `App\Install` classes during setup; the password is NOT stored in the repo. New admin permissions are granted to the first (Admin) role by a User-module migration.
- **Git:** local commits on `main` only. **Nothing has been pushed.**

## Done
- 2026-12-21: F14 order tracking, F15 product Q&A, F16 loyalty points, F17 review histogram/verified/photos, F18 appointments, F19 Bangla (translations + self-hosted font), F20 dark mode, F21 optional assistant, F22 shoe sizes, F23 BD phone/free-shipping bar/COD defaults, F24 inventory reports (see `evidence` in `feature_list.json`).
- 2026-12-21 (earlier): F00-F13 and F25 (branding, cosmetic fields, attributes, quick view, shade picker, FAQs, flash deals, brands, filters, SEO blocks, home sections, demo catalogue), H2 and H7.
- Harness pack: CLAUDE.md router, AGENTS.md, `docs/*`, `feature_list.json`, `DECISIONS.md`, `init.sh`, `scripts/verify.sh`, `.claude/` settings + hooks + skills + reviewer.

## Next steps (in order)
1. Owner decision on **Risks R-1 (nulled core / licence)** (D-004). This is the one thing code cannot fix.
2. Review and push the local commits (`git log --oneline`), then deploy using `docs/Local_Setup.md` ("Deploy helpers"). Configure SMTP (appointment confirmation and order mail need it), SMS, real payment gateways (bKash is wired; Nagad/SSLCommerz need merchant details).
3. Optionally set `ASSISTANT_ENABLED=true` + `ANTHROPIC_API_KEY` for the shopping assistant (off by default).
4. Replace demo data (fictional brands/products/"Demo Shopper" reviews) with real catalogue, and replace the generated SVG logo/images.

## Parked (seen, not doing now)
- Currency shows "BDT 450.00" text, not the ৳ symbol (storefront `formatCurrency`).
- Checkout client-side validation uses `window.alert` with English-only text for the non-phone fields (inherited code); the phone message is translated.
- Appointment confirmation is email only (no SMS); email silently skips when SMTP is not configured (logged, admin action still succeeds).
- Loyalty points are earned only by logged-in customers (guest orders have no `customer_id`).
- Admin UI not browser-tested: home-section toggles, category SEO fields, brand tagline field, Q&A answer form with a customer-submitted question, appointment photo upload.
- Query count and image sizes on listing pages unmeasured (NFR-P2/P3). Algolia/Scout search type-ahead not verified.
- `.env` copy is local only; the previous client's production values must never be reused (R-2).
- Vite warns "css-syntax-error: Expected identifier but found *" during build (pre-existing CSS in a vendor/legacy file).

## Open questions
See the end of `docs/Functional_Requirements.md` (brand identity, categories, payments, courier, Bangla copy, hosting).

## Rebuild cost (NFR-M4)
Target: fresh session ready (start, test, see progress, pick next step) in < 10 minutes. Last measured: _not measured_. Record `date, minutes, blockers` here after the first fresh-clone run.

## Session history
| Date | Who | What | Verified by |
|------|-----|------|-------------|
| 2026-12-21 | agent | Local run, exploration, harness pack, first commit | see Done; `bash scripts/verify.sh` result recorded in `evidence` of F00 |
| 2026-12-21 | agent | Autonomous run through the whole backlog F01-F25 | `bash scripts/verify.sh full` green, Pest 66 tests, per-feature Chromium scripts in `scripts/e2e/` |

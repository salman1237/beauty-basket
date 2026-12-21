# claude-progress.md

Session log. **Read at the start, update at the end.** Newest entry first. Keep it short: state, not story.

## Current state (2026-12-21, Linux box)
- **Active feature:** F12 (see `feature_list.json`). Passing so far: F00, H2, H7, F01-F11, F25.
- **Environment:** PHP 8.3 + MariaDB installed with apt; local DB `beauty_basket` (user in `scripts/env.local.sh`), `.env` copied from `.env.example` with APP_INSTALLED=true. Start the app with `bash scripts/serve.sh`; seed with `php artisan beauty-basket:brand && php artisan beauty-basket:demo` (idempotent). `public/storage` must be a symlink (`php artisan storage:link`).
- **Browser checks:** `scripts/e2e/*.mjs` (Playwright, not a project dependency). Each feature has one.
- **Local admin:** created by `App\Install` classes during setup; credentials are NOT stored in the repo.

## Done
- 2026-12-21 (Linux box): installed PHP 8.3, MariaDB, Composer; `composer install`, `npm ci && npm run build`; clean `beauty_basket` DB migrated + seeded (admin created via Install classes, BD districts seeded). **H2 and H7 passing.**
- Project runs locally (XAMPP MariaDB + `php artisan serve`), storefront and admin login return 200.
- Harness pack created from the "Working with coding agents" workshop: CLAUDE.md router, AGENTS.md, `docs/*`, `feature_list.json`, `DECISIONS.md`, `init.sh`, `scripts/verify.sh`, `.claude/` settings + hooks + skills + reviewer.
- Explored the codebase (38 modules, previous BD customisations) and perfectobd.com; wrote `docs/Gap_Analysis.md` and `docs/Design_Reference.md` with screenshots.

## Next steps (in order)
1. Run `bash init.sh`; confirm `bash scripts/verify.sh` is green on your machine.
2. Tell the owner about **Risks R-1 (nulled core)** and R-3 (unauthenticated `/cpanel-setup`); get a licence decision (D-004).
3. (Found by smoke test) **H7 soft-404**: unknown URLs return 200. Fix after H2.
3b. Promote **H2** (remove `/cpanel-setup`, `check_logo.php`) to `active`, finish it, mark `passing` with evidence.
4. Promote **F01** (branding shell). Get logo/colours/name from the client first (`Functional_Requirements.md` open questions).
5. Create a clean DB for Beauty Basket (installer or sanitised seed) and point `scripts/env.local.sh` at it.

## Parked (seen, not doing now)
- Install dev dependencies (`composer install`) so Pest/phpinsights can run (H5).
- `.env` still contains the previous client's production values; make a separate local env (R-2).
- Query count and image sizes on listing pages unmeasured (NFR-P2/P3).
- Verify whether Algolia/Scout is configured (search type-ahead depends on it).

## Open questions
See the end of `docs/Functional_Requirements.md` (brand identity, categories, payments, courier, loyalty/appointments at launch, Bangla copy, hosting).

## Rebuild cost (NFR-M4)
Target: fresh session ready (start, test, see progress, pick next step) in < 10 minutes. Last measured: _not measured_. Record `date, minutes, blockers` here after the first fresh-clone run.

## Session history
| Date | Who | What | Verified by |
|------|-----|------|-------------|
| 2026-12-21 | agent | Local run, exploration, harness pack, first commit | see Done; `bash scripts/verify.sh` result recorded in `evidence` of F00 |

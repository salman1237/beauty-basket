# CLAUDE.md

## Goal
Reliable, verified work over speed. Fix the harness before blaming the model.

## Project Overview
**Beauty Basket** (footwear is sold in it under the owner's brand Sharik's Vogue): a Bangladesh e-commerce store selling **cosmetics/skincare and shoes**, built on top of
the existing FleetCart (Laravel 10, PHP 8.1+, MySQL/MariaDB, Blade + Alpine.js storefront, Vue 2 admin,
Vite) codebase in this repo, which was previously a footwear store ("RAAHAAN").
Design/feature reference for the new client: https://perfectobd.com (screenshots in `docs/design-reference/`).
Money is BDT, markets are Bangladesh only, languages are English + Bangla.

## Quick Start
- Set up everything: `bash init.sh`
- Run the app: `bash scripts/serve.sh`  (http://localhost:8000, admin at `/admin/login`)
- Fast check (static + runtime): `bash scripts/verify.sh`
- Full check (adds HTTP smoke tests; app must be running): `bash scripts/verify.sh full`
- Rebuild frontend assets: `npm run build`  (output `public/build/` is gitignored)

## Start
1. Read `claude-progress.md` (where we are, next steps) and `DECISIONS.md` (why).
2. Open `feature_list.json`. Exactly **one** feature may be `active` (WIP = 1). Continue it, or promote the next `not_started` item.
3. Run `bash scripts/verify.sh` before touching code. If it is red, fix the environment first.

## End
1. Run `bash scripts/verify.sh` (and `full` if you touched routes/views/checkout).
2. Update `claude-progress.md` and `DECISIONS.md`. Set the feature's `evidence` (commit hash or command output).
   Only a **passing verification command** moves a feature to `passing`; never flip the state by feel.
3. Walk the clean-exit checklist in `docs/Workflow.md`, then commit only verified work.

## Hard Constraints
- NEVER read, print, edit or commit `.env`. Secrets, DB dumps (`*.sql`), `*.zip` and `storage/app/public/**` never go to git.
- NEVER run `migrate:fresh`, `migrate:reset`, `db:wipe` or drop tables. Migrations are forward-only; never edit one that has been run.
- NEVER edit `vendor/`, `node_modules/`, `public/build/`, `bootstrap/cache/`. Change source and rebuild.
- Do not touch FleetCart core (`modules/Core`, `modules/Support`, `app/Install`, `app/License.php`) unless the task says so; extend via module views/providers/migrations instead.
- Do not add any route that mutates state or runs artisan without auth (see `docs/Risks.md`: `cpanel-setup`).
- All user-facing strings go through `trans()` with English **and** Bangla keys. No hard-coded text in Blade.
- Money is BDT with no hidden currency conversion; never use floats for money arithmetic outside existing helpers.
- One active feature at a time. Do not "also fix" nearby things; log them in `claude-progress.md` under *Parked*.

## Topic Docs (open only what the task needs)
- `docs/Architecture.md` : read when changing structure, adding a module, or finding where code lives.
- `docs/Rules.md` : **required** before writing any code.
- `docs/Technical_Requirements.md` : read when adding a dependency or changing the environment.
- `docs/Functional_Requirements.md` : read when building a feature (each FR-n = one `feature_list.json` item).
- `docs/Non_Functional_Requirements.md` : read when touching speed, security, SEO, accessibility.
- `docs/Gap_Analysis.md` : what FleetCart has vs what the client needs (the update backlog and where to start).
- `docs/Design_Reference.md` : tokens, layout, and screenshots from perfectobd.com; read for any storefront UI work.
- `docs/Risks.md` : licence, security and data risks. Read before the first commit of a session and before any deploy.
- `docs/Local_Setup.md` : how this machine runs the app (DB, env overrides).
- `docs/Workflow.md` : session clock-in/out, verification layers, clean-exit checklist, failure log procedure.
- `docs/harness-failures.md` : failures logged against the harness layer that caused them.

## Harness map
Instructions: this file, `AGENTS.md`, `docs/` | Tools: `.claude/settings.json`, `.claude/hooks/`, `.claude/skills/`, `.claude/agents/reviewer.md`
Environment: `init.sh`, `Makefile`, `scripts/` | State: `feature_list.json`, `claude-progress.md`, `DECISIONS.md` | Feedback: `scripts/verify.sh`, stop-gate hook

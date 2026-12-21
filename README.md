# Beauty Basket

E-commerce store for **cosmetics, skincare and shoes** in Bangladesh, built on top of the FleetCart (Laravel 10) codebase. Design/feature reference: perfectobd.com (screenshots in `docs/design-reference/`).

> **Status:** planning and harness. Read [`docs/Gap_Analysis.md`](docs/Gap_Analysis.md) for the update backlog and [`docs/Risks.md`](docs/Risks.md) **before anything else** (inherited code is a nulled copy of a paid script; see R-1).

## Quick start
```bash
bash init.sh              # tools check, local env file, verification
bash scripts/serve.sh     # http://localhost:8000  (admin: /admin/login)
bash scripts/verify.sh    # static + runtime checks   (add `full` with the app running)
```
Needs PHP >= 8.1, MySQL/MariaDB, Node (for asset builds). See [`docs/Local_Setup.md`](docs/Local_Setup.md).

## Working with coding agents
This repo follows the *harness engineering* pack: start at [`CLAUDE.md`](CLAUDE.md).

| File | Purpose |
|------|---------|
| `CLAUDE.md`, `AGENTS.md` | the map agents read first |
| `docs/` | Architecture, Rules, Technical / Functional / Non-functional requirements, Gap analysis, Design reference, Risks, Workflow |
| `feature_list.json` | behaviour + verification command + state per feature (WIP = 1) |
| `claude-progress.md`, `DECISIONS.md` | state between sessions |
| `init.sh`, `scripts/verify.sh`, `Makefile` | environment and three-layer verification |
| `.claude/` | permissions, hooks, skills, reviewer agent |

## What is **not** in this repo (by design)
`.env` and credentials, database dumps, zip archives, uploaded media (`storage/app/public`, 1.6 GB), `vendor/`, `node_modules/`, `public/build/`. Reproduce them with `composer install`, `npm ci && npm run build`, the installer or a private dump. See `docs/Risks.md` R-4.

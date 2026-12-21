# AGENTS.md

Tool-agnostic entry point. The single source of truth is **[CLAUDE.md](CLAUDE.md)**; read it first.

Minimum rules for any coding agent working in this repo:

1. Run `bash init.sh` once, then `bash scripts/verify.sh` before and after your change.
2. Read `claude-progress.md` at the start and update it at the end.
3. Work on one feature from `feature_list.json` at a time (WIP = 1).
4. Never touch `.env`, `vendor/`, `node_modules/`, `public/build/`, `bootstrap/cache/`, SQL dumps or zips.
5. Never run destructive DB commands (`migrate:fresh`, `migrate:reset`, `db:wipe`).
6. Read your own diff before finishing. Check that every API/import you used really exists in this codebase.

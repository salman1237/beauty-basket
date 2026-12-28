# Harness failures

Every failure is a signal of a harness defect: **find the layer, fix it, never fail that way again.** Layers: Instructions, Tools, Environment, State, Feedback. Append newest at the bottom.

| # | Date | What failed | Layer | Root cause | Fix | Prevented by |
|---|------|-------------|-------|-----------|-----|--------------|
| 1 | 2026-12-21 | App would not start: production DB user does not exist locally (`Access denied`) | Environment | `.env` carries the previous client's production credentials | Local-only env overrides in `scripts/env.local.sh`; throwaway DB user | `docs/Local_Setup.md`; `verify.sh` runtime layer prints the DB error and the fix |
| 2 | 2026-12-21 | Overriding `DB_PASSWORD=''` did not work, Laravel still used `.env` | Environment | PowerShell cannot hold an empty env var, so the process fell through to `.env` | Use a DB user with a non-empty password | Note in `scripts/env.local.example.sh` and `docs/Local_Setup.md` gotchas |
| 3 | 2026-12-21 | MariaDB launched from a script exited at once | Environment | crash recovery after unclean shutdown made the first start fail silently | Start with `--console` and capture stderr, then retry | Gotchas table in `docs/Local_Setup.md` |
| 4 | 2026-12-21 | Shell commands ran in the wrong folder (`modules/`), so relative paths failed | Tools | the shell's working directory persisted across calls after a `cd` | Always `cd "$ROOT"` first or use absolute paths | `scripts/*` start with `cd "$(dirname "$0")/.."`; Rules: use absolute paths |
| 5 | 2026-12-21 | A folder-size command (`du`) over `vendor`, `node_modules`, `storage` exceeded the timeout | Tools | 1.6 GB of uploads plus tens of thousands of vendor files | Run size checks only on specific folders with `timeout`, or in the background | Do not `du` the whole tree; documented here |
| 6 | 2026-12-21 | Test tooling absent (no `vendor/bin/pest`) | Environment | `vendor/` is a `--no-dev` production install | `composer install` with dev deps (ticket H5); until then features verify via `scripts/verify.sh` HTTP checks | `docs/Technical_Requirements.md`, Risks R-7 |
| 7 | 2026-12-21 | Project contains a patched licence check and a nulled-script marker | Instructions | nobody had written down the provenance | Documented as R-1 and D-004 | `docs/Risks.md`; `CLAUDE.md` links it |
| 8 | 2026-12-21 | The new `block-destructive.sh` hook threw a bash syntax error on **every** Bash call, blocking all shell work | Feedback | a regex literal containing `;&` and quotes was written inline inside `[[ =~ ]]`, which bash cannot parse | Moved the regexes into variables; added a 24-case hook test run (allow and block cases) before relying on the hooks | Hooks must be exercised with sample JSON before commit (case list in this row's commit message); a hook error is treated as a harness defect, not a model failure |
| 9 | 2026-12-21 | The hook's `.env` guard also matches any command whose text merely mentions `env.local.sh` or `.env` (e.g. a heredoc that writes `.gitignore`) | Feedback | the guard is a text heuristic, not a parser: it prefers false positives to leaking secrets | Use the Write/Edit tools for file content instead of shell heredocs | Rule in `docs/Rules.md`: write files with the file tools, not heredocs |
| 10 | 2026-12-21 | `verify.sh` failed on FleetCart's own `dump()`/`console.log` calls | Feedback | with no baseline commit every upstream file counts as "changed"; the debug check scanned whole files | Check only **added lines** vs `HEAD` (and untracked files); skip with a warning before the first commit | First run of the check on the real tree (this is why checks are run before being trusted) |
| 11 | 2026-12-21 | Full smoke test failed: unknown URL returned 200 | Feedback (a genuine **product** defect found by a check) | storefront renders its 404 view with status 200 (soft-404) | Did not weaken the check. Registered ticket H7; the check warns until H7 is `passing`, then enforces itself | `verify.sh` + `feature_list.json` H7 |

## Template
`| n | date | what failed | layer | root cause | fix | what now prevents it |`

- 2026-12-28 | Environment | A migration called `setting()`; it passed locally but stopped the deploy, because the container migrates with `APP_INSTALLED=false`. Fix: token made in `beauty-basket:brand`, migration repeatable, rule noted in `claude-progress.md`.

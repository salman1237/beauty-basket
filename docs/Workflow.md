# Workflow

Read when: starting or ending a session, or when something fails. Based on the workshop "Working with coding agents" (harness engineering). Core idea: **a strong model is not a reliable agent; the harness is everything outside the model.** When things fail, fix the harness before swapping the model.

## 1. The harness map
| Part | Here |
|------|------|
| Instructions | `CLAUDE.md` (router), `AGENTS.md`, `docs/*` |
| Tools | `.claude/settings.json` (least privilege), `.claude/hooks/*`, `.claude/skills/*`, `.claude/agents/reviewer.md` |
| Environment | `init.sh`, `Makefile`, `scripts/*`, `scripts/env.local.sh` (local, gitignored) |
| State | `feature_list.json`, `claude-progress.md`, `DECISIONS.md`, git commits |
| Feedback | `scripts/verify.sh` (3 layers), stop-gate hook, reviewer agent |

Layering of control: **CLAUDE.md = advice -> skills = a recipe -> hooks = a hard rule -> permissions = a boundary.**

## 2. Session lifecycle
```
ONCE        initialise: runnable env, one passing check, init.sh, task breakdown, first commit      (done)
EVERY START clock in : read claude-progress.md + DECISIONS.md, run verify, continue "Next steps"
EVERY END   clock out: update progress + decisions, run verify, commit only verified work
```
Every session starts with amnesia. State on disk is the only memory: `claude-progress.md`, `DECISIONS.md`, `feature_list.json`, git history.

## 3. Scope: finish one thing before the next (WIP = 1)
- `feature_list.json` items are a triple: **behaviour, verification command, state** (`not_started -> active -> passing`, or `blocked`).
- Exactly one `active` item. `verify.sh` fails if two are active.
- Only a passing verification command moves an item to `passing`. The agent cannot flip it by feel.
- Size items to one session: "shopper can preview shades from the card", not "build shades".
- Agents "also fix" nearby things and nothing passes end to end. Log extras under *Parked*.

## 4. Verification: don't let the agent grade itself
| Layer | What | Command |
|-------|------|---------|
| 1 Static | syntax, JSON, hygiene, WIP | `bash scripts/verify.sh static` |
| 2 Runtime | app boots, DB reachable, migrations applied, routes build | `bash scripts/verify.sh runtime` |
| 3 End-to-end | real HTTP against the running app | `bash scripts/verify.sh full` |

Unit tests mock boundaries, so interface/state/environment bugs only appear end to end. Use layer 3 for any route, view or checkout change, and **look at the page**.
Separate maker from checker: run the `reviewer` agent on the diff (own prompt, own context).
Write errors that teach: `ERROR / WHY / FIX` (see `scripts/verify.sh`). Promote repeated review comments into checks.

## 5. Clean-exit checklist (every session)
- [ ] `bash scripts/verify.sh` passes (and `full` for UI/route/checkout changes)
- [ ] Old checks still pass (no weakened/deleted tests or checks)
- [ ] `claude-progress.md` and `feature_list.json` updated; `evidence` filled for anything `passing`
- [ ] `DECISIONS.md` updated if a decision was made
- [ ] No debug code (`dd`, `dump`, `console.log`) and no stale artifacts (temp files, screenshots outside `docs/`)
- [ ] No secrets, dumps, zips, uploads staged (`git status` read line by line)
- [ ] Standard startup path still works: `bash init.sh`
- [ ] Diff read by you, and by the reviewer for non-trivial changes

## 6. Modes of working
| Mode | Use for |
|------|---------|
| Human-in-the-loop | new or risky code: checkout, payments, migrations, anything touching orders/stock |
| Spec-driven | features with an FR: the FR becomes the feature items |
| Autonomous | well-covered, low-risk work with strong checks (copy changes, translations, seed data), with a budget and a stop condition |

## 7. Read every diff before merging
Do the APIs and imports really exist? Does it change only what the task needs? Were tests weakened or deleted? Are errors and edge cases handled? You own this code in production; if you cannot explain it, you cannot fix it when it breaks.

## 8. Failures: the diagnostic loop
Execute -> observe failure -> **attribute a layer** (instructions / tools / environment / state / feedback) -> fix that layer -> re-run. Log each in `docs/harness-failures.md` so the same failure never happens twice.

## 9. Keep it clean (entropy is the default)
Agents copy whatever patterns they find. Weekly: run a cleanup pass (dead code, duplicate partials, stale docs). Monthly: disable one harness component and keep it only if results drop.

## 10. Branch/commit conventions
`feat/F07-product-ingredients-tab`; commits `F07: add ingredients tab to product page`; harness changes `harness: ...`; docs `docs: ...`.

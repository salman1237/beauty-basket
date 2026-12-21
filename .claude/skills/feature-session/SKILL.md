---
name: feature-session
description: Run a clock-in / clock-out coding session on one feature from feature_list.json (WIP = 1). Use at the start of any build session, or when asked to continue, pick the next feature, or finish and hand off.
---

# One feature, start to finish

## Clock in
1. `cat claude-progress.md DECISIONS.md` (only these two) and open `feature_list.json`.
2. `bash scripts/verify.sh`. If red, fix the environment **before** any feature work and log it in `docs/harness-failures.md`.
3. Exactly one item may be `active`. If none: pick the next `not_started` by `docs/Gap_Analysis.md` §4 and set it `active`. If the item is bigger than one session, split it into smaller items first (behaviour + verification command each).
4. Read the FR in `docs/Functional_Requirements.md` and `docs/Rules.md`. Create `feat/<id>-<slug>`.

## Build
5. Plan the smallest change that makes the verification command pass. Write or extend the verification **first** (a curl check in `scripts/verify.sh` or a Pest test).
6. Implement. Anything else you notice goes to *Parked* in `claude-progress.md`; do not fix it now.

## Clock out
7. Run verification: `bash scripts/verify.sh` and, if routes/views/checkout changed, `bash scripts/verify.sh full`.
8. Ask the `reviewer` agent to review the diff. Fix blockers.
9. Only if verification passes: set the item `passing`, fill `evidence` with the commit hash or command output. Never mark `passing` by feel.
10. Update `claude-progress.md` (state, next steps, parked) and `DECISIONS.md` if you decided something.
11. Clean-exit checklist (`docs/Workflow.md` §5), then commit with `Fxx: <what>`.

## If verification fails
Execute -> observe failure -> attribute a layer (instructions, tools, environment, state, feedback) -> fix that layer -> re-run. Append the failure to `docs/harness-failures.md`.

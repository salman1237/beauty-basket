#!/usr/bin/env bash
# Stop hook: before the agent declares the session done, run the cheap static layer and make sure
# progress was recorded if code changed. exit 2 sends the message back to the agent instead of stopping.
input="$(cat)"
active="$(printf '%s' "$input" | node -e 'let s="";process.stdin.on("data",d=>s+=d).on("end",()=>{try{console.log(JSON.parse(s).stop_hook_active?"1":"0")}catch(e){console.log("0")}})' 2>/dev/null)"
[ "$active" = "1" ] && exit 0   # already retried once; never loop

cd "$(dirname "$0")/../.." || exit 0
git rev-parse --is-inside-work-tree >/dev/null 2>&1 || exit 0

changed="$(git status --porcelain | grep -vE 'claude-progress\.md|DECISIONS\.md|feature_list\.json|^\?\? docs/|^.. docs/' | wc -l | tr -d ' ')"
[ "$changed" = "0" ] && exit 0   # nothing but docs/state changed

out="$(bash scripts/verify.sh static 2>&1)"; rc=$?
if [ $rc -ne 0 ]; then
  printf 'ERROR  static verification failed, so the work is not done\nWHY    %s\nFIX    fix the FAIL lines, re-run: bash scripts/verify.sh\n' "$(echo "$out" | grep -A2 FAIL | head -12)" >&2
  exit 2
fi

if ! git status --porcelain | grep -qE 'claude-progress\.md'; then
  printf 'ERROR  code changed but claude-progress.md was not updated\nWHY    the next session starts with amnesia and will redo or undo your work\nFIX    update claude-progress.md (state, next steps, parked items) and feature_list.json evidence, then finish\n' >&2
  exit 2
fi
exit 0

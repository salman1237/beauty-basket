#!/usr/bin/env bash
# PreToolUse(Bash): hard rules the agent cannot ignore. exit 2 = blocked, stderr is shown to the agent.
# Input: JSON on stdin with tool_input.command. Needs node (already required by the project).
input="$(cat)"
cmd="$(printf '%s' "$input" | node -e 'let s="";process.stdin.on("data",d=>s+=d).on("end",()=>{try{console.log(JSON.parse(s).tool_input.command||"")}catch(e){console.log("")}})' 2>/dev/null)"
[ -z "$cmd" ] && exit 0

block() { # block "what" "why" "fix"
  printf 'ERROR  %s\nWHY    %s\nFIX    %s\n' "$1" "$2" "$3" >&2
  exit 2
}

shopt -s nocasematch
# Destructive database commands
if [[ "$cmd" =~ artisan[[:space:]]+(migrate:fresh|migrate:reset|migrate:rollback|db:wipe) ]]; then
  block "destructive database command: ${BASH_REMATCH[1]}" "it drops or reverts real tables; the local DB holds the legacy store's data and migrations are forward-only (docs/Rules.md)" "write a new forward migration, or ask the owner to run it manually on a throwaway DB"
fi
if [[ "$cmd" =~ (drop[[:space:]]+(database|table)|truncate[[:space:]]+table) ]]; then
  block "destructive SQL (${BASH_REMATCH[1]})" "irreversible data loss" "ask the owner; use a migration for schema changes"
fi
# Recursive deletes and history rewrites
if [[ "$cmd" =~ (^|[;&|[:space:]])rm[[:space:]]+(-[a-z]*r[a-z]*f|-[a-z]*f[a-z]*r|--recursive) ]]; then
  block "recursive delete (rm -rf)" "can erase uploads (1.6 GB), vendor or the repo" "delete specific files by name, or ask the owner"
fi
if [[ "$cmd" =~ git[[:space:]]+push.*(--force|[[:space:]]-f([[:space:]]|$)) ]]; then
  block "force push" "rewrites shared history" "use a normal push or a new branch"
fi
if [[ "$cmd" =~ git[[:space:]]+(reset[[:space:]]+--hard|clean[[:space:]]+-[a-z]*f) ]]; then
  block "git reset --hard / clean -f" "discards uncommitted work" "use git stash, or revert specific files"
fi
# Secrets: never print or copy .env or local env overrides
#   (regexes live in variables: bash mis-parses ';&' and quotes inside [[ =~ ]] literals)
re_env='(cat|type|less|more|head|tail|grep|rg|sed|awk|cp|mv|curl|Get-Content)[^|;&]*([[:space:]]|/|\\)\.env([[:space:]"'"'"']|$)'
re_envlocal='(cat|type|head|tail|cp|mv|Get-Content)[^|;&]*env\.local\.sh'
if [[ "$cmd" =~ $re_env ]] || [[ "$cmd" =~ $re_envlocal ]]; then
  block "command touches .env / env.local.sh" "they hold database and mail credentials (docs/Risks.md R-2)" "ask the owner for a specific non-secret value, or read .env.example"
fi
# Never stage forbidden artefacts
addcmd="${cmd//.env.example/}"   # .env.example is meant to be committed
if [[ "$cmd" =~ git[[:space:]]+add ]] && [[ "$addcmd" =~ (\.env|\.sql|\.zip|storage/app/public|error_log|vendor/|node_modules/|public/build) ]]; then
  block "git add of a forbidden path" "secrets, dumps, zips, uploads, vendor and build output must not be committed (docs/Risks.md R-4)" "stage specific source files by name"
fi
if [[ "$cmd" =~ git[[:space:]]+add[[:space:]]+(-A|--all|\.)([[:space:]]|$) ]]; then
  block "blanket git add" "can sweep in dumps/uploads if .gitignore drifts" "stage by explicit path, e.g. git add docs/ app/ modules/Product"
fi
exit 0

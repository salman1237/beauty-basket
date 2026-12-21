#!/usr/bin/env bash
# Start the app locally. Reads scripts/env.local.sh (gitignored) for DB and URL overrides,
# so the production values in .env are never used by accident.
set -u
cd "$(dirname "$0")/.." || exit 1
[ -f scripts/env.local.sh ] && . scripts/env.local.sh
PORT="${PORT:-8000}"
echo "Serving http://127.0.0.1:${PORT}  (admin: /admin/login). Ctrl+C to stop."
exec "${PHP:-php}" artisan serve --host=127.0.0.1 --port="$PORT"

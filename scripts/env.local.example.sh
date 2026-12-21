#!/usr/bin/env bash
# Copy to scripts/env.local.sh (gitignored) and adjust. Process-level env vars beat .env in Laravel,
# so this keeps local settings away from the production-looking .env.
# NOTE: do not set an empty DB_PASSWORD here; Windows/PowerShell drops empty env vars and Laravel
# would silently fall back to .env. Create a local DB user with a throwaway password instead
# (see docs/Local_Setup.md).
export APP_ENV=local
export APP_DEBUG=true
export APP_URL=http://localhost:8000
export DB_HOST=127.0.0.1
export DB_PORT=3306
export DB_DATABASE=beauty_basket
export DB_USERNAME=bb_local
export DB_PASSWORD=bb_local_pw

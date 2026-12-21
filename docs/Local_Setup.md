# Local Setup

Read when: the app does not start, or you are on a new machine. Verified on Windows 10 with XAMPP (PHP 8.2.12, MariaDB 10.4.32), Node 22.

## TL;DR
```powershell
# 1. Start MariaDB (XAMPP control panel, or:)
Start-Process C:\xampp\mysql\bin\mysqld.exe -ArgumentList "--defaults-file=C:\xampp\mysql\bin\my.ini","--standalone" -WindowStyle Hidden
# 2. In Git Bash
bash init.sh            # checks tools, creates scripts/env.local.sh, runs verification
bash scripts/serve.sh   # http://localhost:8000
```

## Why there are env overrides
The checked-out `.env` contains the **previous client's production** settings (production DB credentials, `APP_URL=https://raahaan.com`). We do not edit or read it. Laravel prefers real process environment variables over `.env`, so `scripts/env.local.sh` exports local values (`DB_*`, `APP_URL`, `APP_ENV=local`, `APP_DEBUG=true`) before running artisan, the server and verification.

## Database
Local server: XAMPP MariaDB on `127.0.0.1:3306`, `root` without a password (XAMPP default).
The production DB user does not exist locally, so create a throwaway local user:
```powershell
$env:Path += ";C:\xampp\mysql\bin"
mysql -h127.0.0.1 -uroot -e "CREATE USER IF NOT EXISTS 'bb_local'@'localhost' IDENTIFIED BY 'bb_local_pw'; CREATE USER IF NOT EXISTS 'bb_local'@'127.0.0.1' IDENTIFIED BY 'bb_local_pw'; CREATE DATABASE IF NOT EXISTS beauty_basket CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci; GRANT ALL ON beauty_basket.* TO 'bb_local'@'localhost'; GRANT ALL ON beauty_basket.* TO 'bb_local'@'127.0.0.1'; FLUSH PRIVILEGES;"
```
This is the default in `scripts/env.local.example.sh`.

**On the machine where this repo was prepared** the legacy database `skoder_fleet_raahaan` (98 tables, 116 products, 18 orders, 3 users, 64 BD districts) already existed locally, and a user `fleet_local` / `fleet_local_pw` was created for it. Its `scripts/env.local.sh` points there. That data belongs to the previous client; use it only to explore, and move Beauty Basket onto its own clean DB (ticket F25, Risks R-5).

### Getting a clean Beauty Basket DB
- Option A (recommended): run the web installer on an empty DB. Set `APP_INSTALLED=false`, open `/install`, then run migrations; or
- Option B: import a private dump shared out of band, then `php artisan migrate` to apply newer migrations.
Never commit the dump.

## Gotchas
| Symptom | Cause | Fix |
|---------|-------|-----|
| `SQLSTATE[HY000] [1045] Access denied for user 'root'` although you set `DB_PASSWORD=''` | PowerShell cannot hold an empty env var, so Laravel falls back to `.env` | use a DB user with a non-empty password (above) |
| `Unable to connect` on :8000 right after start | the PHP built-in server is still booting | wait a few seconds and retry; first requests are slow with cold caches |
| Storefront has no CSS/JS | `public/build` missing (gitignored) | `npm ci && npm run build` |
| Images 404 | `public/storage` symlink missing or uploads absent (they are not in git) | `php artisan storage:link`; uploads are not available from git, use seeders |
| MariaDB exits immediately when started from a script | crash recovery after unclean shutdown | start it once in the foreground (`--console`) to see the log, then retry |
| `mysql` not found in Git Bash | not on PATH | `export PATH="$PATH:/c/xampp/mysql/bin"` |

## Ports
App `8000`, MariaDB `3306`. Change the app port with `PORT=8080 bash scripts/serve.sh` and `BASE_URL=http://127.0.0.1:8080 bash scripts/verify.sh full`.

## Admin access
The admin login is `/admin/login`. Credentials live in the DB (legacy data); create a fresh admin for Beauty Basket through the installer. Never write credentials into docs or commits.

## Deploy helpers (replaces the removed `/cpanel-setup` route, H2)
Run these from a shell on the server, never through an HTTP route:
```bash
php artisan optimize:clear     # caches
php artisan storage:link       # public/storage symlink
```
The old one-off "fix media paths in `files.path`" script is retired; it was specific to the RAAHAAN migration.

### After changing translations or running new migrations
Run `php artisan optimize:clear`, otherwise stale caches can keep serving English strings on `/bn` pages. New admin permissions are granted to the first (Admin) role by migrations (see `modules/User/Database/Migrations/*grant_new_permissions*`); other roles must be ticked in the Roles screen.

### Optional shopping assistant (F21)
Off by default. Set `ASSISTANT_ENABLED=true` in the environment to show the chat widget. With no `ANTHROPIC_API_KEY` it answers from catalogue/FAQ search only and makes no external call. With a key it sends only the visitor's question plus matched product names, prices and FAQ text to the Claude API (never account, order or contact data). The route `assistant/ask` is rate limited (15/min). Optional `ASSISTANT_MODEL` overrides the default model.

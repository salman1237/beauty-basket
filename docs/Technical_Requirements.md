# Technical Requirements

Read when: adding a dependency or changing the environment.

## Runtime
| Item | Required | Notes |
|------|----------|-------|
| PHP | `^8.1` (composer `platform` pinned to 8.1.0) | Local XAMPP runs 8.2.12 (ZTS). Extensions: `gd` (required), `intl`, `mbstring`, `pdo_mysql`, `curl`, `zip`, `fileinfo`. |
| Laravel | 10.48.x | `laravel/framework ^10.0` |
| DB | MySQL 5.7+/MariaDB 10.4+ | local: XAMPP MariaDB 10.4.32. `Schema::defaultStringLength(191)` is set. |
| Node | 18+ (local 22.19) | Vite 5, Vue 2.7.16 (admin), Alpine 3 (storefront), Sass 1.77.6 |
| Cache/session/queue | file / file / sync | Redis optional (`predis`). No queue worker today: emails/SMS run inline. |
| Web server | Apache (cPanel) with `.htaccess`; `php artisan serve` for dev | |

## Key packages (do not swap without a DECISION entry)
`nwidart/laravel-modules ^10`, `cartalyst/sentinel` (auth, via config), `astrotomic` translatable, `mcamara/laravel-localization`, `silviolleite/laravelpwa` (PWA), `spatie/laravel-sitemap`, `yajra/laravel-datatables-oracle` (admin tables), `algolia` (search, optional), `guzzlehttp/guzzle`, `jackiedo/dotenv-editor` (installer only), `swayok/alternative-laravel-cache`.
Dev: `pestphp/pest ^2.34`, `nunomaduro/phpinsights`, `laravel/tinker`, debugbar, query-detector. **These are not installed in the current `vendor/`** (production install). To get tests: `composer install` (with dev).

## Environment variables (names only; values live in `.env`, never in git)
`APP_ENV, APP_DEBUG, APP_CACHE, APP_INSTALLED, APP_URL, APP_KEY, DB_*, CACHE_DRIVER, SESSION_DRIVER, QUEUE_DRIVER, FILESYSTEM_DRIVER=public_storage, MAIL_*, REDIS_*, AWS_*, SCOUT_QUEUE, DEBUGBAR_ENABLED`.
Rule: every new variable is added to `.env.example` with a safe placeholder in the same commit.

## Commands (single source: `scripts/verify.sh`, `init.sh`)
| Purpose | Command |
|---------|---------|
| Bootstrap | `bash init.sh` |
| Serve | `bash scripts/serve.sh` |
| Static checks | `bash scripts/verify.sh static` (PHP lint of changed files, composer validate, JSON validity of `feature_list.json`) |
| Runtime checks | `bash scripts/verify.sh runtime` (artisan boots, DB reachable, no pending migrations, route list builds) |
| Full | `bash scripts/verify.sh full` (adds HTTP smoke of key URLs) |
| Migrate | `php artisan migrate` (forward only) |
| Clear caches | `php artisan optimize:clear` |
| Assets | `npm run build` / `npm run dev` |
| Tests (when dev deps installed) | `vendor/bin/pest` |

## Dependency policy
1. Prefer what the framework or an existing package already does.
2. A new Composer/NPM package needs: a reason, licence check, last-release date, and a `DECISIONS.md` line.
3. Pin to a compatible range; commit `composer.lock` / `package-lock.json` changes with the dependency.
4. Never add a package that phones home, requires a licence server, or injects scripts.

## Build & deploy notes
- Production target is shared cPanel hosting (see `.htaccess`, `public/.htaccess`). Document root must be `public/`.
- `public/build` is built on the dev machine (or CI) and uploaded; it is not in git.
- After deploy: `php artisan migrate --force`, `php artisan storage:link`, `php artisan optimize:clear`. **Do not** use the `/cpanel-setup` route (unauthenticated; scheduled for removal, see Risks).

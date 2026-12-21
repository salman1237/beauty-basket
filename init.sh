#!/usr/bin/env bash
# One command to a working, verified environment. Safe to re-run.
#   bash init.sh
set -u
cd "$(dirname "$0")" || exit 1
PHP="${PHP:-php}"
say() { printf '\n== %s\n' "$1"; }
die() { printf '\nERROR  %s\nWHY    %s\nFIX    %s\n' "$1" "$2" "$3"; exit 1; }

say "tools"
command -v "$PHP" >/dev/null 2>&1 || die "php not found" "the app and all checks need PHP >= 8.1" "install XAMPP or PHP and add it to PATH (XAMPP: C:\\xampp\\php)"
"$PHP" -r 'exit(version_compare(PHP_VERSION,"8.1.0",">=")?0:1);' || die "PHP too old" "composer.json requires ^8.1" "install PHP 8.1+"
echo "php $("$PHP" -r 'echo PHP_VERSION;')"
command -v node >/dev/null 2>&1 && echo "node $(node -v)" || echo "node missing (only needed for npm run build and the JSON checks)"
command -v git  >/dev/null 2>&1 && echo "git  $(git --version | cut -d' ' -f3)"  || echo "git missing"
command -v composer >/dev/null 2>&1 && echo "composer present" || echo "composer missing (only needed if vendor/ is absent)"

say "dependencies"
if [ ! -f vendor/autoload.php ]; then
  command -v composer >/dev/null 2>&1 || die "vendor/ is missing and composer is not installed" "PHP dependencies are required" "install composer, then: composer install"
  composer install --no-interaction || die "composer install failed" "see output above" "fix the reported package/extension problem"
else
  echo "vendor/ present"
fi
if [ ! -d node_modules ]; then
  echo "node_modules/ missing: run 'npm ci' only if you need to rebuild assets (public/build is gitignored and may also be missing)"
fi
[ -d public/build ] || echo "public/build/ missing: run 'npm ci && npm run build' to get CSS/JS"

say "local environment"
if [ ! -f scripts/env.local.sh ]; then
  cp scripts/env.local.example.sh scripts/env.local.sh
  echo "created scripts/env.local.sh from the example. Edit DB_* to match your local database (docs/Local_Setup.md)."
else
  echo "scripts/env.local.sh present"
fi
[ -f .env ] || echo ".env missing: copy .env.example to .env and fill APP_KEY (php artisan key:generate)"

say "verification (static + runtime)"
bash scripts/verify.sh
rc=$?
if [ $rc -ne 0 ]; then
  echo
  echo "Environment is NOT ready. Most common cause: MySQL is not running."
  echo "XAMPP: start MySQL from the control panel, or see docs/Local_Setup.md."
  exit $rc
fi

say "ready"
echo "Run the app:   bash scripts/serve.sh"
echo "Full check:    bash scripts/verify.sh full   (with the app running)"
echo "Next step:     read claude-progress.md"

#!/usr/bin/env bash
# Single verification entry point. Three layers (see docs/Workflow.md):
#   static   syntax, JSON, repo hygiene, WIP rule         (cheap, least information)
#   runtime  app boots, DB reachable, migrations applied   (needs MySQL running)
#   full     static + runtime + HTTP smoke of key pages    (needs `bash scripts/serve.sh` running)
# Usage: bash scripts/verify.sh [static|runtime|full]      default: static + runtime
set -u
cd "$(dirname "$0")/.." || exit 1
[ -f scripts/env.local.sh ] && . scripts/env.local.sh

PHP="${PHP:-php}"
BASE_URL="${BASE_URL:-http://127.0.0.1:8000}"
LAYER="${1:-default}"
FAILS=0
WARNS=0

pass() { printf '  PASS  %s\n' "$1"; }
warn() { WARNS=$((WARNS+1)); printf '  WARN  %s\n' "$1"; }
fail() { # fail "what" "why" "fix"
  FAILS=$((FAILS+1))
  printf '  FAIL  %s\n' "$1"
  [ -n "${2:-}" ] && printf '        WHY   %s\n' "$2"
  [ -n "${3:-}" ] && printf '        FIX   %s\n' "$3"
}

in_git() { git rev-parse --is-inside-work-tree >/dev/null 2>&1; }

changed_files() { # modified + untracked, excluding deleted
  in_git || return 0
  { git diff --name-only --diff-filter=d HEAD 2>/dev/null; git ls-files --others --exclude-standard 2>/dev/null; } | sort -u
}

layer_static() {
  echo "[1/3] static checks"

  if ! command -v "$PHP" >/dev/null 2>&1; then
    fail "php not found" "verification needs the PHP CLI" "add PHP 8.1+ to PATH (XAMPP: C:\\xampp\\php) or set PHP=/path/to/php"
    return
  fi

  # PHP syntax: first-party app code + any changed php file
  local bad=0 f
  while IFS= read -r f; do
    out=$("$PHP" -l "$f" 2>&1) || { bad=1; fail "syntax error in $f" "$out" "fix the parse error, then re-run"; }
  done < <({ find app routes database config -name '*.php' -type f 2>/dev/null; changed_files | grep -E '\.php$' | grep -vE '\.blade\.php$'; } | sort -u | while read -r p; do [ -f "$p" ] && echo "$p"; done)
  [ $bad -eq 0 ] && pass "php -l on app/ routes/ database/ config/ + changed files"

  # JSON state files
  if command -v node >/dev/null 2>&1; then
    for j in feature_list.json .claude/settings.json; do
      [ -f "$j" ] || continue
      node -e "JSON.parse(require('fs').readFileSync('$j','utf8'))" 2>/dev/null && pass "$j is valid JSON" || fail "$j is not valid JSON" "agents and hooks read it" "fix the syntax"
    done
    # WIP = 1 and only valid states
    node -e '
      const f=JSON.parse(require("fs").readFileSync("feature_list.json","utf8")).features;
      const ok=["not_started","active","passing","blocked"];
      const bad=f.filter(x=>!ok.includes(x.state)).map(x=>x.id);
      const act=f.filter(x=>x.state==="active").map(x=>x.id);
      if(bad.length){console.log("BADSTATE "+bad.join(","));process.exit(2)}
      if(act.length>1){console.log("WIP "+act.join(","));process.exit(3)}
      const noProof=f.filter(x=>x.state==="passing"&&!x.evidence).map(x=>x.id);
      if(noProof.length){console.log("NOPROOF "+noProof.join(","));process.exit(4)}
    ' 2>/dev/null
    case $? in
      0) pass "feature_list.json: WIP <= 1, states valid, passing items have evidence";;
      2) fail "feature_list.json has an invalid state" "allowed: not_started, active, passing, blocked" "correct the state values";;
      3) fail "more than one feature is active" "WIP = 1: attention split means nothing passes end to end" "finish or block the extra active feature";;
      4) fail "a passing feature has no evidence" "only a passing verification command may move a feature to passing" "record the commit/command output in 'evidence'";;
      *) fail "feature_list.json could not be checked" "" "run: node -e \"JSON.parse(require('fs').readFileSync('feature_list.json','utf8'))\"";;
    esac
  else
    warn "node not found; skipped JSON and WIP checks"
  fi

  # Repo hygiene: forbidden files must never be tracked or staged
  if in_git; then
    tracked=$(git ls-files | grep -v '^storage/app/public/\.gitignore$' | grep -E '(^|/)\.env($|\.[^e])|\.sql$|\.zip$|(^|/)error_log$|^storage/app/public/.+|^vendor/|^node_modules/|^public/build/' | head -5)
    if [ -n "$tracked" ]; then
      fail "forbidden files are tracked by git" "$(echo "$tracked" | tr '\n' ' ')" "git rm --cached <file> and make sure .gitignore covers it (docs/Risks.md R-4)"
    else
      pass "no secrets, dumps, zips, uploads, vendor or build output tracked"
    fi
    # Debug leftovers: only lines ADDED since the last commit (upstream FleetCart code has its own, not our concern)
    if git rev-parse --verify HEAD >/dev/null 2>&1; then
      pat='\b(dd|dump|var_dump|ray)\(|console\.log\('
      leftovers=$({ git diff HEAD -U0 --diff-filter=d -- '*.php' '*.js' '*.vue' | grep -E '^\+[^+]' | grep -E "$pat";
                    git ls-files --others --exclude-standard -- '*.php' '*.js' '*.vue' | grep -vE '^(vendor|node_modules)/' | xargs -r grep -nE "$pat" 2>/dev/null; } | head -5)
      [ -n "$leftovers" ] && fail "debug code in lines you added" "$leftovers" "remove dd()/dump()/var_dump()/console.log before committing" || pass "no debug leftovers in added lines"
    else
      warn "no commits yet; debug-leftover check starts after the baseline commit"
    fi
  else
    warn "not a git repository; skipped hygiene checks"
  fi

  # Dangerous route must not come back unauthenticated
  if grep -qE "cpanel-setup" routes/web.php 2>/dev/null; then
    warn "routes/web.php still exposes /cpanel-setup (unauthenticated). Ticket H2, docs/Risks.md R-3"
  else
    pass "no /cpanel-setup route"
  fi

  # Production pointers in the local .env (boolean only, never prints values)
  if [ -f .env ] && grep -qiE 'raahaan\.com' .env; then
    warn ".env still points at the previous client's production URL (docs/Risks.md R-2)"
  fi
}

layer_runtime() {
  echo "[2/3] runtime checks"
  command -v "$PHP" >/dev/null 2>&1 || { fail "php not found" "" "set PHP=/path/to/php"; return; }
  [ -f vendor/autoload.php ] || { fail "vendor/ is missing" "dependencies are not installed" "composer install"; return; }

  v=$("$PHP" artisan --version 2>&1) && pass "artisan boots: $(echo "$v" | sed 's/\x1b\[[0-9;]*m//g')" || { fail "artisan does not boot" "$v" "read the exception; check .env, vendor/, bootstrap/cache"; return; }

  m=$("$PHP" artisan migrate:status 2>&1); rc=$?
  if [ $rc -ne 0 ]; then
    fail "database is not reachable or migrate:status failed" "$(echo "$m" | tail -3 | sed 's/\x1b\[[0-9;]*m//g')" "start MySQL (XAMPP), then check DB_* via scripts/env.local.sh (docs/Local_Setup.md)"
    return
  fi
  pending=$(echo "$m" | sed 's/\x1b\[[0-9;]*m//g' | grep -c 'Pending')
  [ "$pending" -eq 0 ] && pass "database reachable, no pending migrations" || fail "$pending pending migration(s)" "code expects tables/columns that are not in this DB" "php artisan migrate   (forward only)"

  if [ -x vendor/bin/pest ]; then
    if out=$("$PHP" vendor/bin/pest 2>&1); then pass "pest tests pass ($(echo "$out" | grep -E '^\s+Tests:' | sed 's/^ *//'))"; else fail "pest tests failed" "$(echo "$out" | grep -v DEPRECATED | tail -15 | tr '\n' ' ')" "run: vendor/bin/pest"; fi
  else
    warn "vendor/bin/pest missing (composer install without --no-dev)"
  fi
  r=$("$PHP" artisan route:list --json 2>/dev/null | head -c 2 )
  [ "$r" = "[{" ] && pass "route list builds" || fail "route:list failed" "a provider or route file throws on boot" "run: php artisan route:list and read the exception"
}

http_check() { # path expected_status [must_contain]
  local path="$1" want="$2" needle="${3:-}" tmp code
  tmp=$(mktemp)
  code=$(curl -sL -o "$tmp" -w '%{http_code}' --max-time 120 "$BASE_URL$path" 2>/dev/null || echo 000)
  if [ "$code" != "$want" ]; then
    fail "GET $path -> $code (wanted $want)" "$( [ "$code" = 000 ] && echo "server not reachable at $BASE_URL" || head -c 200 "$tmp" | tr '\n' ' ')" "$( [ "$code" = 000 ] && echo "start it: bash scripts/serve.sh" || echo "open $BASE_URL$path and read the error; storage/logs/laravel.log has the trace")"
  elif [ -n "$needle" ] && ! grep -qi -- "$needle" "$tmp"; then
    fail "GET $path ok but body lacks '$needle'" "page rendered without the expected content" "check the view/section that should render it"
  else
    pass "GET $path -> $code${needle:+ and contains '$needle'}"
  fi
  rm -f "$tmp"
}

redirect_check() { # path expected_status  (no redirect following: protected admin routes must answer 302, never 500)
  local path="$1" want="$2" code
  code=$(curl -s -o /dev/null -w '%{http_code}' --max-time 120 "$BASE_URL$path" 2>/dev/null || echo 000)
  if [ "$code" = "$want" ]; then pass "GET $path -> $code (auth gate, no redirect followed)"
  else fail "GET $path -> $code (wanted $want)" "protected admin route did not behave as an auth gate" "storage/logs/laravel.log has the trace"; fi
}

json_check() { # path needle  (GET with Accept: application/json, follow redirects)
  local path="$1" needle="$2" tmp code
  tmp=$(mktemp)
  code=$(curl -sL -H 'Accept: application/json' -o "$tmp" -w '%{http_code}' --max-time 120 "$BASE_URL$path" 2>/dev/null || echo 000)
  if [ "$code" != 200 ]; then fail "GET $path (json) -> $code" "$(head -c 200 "$tmp" | tr '\n' ' ')" "storage/logs/laravel.log has the trace"
  elif ! grep -q -- "$needle" "$tmp"; then fail "GET $path (json) lacks '$needle'" "the listing JSON does not contain the expected data" "run: php artisan beauty-basket:demo"
  else pass "GET $path (json) contains '$needle'"; fi
  rm -f "$tmp"
}

layer_full() {
  echo "[3/3] end-to-end HTTP smoke ($BASE_URL)"
  if ! curl -s -o /dev/null --max-time 10 "$BASE_URL/" 2>/dev/null && ! curl -s -o /dev/null --max-time 120 "$BASE_URL/" 2>/dev/null; then
    fail "app is not running at $BASE_URL" "full verification needs a live server" "bash scripts/serve.sh (in another terminal), then re-run"
    return
  fi
  http_check "/" 200 "<title>"
  http_check "/products" 200
  http_check "/admin/login" 200 "login"
  http_check "/bd-districts" 200 "Cumilla"
  http_check "/cart" 200
  http_check "/cpanel-setup" 404
  # F25/F04: demo catalogue and attribute filters (needs: php artisan beauty-basket:demo)
  http_check "/products/elle-18-nail-pops-nail-polish" 200 "Elle 18 Nail Pops"
  json_check "/products?category=skincare" "Skin Concern"
  # F05: card CTA text + quick-view endpoint + card label in listing JSON
  http_check "/products" 200 "Preview Shades/Sizes"
  json_check "/products/elle-18-nail-pops-nail-polish/quick-view" "Crimson Pop"
  json_check "/products?category=makeup" "6 Shades"
  # F06: variant picker on a seeded multi-shade product
  http_check "/products/elle-18-nail-pops-nail-polish" 200 "All Variants"
  # F07/F08: tabs, Buy Now, FAQ accordion + FAQPage JSON-LD
  http_check "/products/cetaphil-gentle-skin-cleanser-125ml" 200 "Benefits"
  http_check "/products/cetaphil-gentle-skin-cleanser-125ml" 200 "Buy Now"
  http_check "/products/cetaphil-gentle-skin-cleanser-125ml" 200 "How to use"
  # F09: flash-deal campaigns
  http_check "/offers" 200
  http_check "/flash-deals/definitely-not-a-campaign" 404
  # F10: brands index with taglines, brand page, header brands panel
  http_check "/brands" 200 "Cetaphil"
  http_check "/brands" 200 "brands-panel"
  http_check "/brands/cetaphil/products" 200 "Cetaphil"
  # F11: listing facets and filters (brand multi-select, rating, shade, counts)
  json_check "/products" '"facets"'
  json_check "/products?brand=cetaphil,matrix" "matrix-mega-smooth"
  json_check "/products?rating=4" '"facets"'
  json_check "/products?shade=Crimson%20Pop" "elle-18-nail-pops"
  # F12: SEO text + FAQ accordion on category and brand pages
  http_check "/categories/hair-care/products" 200 "listing-seo-text"
  http_check "/categories/hair-care/products" 200 "FAQPage"
  http_check "/brands/matrix/products" 200 "listing-faq"
  # F13: home sections (brand tiles, dermatologist and promo tiles are switched off in the admin by the owner, 2026-12-29)
  for sec in home-slider bb-category-circles bb-new-arrivals bb-best-sellers bb-popular-brands bb-brand-marquee; do
    http_check "/" 200 "$sec"
  done
  # F14: order tracking page
  # F24: admin inventory reports sit behind auth (302), never 500
  redirect_check "/admin/reports/low-stock" 302
  redirect_check "/admin/stock" 302
  redirect_check "/admin/reports/profit" 302
  redirect_check "/admin/reports/near-expiry" 302
  # F26: the POS sits behind auth
  redirect_check "/admin/pos" 302
  # The owner does not offer free delivery: no promise of it in the page body (the JS translation keys in <script> do not count)
  if curl -sL --max-time 120 "$BASE_URL/cart" | grep -q 'class="free-shipping-bar"'; then
    fail "cart shows the free-delivery bar" "free_shipping_enabled is on" "switch Free Shipping off in admin > Settings, or drop this check if the owner now offers it"
  else
    pass "cart does not promise free delivery"
  fi
  # F22: shoe size chart + size filter
  http_check "/products/patent-bow-slingback-kitten-heels" 200 "btn-order-now"
  http_check "/products/patent-bow-slingback-kitten-heels" 200 "Size Chart"
  http_check "/products/patent-bow-slingback-kitten-heels" 200 "size-chart-modal"
  # Footwear catalogue (php artisan beauty-basket:catalogue): category, colour x size cards, size filter
  http_check "/categories/footwear/products" 200 "Footwear"
  json_check "/products?category=footwear" "Colours"
  json_check "/products?size=38" "ribbon-bow-pointed"
  # F20: dark mode toggle + pre-paint theme script
  http_check "/categories" 200 "/categories/womens-sandals/products"
  http_check "/categories" 200 "category-card-photo"
  http_check "/" 200 "theme-toggle"
  http_check "/" 200 "bb-theme"
  # F19: Bangla locale
  http_check "/bn" 200 "lang=\"bn\""
  http_check "/bn/cart" 200 "আমার কার্ট"
  http_check "/bn/login" 200 "সাইন ইন"
  # F18: appointment request form
  http_check "/appointments/new" 200 "ap-concern"
  # F17: reviews histogram + verified badge
  http_check "/products/cetaphil-gentle-skin-cleanser-125ml" 200 "histogram-row"
  http_check "/account/loyalty" 200 "Login"
  http_check "/products/elle-18-nail-pops-nail-polish" 200 "product-qa-form\|qa-question\|Q&amp;A"
  http_check "/track-order" 200 "Track your order"
  http_check "/" 200 "branding/beauty-basket-logo-2.png"
  http_check "/" 200 "https://wa.me/880"
  if curl -sL --max-time 120 "$BASE_URL/" | grep -qE "RAAHAAN|BanglaDragon"; then
    fail "home page still shows the previous brand" "RAAHAAN/BanglaDragon text found" "run: php artisan beauty-basket:brand, then grep the view for hard-coded names"
  else
    pass "home page has no RAAHAAN/BanglaDragon text"
  fi
  # Two shops (php artisan beauty-basket:shops): each lists the products of its subcategories.
  http_check "/" 200 "/categories/shariks-vogue/products"
  json_check "/categories/shariks-vogue/products" "patent-bow-slingback"
  json_check "/categories/beauty-basket/products" "matrix-mega-smooth"
  http_check "/products/patent-bow-slingback-kitten-heels" 200 "/categories/shariks-vogue/products'>"
  # Soft-404 (known defect H7): unknown URLs currently return 200 with a "Page Not Found" body.
  # Warning until feature H7 is `passing` in feature_list.json, then a hard failure (the check turns itself on).
  if node -e 'const f=JSON.parse(require("fs").readFileSync("feature_list.json","utf8")).features.find(x=>x.id==="H7");process.exit(f&&f.state==="passing"?0:1)' 2>/dev/null; then
    http_check "/definitely-not-a-page-$$" 404
    http_check "/products/definitely-not-a-product-$$" 404
  else
    code=$(curl -sL -o /dev/null -w "%{http_code}" --max-time 120 "$BASE_URL/definitely-not-a-page-$$" 2>/dev/null || echo 000)
    if [ "$code" = 404 ]; then pass "unknown URL returns 404 (H7 can be marked passing)"; else warn "unknown URL returns $code, not 404 (soft-404, ticket H7)"; fi
  fi
}

case "$LAYER" in
  static)  layer_static ;;
  runtime) layer_runtime ;;
  full)    layer_static; layer_runtime; layer_full ;;
  default) layer_static; layer_runtime ;;
  *) echo "usage: bash scripts/verify.sh [static|runtime|full]"; exit 64 ;;
esac

echo
if [ $FAILS -eq 0 ]; then
  echo "VERIFY OK ($LAYER) with $WARNS warning(s)"
  exit 0
else
  echo "VERIFY FAILED ($LAYER): $FAILS failure(s), $WARNS warning(s)"
  exit 1
fi

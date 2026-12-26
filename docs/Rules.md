# Rules

Read when: writing **any** code. These are enforced by hooks where possible, by review otherwise.

## Always
1. **Verify before done.** `bash scripts/verify.sh` must be green. For UI/route/checkout changes also run `bash scripts/verify.sh full` and look at the page (screenshot or `curl` the URL).
2. **One feature at a time.** The `active` item in `feature_list.json` is the only thing you build. Anything else goes to *Parked* in `claude-progress.md`.
3. **Read before you edit.** Open the file and its neighbours; copy the module's existing pattern. Do not invent helpers/APIs: grep for them first.
4. **Use the file tools to write files** (not shell heredocs): the Bash hook scans command text for `.env`/dump paths and will block innocent heredocs (`harness-failures.md` #9).
5. **Small, reviewable diffs.** Touch only what the task needs. Read your own diff (`git diff`) before reporting done.
6. **Errors that teach.** New validation/guard messages say what is wrong, why, and how to fix it.

## Database
- Forward-only migrations in `modules/<Module>/Database/Migrations/` (or `database/migrations/` for project-wide). Name: `YYYY_MM_DD_HHMMSS_<verb>_<thing>.php`. Never edit one that has run anywhere; add a new one.
- Every `up()` has a working `down()`.
- Never `migrate:fresh|reset|rollback` against a DB with real data, and never `db:wipe`. The hook blocks them.
- Add new product fields as nullable (or with defaults) so existing 116 products keep working.
- Translatable text goes to `*_translations`; add the attribute to the entity's `$translatedAttributes`.

## PHP / Laravel
- PSR-12, strict-ish typing on new code (`declare(strict_types=1)` not required in modules, but type-hint parameters and returns).
- Controllers thin; logic in services/entities. Validate in `FormRequest` classes (`Http/Requests`).
- Use Eloquent/query builder bindings only. No string-concatenated SQL.
- Authorisation: admin routes sit behind the admin middleware group and permission keys in `Config/permissions.php`. Add a permission when you add an admin screen.
- Never `dd()`, `dump()`, `var_dump()`, `ray()` or `Log::debug` leftovers in committed code.
- Do not add routes that run artisan, mutate files, or change data without auth + CSRF.

## Frontend (storefront)
- Blade + Alpine.js components; SCSS in `Resources/assets/public/sass`. New JS is a component under `js/components` or `js/pages/...` registered through the existing `main.js` pattern.
- All text via `trans('module::file.key')`, with keys in `en` **and** `bn`.
- Use design tokens from `docs/Design_Reference.md` (CSS variables), not hard-coded hex values.
- Accessibility: images need `alt`, controls need labels, contrast >= 4.5:1, focus visible.
- Never edit `public/build/`; run `npm run build` (or `npm run dev` with Vite) to regenerate.
- Product images: always `loading="lazy"` below the fold, explicit width/height or aspect-ratio to avoid layout shift.

## Money, stock, orders
- Currency is BDT. Format with the existing `Money` helpers / `format_price()`; never concatenate "৳".
- Stock changes only via `Cart::reduceStock()` / `restoreStock()`, `Order/Services/PosOrderService.php` and the admin order status change.
- Website orders are created only by `Checkout/Services/OrderService.php`, orders entered by staff only by `Order/Services/PosOrderService.php`.

## Security & privacy
- No secrets in git. `.env`, tokens, bKash credentials, SMS keys: environment only.
- Do not log customer phone, address or TrxID. Do not render them to unauthenticated users.
- Escape output (`{{ }}`); `{!! !!}` only for sanitized admin-authored HTML.

## Git
- Branch per feature: `feat/F07-product-ingredients-tab`. Commit message: `F07: add ingredients tab to product page`.
- Commit only verified work. Do not commit generated files, dumps, uploads, zips.
- Never `git push --force`, never rewrite shared history.

## Tests
- New behaviour gets a test (Pest) when the dev dependencies are installed (`composer install` without `--no-dev`); otherwise the feature's verification command must be an HTTP/CLI check in `scripts/verify.sh`.
- Never weaken or delete a test to make a build pass.
- Repeated review comments become checks (add to `scripts/verify.sh` or a hook).

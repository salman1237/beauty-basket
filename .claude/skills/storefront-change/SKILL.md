---
name: storefront-change
description: Change the public storefront UI (home sections, product card, product page, listing filters, header/footer, checkout). Use for any Blade/Alpine/SCSS work in modules/Storefront, to match the perfectobd.com-style design with our own branding.
---

# Storefront change recipe

Stack: **Blade + Alpine.js + SCSS, built by Vite** into `public/build` (gitignored). Design source: `docs/Design_Reference.md` and `docs/design-reference/*.png`. Do not copy the reference site's logo, art or copy.

## Where things live (`modules/Storefront/Resources`)
| What | Path |
|------|------|
| Layout, header, footer | `views/public/layout.blade.php`, `views/public/layouts/*` |
| Home sections | `views/public/home/sections/*.blade.php`, composed in `home/index.blade.php`, toggled by `storefront_*_enabled` settings |
| Product card | `views/public/partials/product_card.blade.php` (Alpine `ProductCard`) |
| Product page | `views/public/products/show.blade.php` + `show/*` (gallery, variations, tabs) |
| Listing + filters | `views/public/products/index/*`, JS `assets/public/js/pages/products/index/main.js` |
| Checkout | `views/public/checkout/create*.blade.php`, `assets/public/js/pages/checkout/create/main.js` |
| Styles | `assets/public/sass/**` (pages/, components/, layouts/) |
| Alpine components | `assets/public/js/components/*`, `mixins/ProductMixin.js` |

## Steps
1. Read the nearest existing partial and copy its pattern (Alpine `x-data`, translation helpers, `$data` conventions).
2. Strings: `trans('storefront::...')` with keys in `lang/en` **and** `lang/bn`. No hard-coded text.
3. Style with CSS variables from the design tokens, not raw hex. Mobile-first; check 360, 768, 1440 px.
4. Accessibility: alt text, labels, focus ring, contrast >= 4.5:1, 44 px touch targets.
5. Rebuild: `npm run build` (or `npm run dev` for HMR). Never edit `public/build`.
6. Verify with the real thing: `bash scripts/serve.sh`, open the page, and run `bash scripts/verify.sh full`. Add an `http_check` for the new section's visible text to `scripts/verify.sh`.
7. Take a before/after screenshot when the change is visual and note the path in `claude-progress.md`.

## Pitfalls seen in this codebase
- `{!! !!}` for admin HTML only; everything else `{{ }}`.
- Product JSON for Alpine comes from entity accessors (`$appends` in `Product`); if you add an accessor, add it to `$appends` or the card will not see it.
- Home product rows load via the `storefront/*` JSON endpoints, so a section needs both the Blade partial and a controller/route.
- Caches: after provider or setting changes run `php artisan optimize:clear`.

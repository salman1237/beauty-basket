# Non-Functional Requirements

Read when: touching speed, safety, scale, SEO, accessibility. Each item states a measurable target and how to check it.

## Performance
| ID | Target | Check |
|----|--------|-------|
| NFR-P1 | Home and listing pages: server response (TTFB) p95 < 600 ms on the target host; LCP < 2.5 s on mid-range mobile over 4G | Lighthouse mobile run, `curl -w '%{time_starttransfer}'` |
| NFR-P2 | Listing page does not issue N+1 queries (query count < 40 per page at 24 products) | enable `QUERY_DETECTOR_ENABLED=true` locally |
| NFR-P3 | Product images served as WebP/AVIF thumbnails (<= 120 KB for cards), lazy-loaded below the fold, with fixed aspect ratio (CLS < 0.1) | Lighthouse |
| NFR-P4 | JS budget on storefront < 250 KB gzip initial; no jQuery plugins added to storefront | `npm run build` size report |
| NFR-P5 | Cache homepage sections and category counts (file/Redis cache, invalidated on product/category save) | manual + test |
| NFR-P6 | Local `/` renders within 5 s cold (first hits on this dev machine were slow while caches were cold and were not timed; measure and record the baseline in `claude-progress.md`) | `scripts/verify.sh full` |

## Reliability and operations
- NFR-R1: Checkout never creates an order without reducing stock atomically; payment/shipping failure leaves cart intact.
- NFR-R2: Nightly DB backup + weekly uploads backup; restore steps documented and rehearsed once before launch.
- NFR-R3: Errors logged to `storage/logs`; admin sees a health check page (DB, cache, storage link, disk space).
- NFR-R4: Queue emails/SMS (switch `QUEUE_DRIVER` from `sync` to `database`) so a slow SMS gateway cannot stall checkout. **Target before launch.**
- NFR-R5: Uptime target 99.5% on shared hosting; deploy is `migrate --force` + cache clear with no downtime longer than 1 minute.

## Security and privacy
- NFR-S1: No secrets in git; `.env` permission-protected on server; `APP_DEBUG=false` and `APP_ENV=production` in prod.
- NFR-S2: Remove/lock the unauthenticated `/cpanel-setup` route and delete `check_logo.php` from deploys (Risks R-3).
- NFR-S3: CSRF on every state-changing request; rate limit login, order tracking lookup and Q&A posting.
- NFR-S4: Passwords hashed (bcrypt via Sentinel); admin accounts require strong passwords; admin URL protected by permission middleware.
- NFR-S5: No personal data in logs (name, phone, address, TrxID). PII fields encrypted at rest only if the client requires it; at minimum DB access is least-privilege (not `root`).
- NFR-S6: Security headers on prod: HSTS, `X-Content-Type-Options`, `Referrer-Policy`, a Content-Security-Policy that allows only the CDNs we use.
- NFR-S7: Dependencies audited (`composer audit`, `npm audit`) before each release; no known critical issues.
- NFR-S8: Uploads validated by mime/extension, stored outside executable paths.

## Accessibility and usability
- NFR-A1: WCAG 2.1 AA: contrast >= 4.5:1 for text (note the reference site's light-blue primary on white needs checking; use the darker `primary-700` for text), keyboard navigable, visible focus, alt text, form labels.
- NFR-A2: Touch targets >= 44 px on mobile; mobile-first layouts at 360, 390, 768, 1024, 1440 px.
- NFR-A3: Bangla text renders correctly (web font loaded, `lang="bn"` attribute, line-height >= 1.6).

## SEO
- NFR-E1: Server-rendered HTML for all catalogue pages (no content that needs JS to appear for crawlers).
- NFR-E2: Unique title/description per product, category, brand, page; canonical URLs; `hreflang` for en/bn; JSON-LD for Product, BreadcrumbList, FAQPage, Organization.
- NFR-E3: Sitemap regenerated nightly; `robots.txt` blocks cart/checkout/account.
- NFR-E4: Clean slugs; redirect old slugs after rename (FleetCart does not do this out of the box; add if slugs change).

## Maintainability
- NFR-M1: Custom code isolated in new modules or clearly marked files; changes to core files are listed in `docs/Architecture.md` §5.
- NFR-M2: `bash scripts/verify.sh` green on every commit; CI (GitHub Actions) runs it on push once the repo is on GitHub.
- NFR-M3: Every migration reversible; every setting key documented in `Functional_Requirements.md` or the admin tab that owns it.
- NFR-M4: A new developer or a fresh agent session can start, test, see progress and pick the next step in under 10 minutes (**rebuild cost**, measure it and record in `claude-progress.md`).

## Compliance and business
- NFR-C1: Licence: a legitimate FleetCart licence is held for this client before go-live (Risks R-1).
- NFR-C2: Cosmetics labelling: show expiry/batch note, ingredients, country of origin, and "authentic" claims only for products the client can substantiate.
- NFR-C3: Bangladesh legal pages present: Terms, Privacy, Shipping, Refund, Trade License.

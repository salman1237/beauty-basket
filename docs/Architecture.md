# Architecture

Read when: changing structure, adding a module, or hunting for where code lives.

## 1. Shape of the system
A **modular Laravel 10 monolith** (FleetCart 4.5.3, `nwidart/laravel-modules`). One database, one deploy.

```
Browser ──> public/index.php ──> Laravel (routes/web.php + each module's Routes/)
                                   │
          Blade views (Storefront) ┤  Alpine.js components, SCSS -> Vite -> public/build
          Admin panel (Admin)      ┤  Vue 2 + Blade, DataTables
                                   │
          Module services/entities ┴──> MySQL/MariaDB (+ file cache, file sessions)
```

## 2. Layers (the rule is: dependencies point down)
| Layer | Where | May call |
|-------|-------|----------|
| HTTP (controllers, requests, middleware) | `modules/*/Http/` | services, entities |
| Domain services / managers | `modules/*/Services`, `Cart/`, `Payment/GatewayManager`, `Shipping/ShippingMethodManager` | entities |
| Entities (Eloquent) + concerns | `modules/*/Entities` | DB only |
| Views | `modules/*/Resources/views` | view helpers, `trans()`, entity accessors |
| Assets | `modules/*/Resources/assets` | built by Vite |

Controllers stay thin. Business rules (stock, coupons, tax, shipping, order creation) live in services (`Checkout/Services/OrderService.php`, `Cart/*`).

## 3. Repository layout
```
app/                     FleetCart bootstrap code: installer, licence, BD models (BdDistrict, BdThana)
bootstrap/cache/         per-module cache files (generated; do not edit)
config/                  Laravel + module config (modules.php enables modules)
database/migrations/     project-level migrations (BD tables live here)
database/seeders/        BdDistrictThanaSeeder (source: 514_Upozila_Election_Office.pdf)
modules/<Name>/          one folder per feature; see §4
public/                  web root. build/ (generated), storage -> storage/app/public (symlink)
routes/web.php           install, licence, and the unsafe `cpanel-setup` route (see Risks)
storage/app/public/media uploaded product images (1.6 GB locally; never in git)
docs/ .claude/ scripts/  harness
```

### A module (`modules/Product` as the example)
```
Admin/        admin tables, tabs, panels         Config/        permissions, assets
Database/     Migrations/, Seeders/               Entities/      Eloquent models (+ Concerns/)
Http/         Controllers/, Requests/             Providers/     ServiceProvider (boot, views, routes)
Resources/    views/, lang/en/, assets/           Routes/        admin.php, public.php
Filters/ Repositories/ Services/ Transformers/    module.json    name, alias, priority, providers
```
Modules are enabled in `modules.json`. Module migrations run with `php artisan migrate` (module paths are registered by their providers).

## 4. Module map (38 modules)
| Group | Modules |
|-------|---------|
| Catalogue | Product, Category, Brand, Attribute, Variation, Option, Tag, Media, Review, Compare |
| Selling | Cart, Checkout, Order, Payment, Shipping, Tax, Currency, Coupon, FlashSale, Transaction |
| Content & marketing | Storefront, Slider, Menu, Page, Blog, Meta, Newsletter, Contact, Sms |
| Customers | Account, User, Address |
| Platform | Core, Support, Setting, Admin, Translation, Report |

## 5. Where the existing customisations live (from the previous RAAHAAN project)
| Concern | Files |
|---------|-------|
| BD districts/thanas | `app/Models/BdDistrict.php`, `BdThana.php`, 3 migrations dated `2026_04_29_*`, `BdDistrictThanaSeeder`, `modules/Storefront/Http/Controllers/BdLocationController.php`, routes `bd-districts`, `bd-districts/{id}/thanas` |
| Order fields `billing_district`, `billing_thana`, `bkash_transaction_id` | migration `..._add_bd_fields_to_orders_table`, `Checkout/Services/OrderService.php`, `Order/Http/Requests/StoreOrderRequest.php`, admin order partial |
| bKash (manual TrxID) | `Payment/Gateways/Bkash.php`, `PaymentServiceProvider`, settings tab `bkash.blade.php` |
| Shipping zones | `Shipping/Providers/ShippingServiceProvider.php` registers `inside_dhaka`, `outside_dhaka`, `shop_pickup` (+ upstream `free_shipping`, `local_pickup`, `flat_rate`); settings tabs in `Setting` |
| Checkout UI | `Storefront/.../checkout/create*.blade.php`, `create/main.js`, `create/main.scss` |
| Search/filter tweaks | `Product/Filters/QueryStringFilter.php`, `ProductSearch.php`, storefront `products/index/filter.blade.php`, `ProductMixin.js` |
| Deployment hacks | `routes/web.php` `cpanel-setup`, `check_logo.php` (root) |

## 6. Cross-cutting mechanics you must respect
- **Settings** are DB-backed key/values read with `setting('key')`; storefront sections are toggled by `storefront_*_enabled` settings (`Storefront/Admin/StorefrontTabs.php`).
- **Translations**: models using `Translatable` store text in `*_translations` tables; UI strings live in `modules/*/Resources/lang/<locale>/`.
- **Shipping/Payment** are plug-in registries: register a `Method`/gateway in a provider's `boot()`, gated by a setting.
- **Home page** is composed of section partials in `Storefront/Resources/views/public/home/sections/`, fed by `Storefront/Http/Controllers/*ProductController` JSON endpoints.
- **Caching**: file cache; `APP_CACHE=true` in `.env`; module manifests in `bootstrap/cache/*_module.php`. After changing providers/modules run `php artisan optimize:clear`.
- **Install state**: `APP_INSTALLED=true` skips the web installer; `RedirectToInstallerIfNotInstalled` middleware otherwise redirects.
- **Licence checks** are short-circuited (see Risks).

## 7. Target additions for Beauty Basket
New code goes in **new modules** where possible so core files stay diff-clean:
| New module | Purpose | FR |
|------------|---------|----|
| `Appointment` | dermatologist consultation booking | FR-14 |
| `Loyalty` | points earn/redeem | FR-12 |
| `ProductQa` | product questions and staff answers | FR-11 |
| `OrderTracking` | public order tracking page | FR-13 |
| `Assistant` (optional, phase 3) | AI shopping assistant widget | FR-18 |
Everything else is an extension of existing modules (see `Gap_Analysis.md`). Scaffold with `php artisan` commands provided in `app/Console/Commands/ScaffoldModuleCommand.php` / `ScaffoldEntityCommand.php`.

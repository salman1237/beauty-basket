# Design Reference: perfectobd.com

Read when: doing any storefront UI work. Captured on 2026-12-21 (public pages only, no login). Screenshots are in `docs/design-reference/` (full-page, rendered by headless Edge; lazy images may appear blank in places).

| File | What it shows |
|------|---------------|
| `home-desktop.png` (1440 px) | Whole home page, every section |
| `home-mobile.png` (390 px) | Mobile home |
| `category-skin-desktop.png` | Listing page with filter sidebar and 4-col grid |
| `product-lipstick-desktop.png` / `product-lipstick-mobile.png` | Product page with 18 shades, tabs, Q&A, reviews |
| `brand-imagic-desktop.png` | Brand page |
| `flash-deal-clearance-desktop.png` | Campaign landing page |
| `categories-all-desktop.png` | All-categories page |

> These are **references for layout and behaviour**, not assets. Do not copy their logo, photos, banner art, product copy or brand text into Beauty Basket. Produce our own.

## 1. Site structure observed
```
/                         home
/category/{slug}          listing (makeup, skin, hair, mom-and-baby, personal-care, men, + sub-categories e.g. lipstick, serum-and-essence)
/categories               all categories
/brand/{slug}             brand listing (+ ?page=&limit=)
/product/{slug}           product
/flash-deals/{slug}       campaigns: k-beauty-sale, clearance-sale, winter-collection
/offers  /wishlist  /dashboard  /pages/{contact-us|faq|...}  blog  track order  skin concern
```
Beauty Basket mapping: keep FleetCart URLs (`/products/{slug}`, `/categories/{slug}/products`, `/brands/{slug}/products`) and add the missing `/flash-deals/{slug}`, `/offers`, `/track-order`. If SEO parity matters, add 301 aliases.

## 2. Home page sections (top to bottom)
1. **Utility bar** (blue): "Follow us on" + Facebook/YouTube/Instagram/TikTok icons; right: *Get App*, *Store Location*, *Help*.
2. **Header**: wordmark logo, *Brands* button, rounded search field (pill, light-blue border), dark-mode toggle, Wishlist (count badge), Bag (count badge), account icon.
3. **Nav row**: Makeup, Skin, Hair, Mom & Baby, Personal Care, Men; right-aligned pills: *K-Beauty Sale* (pink), *Clearance Sale* (red), *Winter Sale* (navy), fully rounded.
4. **Hero carousel** with prev/next arrows, dots, the neighbouring slides peek at the left edge. Image-only slides linking to a campaign or brand.
5. **Four brand tiles** (SKIN1004, medicube, SHEGLAM, IMAGIC): equal-width rounded cards with art.
6. **New Arrivals**: 5-up grid. Card = image, `NEW` pink badge, unit label, 2-line name, stars + count, price + strike, CTA.
7. **Best Sellers**: same card on a full-width soft pink/peach photographic background strip.
8. **Explore Popular Category**: circular product-cluster icons with a blue pill label overlapping the bottom (SERUM & ESSENC, CLEANSER & FAC, SUNSCREEN, HAIR, TONER, MOM & BABY). *View all >* link at right.
9. **Today's Best Offer**: 3 campaign cards (art, title, subtitle, arrow button).
10. **Popular Brands**: 4-up cards (logo, name, one-line tagline clamp, arrow button), *View all >*.
11. **Dermatologist Support**: navy hero card, doctors photo, text, *Book an Appointment* button.
12. **Three promo tiles**: Daily Sunscreen Essentials, Color Your Confidence, Your Glow Your Serum; pastel backgrounds + model photo + *VIEW ALL* chip.
13. **Footer**: 4 trust badges row, then 4 columns (Top Categories, Quick Link, Help, Policy), Download Our App, Payment Method, Stay Connected, copyright.
14. **Floating**: right-edge dark tab "0 Items / ৳0.00" (bag), bottom-right round chat/assistant button, bottom-centre AI search pill.

## 3. Listing page
- Breadcrumb `Home > Categories > Skin`.
- Left sidebar (~22% width): **FILTER BY** + clear icon; collapsible groups with +/- icons: **Price** (dual slider + Min/Max inputs), **Categories** (checkbox + count + chevron for children), **Brand**, **Rating**, **Colors**, **Skin Concern**, **Skin Type**.
- Right: result bar "**1697 Results Found** | Sort by [Select]", active-filter chip (`Category: Skin`), **4-column** grid (about 24 cards visible in the capture; brand URLs carry `?page=1&limit=12`), pagination.
- Below grid: long-form SEO copy, sub-category explainer, **FAQ accordion** (8 questions on the Skin page).

## 4. Product page
- Breadcrumb; left gallery (large image + 5 visible thumbnails, scroll for 10+), right info column.
- Info: brand (blue) | category; H1 name; **Country: China**; stars + "(5 Reviews)"; price **৳280** + struck **৳450** + pink chip **Save ৳170.00**; description 4-line clamp + *See more*.
- **Shade selector**: label "801 Peach Pink" (blue, with caret) and "All Variants: (18)"; 18 round swatches (selected has dark ring + check) wrapping into 2 rows.
- Actions row: qty stepper `- 1 +`, **Add to Bag** (solid blue), **Buy Now** (outlined blue), heart button.
- Loyalty strip (pale yellow): "Earn upto 1 points on this purchase. Learn More".
- Trust card (pale orange): 100% genuine Product, 24/7 Hours Support, Delivery within 1-3 Days, barcode number.
- Tabs (pill style, active = dark): **Description | Ingredients | How to use | FAQ | Q&A**. The panel shows all sections stacked; FAQ is an accordion (+/- icons, Bangla + English); Q&A shows asked question, asker, date, and staff answer in a green-tinted card; "Login or Register to ask a question" notice.
- **Benefits** card (bilingual).
- **Rating & Reviews (5)**: big "5.0", stars, 5 horizontal bars (5 to 1); review cards with name, verified tick, "3 weeks ago", stars, text; customer photos as avatars.
- **Similar Products** carousel (same card).
- Mobile: single column, gallery above (see `product-lipstick-mobile.png`). A sticky bottom Add-to-Bag bar was **not checked** on the reference; Beauty Basket should still add one (P1).

## 5. Design tokens (measured from the live CSS)
| Token | Value | Use |
|-------|-------|-----|
| `--site-primary-600` | `#278ecd` | Buttons, links, top bar, price emphasis |
| `--site-primary-500` | `#3498db` | Hover/accents |
| `--site-primary-700` | `#1c6a9a` | **Use for text on white** (higher contrast) |
| `--site-primary-50..300` | `#ebf5fb`, `#d6eaf8`, `#aed6f1`, `#85c1e9` | Backgrounds, borders, focus rings |
| Neutral scale | `#f5f6f7 #e6e8ec #caced5 #99a1af #6a7282 #4a5565 #364153 #1e2939 #101828 #030712` | `--site-gray-50 ... 900` |
| Text | `#0a0a0a` on `#fff` | |
| Destructive | `#e40014` | |
| Pills | pink `rgb(248,24,148)`, red `rgb(216,25,39)`, navy `rgb(13,71,161)` | Campaign pills (fully rounded, white text 14 px) |
| Radius | base `0.625rem` (10 px); buttons `6 px`; pills `9999px` | |
| Button (primary) | bg `#278ecd`, white, 14 px / 600, height 36 px, radius 6 px | **Add to Bag** |
| Button (secondary) | transparent, 1 px `#278ecd` border + text, radius 6 px | **Preview Shades/Sizes**, **Buy Now** |
| Font | **Instrument Sans** (Latin), body 16 px; add a Bangla face (Noto Sans Bengali) | |
| Badges | `NEW` pink small rounded; `% OFF` purple/violet small rounded | |
| Shadows | very light, cards mostly border + radius | |

For Beauty Basket pick **our own palette** (client to confirm). A beauty-appropriate default is proposed below; keep the same *structure* of tokens so themes swap by changing CSS variables only.
```
--bb-primary-600: #c2185b   /* rose, CTAs */
--bb-primary-700: #8e1043   /* text on white */
--bb-primary-50:  #fdf0f5
--bb-accent:      #1c1b3a   /* deep navy for banners */
--bb-success:     #1b8a5a
--bb-warning-bg:  #fff4d6
```
(These are proposals, not the client's brand. Validate contrast >= 4.5:1.)

## 6. Behaviours to replicate
Observed: CTA switching, variant-count labels, shade swatches, sticky bag tab, bilingual blocks. **Targets we propose** (not observed on the reference): shareable `?variant=` URL, disabled/struck-through out-of-stock swatches.

| Behaviour | Notes |
|-----------|-------|
| Card CTA switches by variant count | single variant -> *Add to Bag*; multi -> *Preview Shades* / *Preview Sizes* |
| Variant badge text | `N Shades`, `N Sizes`, or the unit (`100ml`) when single |
| Selecting shade updates image, name, price, stock, and URL hash | shareable `?variant=` |
| Filters update grid without full reload, URL stays shareable | existing `ProductIndex` Alpine/AJAX does this; extend |
| Sticky mini-bag tab | opens bag drawer |
| Out-of-stock | disabled swatch with strike-through; card shows "Out of stock" |
| Bilingual content blocks | Bangla and English paragraphs stacked in the same tab |

## 7. What not to copy
Logos, brand names/imagery, banner art, product photos, customer reviews, Q&A text, copy, the "Perfecto" name. The AI assistant and the dermatologist feature are *ideas*, to be built independently.

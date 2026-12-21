# Functional Requirements

Read when: building a feature. **Each FR-n maps to one or more items in `feature_list.json`** (Fxx). Items are sized to one session ("shopper can preview shades from the product card", not "build shades").
Priority: **P0** launch blocker, **P1** launch-nice, **P2** after launch. Source: `perfectobd.com` (see `Design_Reference.md`) + the client's cosmetics & shoes catalogue.

Status legend: `exists` = FleetCart already does it, only needs config/reskin; `extend` = change existing code; `new` = new module/code.

## FR-1 Branding and storefront shell (P0, extend)
- Replace RAAHAAN identity: logo, favicon, PWA icons, theme colour, store name, contact, social links, copyright.
- Header: top utility bar (social icons, Get App, Store Location, Help), logo, **Brands** menu button, search, dark-mode toggle, wishlist with count, bag with count, account.
- Category nav (Makeup, Skin, Hair, Mom & Baby, Personal Care, Men, **Shoes**) plus coloured campaign pills linked to flash deals.
- Footer: 4 trust badges (nationwide shipping, 24/7 support, 100% authentic, order tracking), link columns (Top categories, Quick links, Help, Policy), Download App, payment method logos.
- Floating mini-cart tab ("N Items / ৳total") on desktop.

## FR-2 Cosmetics catalogue data model (P0, extend)
- Product fields: `unit_label` (e.g. `100ml`, `170gm`), `country_of_origin`, `barcode`, `expiry_note`; translatable `ingredients`, `how_to_use`, `benefits`.
- Attribute sets (filterable): **Skin Type** (oily, dry, combination, sensitive, normal), **Skin Concern** (acne, dark spots, pores, dullness, ageing, hair fall...), **Finish** (matte, glossy, dewy), **Gender** (women, men, kids), **Origin**. Final list confirmed by client.
- Variations: **Shade** (colour or image swatch + shade code and name, e.g. `801 Peach Pink`), **Size/Volume** (text), shoe **Size** (text) and **Colour**.
- Category tree: Makeup (Face, Eyes, Lips -> Lipstick, Lip liner, Lip gloss...), Skin (Serum & Essence, Cleanser & Facewash, Sunscreen, Toner, Moisturiser, Lip care, Body care), Hair, Mom & Baby, Personal Care, Men, **Footwear** (Men, Women, Kids; Sneakers, Running, School...).
- Admin can bulk-edit and import products (CSV) including the new fields.

## FR-3 Product card (P0, extend)
- Shows: image, `NEW` badge (new_from/new_to), `% OFF` badge, unit/variant label (`18 Shades`, `3 Sizes`, `100ml`), name (2-line clamp), star rating with count, price + struck-through old price, wishlist and compare actions.
- Primary action is **Add to Bag** for single-variant products and **Preview Shades / Preview Sizes** for multi-variant products.
- **Preview** opens a quick-view with swatches, selected shade name/code, qty and Add to Bag, without leaving the listing.

## FR-4 Product page (P0, extend)
- Breadcrumb, gallery with thumbnails; selecting a shade swaps the gallery image to that variant's image.
- Brand link and category link, country of origin, star rating with review count.
- Price block with **"Save ৳X"** chip; short description with *See more*.
- Variant picker: swatch grid, selected shade name, **"All Variants: (N)"**; out-of-stock variants shown disabled.
- Qty stepper, **Add to Bag**, **Buy Now** (straight to checkout), wishlist, share.
- Loyalty line "Earn up to N points on this purchase" (needs FR-12).
- Trust box: 100% genuine, 24/7 support, delivery within 1-3 days, barcode.
- Tabs: **Description, Ingredients, How to use, FAQ, Q&A**; **Benefits** block; reviews with rating histogram, "verified purchase" badge and photo (optional); **Similar products** carousel.
- Shoes: size picker + **size chart** modal (FR-9).

## FR-5 Listing, search and filters (P0, extend)
- Sidebar filters: price slider with min/max inputs, categories with counts, brand, rating, colour/shade, skin concern, skin type (and shoe size). Each is collapsible; **Clear filters**.
- "N results found", sort (relevance, newest, price asc/desc, best selling, discount), pagination or infinite scroll (keep pagination for SEO).
- Active-filter chips, e.g. `Category: Skin`.
- Category/brand pages have an SEO block below the grid: intro text, sub-category links, FAQ accordion.
- Search: type-ahead suggestions (products, brands, categories), typo tolerance if Algolia/Scout is enabled; log search terms (exists).

## FR-6 Home page (P0, extend)
Sections, in order: hero slider (with peek of neighbouring slides) -> 4 brand banner tiles -> **New Arrivals** -> **Best Sellers** (with promo background banner) -> **Explore Popular Category** (circular icons) -> **Today's Best Offer** (flash-deal cards) -> **Popular Brands** (logo + tagline) -> **Dermatologist Support** banner -> 3 promo tiles -> footer. Each section is toggled and ordered from admin Storefront settings.

## FR-7 Brands (P0, extend)
- Brand index and brand page with logo, banner, **tagline**, product grid + filters.
- Header "Brands" button opens an A-Z / featured brand panel.

## FR-8 Flash deals and campaigns (P0, extend)
- **Multiple named campaigns** (K-Beauty Sale, Clearance Sale, Winter Sale) each with landing page `/flash-deals/{slug}`, banner, end time countdown, product list, own discount rules. FleetCart supports one active campaign today.
- Campaign pills in the header, "Today's Best Offer" cards on home, `/offers` page lists active campaigns.

## FR-9 Shoes vertical (P0, extend)
- Size variation (EU/UK/BD sizes), colour variation with swatches, gender/age categories, **size chart** per category or product, stock per size.
- Filters: size, colour, brand, price, gender. Product page uses the same template as cosmetics.

## FR-10 Cart and checkout (P0, exists + extend)
- Keep: bag drawer, coupons, BD district/thana pickers, inside/outside Dhaka shipping, shop pickup, COD, bKash TrxID.
- Add: **Buy Now**, free-shipping progress bar ("Spend ৳X more for free delivery"), guest checkout with phone-first form (name, phone, district, thana, address), order notes, estimated delivery "1-3 days".
- Validation: BD mobile number format `01[3-9]XXXXXXXX`; required district/thana for non-pickup.
- Confirmation page and SMS/email with order number and tracking link.

## FR-11 Product Q&A (P1, new `ProductQa`)
- Logged-in shoppers ask a question on a product; staff answer from admin; answered Q&A shown publicly with date and responder name ("Perfecto"-style). Moderation queue and email notification.

## FR-12 Loyalty points (P1, new `Loyalty`)
- Earn points per BDT on delivered orders; show "Earn up to N points" on product page and cart; redeem as discount at checkout; ledger in account; admin adjustments; configurable earn/redeem rates; expiry optional.

## FR-13 Order tracking (P0, new `OrderTracking`)
- Public page `/track-order` (order number + phone), status timeline (placed, confirmed, packed, shipped, delivered, cancelled/returned), courier name and tracking number, account order page uses the same component.

## FR-14 Dermatologist appointments (P2, new `Appointment`)
- "Book an Appointment" CTA; form (name, phone, concern, preferred date/time, optional photo); admin queue with status; confirmation SMS/email. Scheduling provider/doctor availability to be confirmed by client.

## FR-15 Reviews (P0, extend)
- Rating histogram (5-1 bars), verified-purchase badge (order contains product), optional photos, helpful vote (P2), admin moderation (exists), account "my reviews" (exists).

## FR-16 Content pages and SEO (P0, extend)
- Pages: About, Contact/Store Location, FAQ, Terms, Shipping & Delivery, Refund & Return, Privacy, Trade License, Join Our Team, Skin Concern guide, Offers, New Arrivals, Blog.
- Per-page meta title/description, Open Graph, canonical, JSON-LD `Product` + `BreadcrumbList` + `FAQPage`, sitemap (exists), `robots.txt`.

## FR-17 Localisation (P0, extend)
- English + Bangla switcher; translatable product/category/brand/page content; Bangla number/currency display option (৳, "টাকা"); Bangla web font (e.g. Noto Sans Bengali) with fallback.

## FR-18 AI shopping assistant (P2, new `Assistant`, optional)
- Floating chat widget: recommends products by skin type/concern/budget from the catalogue, answers delivery/return FAQs, hands off to WhatsApp/phone. Only uses catalogue + FAQ data; no customer PII sent to third parties without consent. Built with the Claude API behind a server-side route with rate limiting.

## FR-19 Dark mode (P2, extend)
- Header toggle, persisted in `localStorage`, `prefers-color-scheme` default; tokens in `Design_Reference.md`.

## FR-20 PWA / "Get App" (P1, exists + extend)
- Update manifest/icons/name; "Get App" install prompt in top bar; offline fallback page.

## FR-21 Admin and operations (P0, extend)
- Dashboard cards for new orders, low stock, expiring batches; **low-stock and near-expiry reports**; order status workflow with courier fields; Q&A, appointment, loyalty screens; role permissions for each.

## FR-22 Data migration and seed (P0, new)
- Sanitised seed (no customer PII) with sample cosmetics + shoes catalogue so every environment can run the full flow. Existing 116 footwear products can be kept as shoe samples.

## Out of scope (for now)
Multi-vendor marketplace, native mobile apps, international shipping, subscriptions, ERP/POS integration.

## Open questions for the client
1. Brand name, logo, colours; is it **Beauty Basket** on the storefront?
2. Final category tree and the exact shoe sizes sold (EU/UK).
3. Payment methods at launch (COD, bKash, Nagad, cards) and merchant accounts.
4. Courier partner(s) and delivery fee rules (inside/outside Dhaka rates currently 80/130 BDT defaults).
5. Do you need loyalty points and dermatologist booking at launch?
6. Who writes Bangla copy for products/FAQ, and who photographs shades?
7. Domain, hosting (cPanel or VPS), SMS provider.

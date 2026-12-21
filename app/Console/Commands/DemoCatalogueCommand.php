<?php

namespace FleetCart\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Attribute\Entities\Attribute;
use Modules\Brand\Entities\Brand;
use Modules\Category\Entities\Category;
use Modules\FlashSale\Entities\FlashSale;
use Modules\Media\Entities\File;
use Modules\Product\Entities\Product;
use Modules\Variation\Entities\Variation;

/**
 * Sanitised demo catalogue: fictional brands, generated SVG images, no customer data (F25).
 * Safe to re-run: everything is looked up by slug first.
 */
class DemoCatalogueCommand extends Command
{
    protected $signature = 'beauty-basket:demo';

    protected $description = 'Seed a demo catalogue of cosmetics, skincare and shoes with shades, sizes and brands.';

    private const SHADES = [
        ['Rosewood', '#b5575d', 'রোজউড'], ['Nude Beige', '#d9a58b', 'নুড বেইজ'], ['Berry Wine', '#7b2d4a', 'বেরি ওয়াইন'],
        ['Coral Pop', '#f0705a', 'কোরাল পপ'], ['Mauve Mist', '#a67c8c', 'মভ মিস্ট'], ['Classic Red', '#c1121f', 'ক্লাসিক রেড'],
    ];

    private const SIZES = ['38', '39', '40', '41', '42'];

    private const COLOURS = [['Black', '#111111', 'কালো'], ['Tan', '#b08968', 'ট্যান'], ['White', '#f5f5f5', 'সাদা']];

    public function handle(): int
    {
        $this->call('beauty-basket:brand');

        $brands = $this->brands();
        $cats = $this->categories();

        foreach ($this->products($brands, $cats) as $spec) {
            $this->makeProduct($spec);
        }

        $this->call('beauty-basket:attributes');
        $this->assignAttributes();
        $this->faqs();
        $this->campaigns();
        $this->reviews();
        $this->seoBlocks();
        $this->stockHealth();
        Cache::flush();
        $this->info('Demo catalogue ready: ' . Product::withoutGlobalScopes()->count() . ' products.');

        return self::SUCCESS;
    }

    private function brands(): array
    {
        $out = [];

        foreach ([
            'glowdora' => ['Glowdora', 'গ্লোডোরা', '#d6336c', 'Everyday glow, made simple', 'প্রতিদিনের উজ্জ্বলতা'],
            'seoulskin-lab' => ['SeoulSkin Lab', 'সিওলস্কিন ল্যাব', '#2b8a8a', 'Science-led K-beauty skincare', 'বিজ্ঞানভিত্তিক কে-বিউটি স্কিনকেয়ার'],
            'velvet-luxe' => ['Velvet Luxe', 'ভেলভেট লাক্স', '#7b2d4a', 'Bold colour, velvet finish', 'গাঢ় রঙ, মখমলি ফিনিশ'],
            'stridepro' => ['StridePro', 'স্ট্রাইডপ্রো', '#2d3a8c', 'Comfort that keeps moving', 'আরামদায়ক প্রতিটি পদক্ষেপ'],
        ] as $slug => [$en, $bn, $colour, $taglineEn, $taglineBn]) {
            $brand = Brand::where('slug', $slug)->first();

            if (! $brand) {
                $brand = Brand::create(['slug' => $slug, 'is_active' => 1, 'en' => ['name' => $en, 'tagline' => $taglineEn], 'bn' => ['name' => $bn, 'tagline' => $taglineBn]]);
                $brand->syncFiles([
                    'logo' => [$this->image("demo/brand-{$slug}.svg", $en, $colour, 240, 120)->id],
                    'banner' => [$this->image("demo/brand-{$slug}-banner.svg", $en, $colour, 1200, 300)->id],
                ]);
            }

            if (blank(DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'en'])->value('tagline'))) {
                DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'en'])->update(['tagline' => $taglineEn]);
                DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'bn'])->update(['tagline' => $taglineBn]);
            }

            $out[$slug] = $brand->id;
        }

        return $out;
    }

    private function categories(): array
    {
        $out = [];
        $tree = [
            'makeup' => ['Makeup', 'মেকআপ', ['lips' => ['Lips', 'ঠোঁট'], 'face' => ['Face', 'ফেস'], 'eyes' => ['Eyes', 'চোখ']]],
            'skincare' => ['Skincare', 'স্কিনকেয়ার', ['serums' => ['Serums', 'সিরাম'], 'cleansers' => ['Cleansers', 'ক্লিনজার'], 'sunscreen' => ['Sunscreen', 'সানস্ক্রিন'], 'moisturizers' => ['Moisturizers', 'ময়েশ্চারাইজার']]],
            'hair-care' => ['Hair Care', 'হেয়ার কেয়ার', ['shampoo' => ['Shampoo', 'শ্যাম্পু']]],
            'shoes' => ['Shoes', 'জুতা', ['sneakers' => ['Sneakers', 'স্নিকার্স'], 'sandals' => ['Sandals', 'স্যান্ডেল']]],
        ];
        $position = 0;

        foreach ($tree as $slug => [$en, $bn, $children]) {
            $root = $this->category($slug, $en, $bn, null, ++$position);
            $out[$slug] = $root->id;

            foreach ($children as $childSlug => [$cen, $cbn]) {
                $out[$childSlug] = $this->category($childSlug, $cen, $cbn, $root->id, ++$position)->id;
            }
        }

        return $out;
    }

    private function category(string $slug, string $en, string $bn, ?int $parent, int $position): Category
    {
        return Category::where('slug', $slug)->first() ?: Category::create([
            'slug' => $slug, 'parent_id' => $parent, 'position' => $position,
            'is_searchable' => 1, 'is_active' => 1, 'en' => ['name' => $en], 'bn' => ['name' => $bn],
        ]);
    }

    private function products(array $b, array $c): array
    {
        $cos = fn (string $slug, string $name, string $bn, string $brand, string $cat, int $price, array $extra = []) => $extra + [
            'slug' => $slug, 'name' => $name, 'bn' => $bn, 'brand' => $b[$brand], 'cats' => [$c[$cat], $c[$this->parentOf($cat)]], 'price' => $price,
        ];

        return [
            $cos('matte-lip-crayon', 'Matte Lip Crayon', 'ম্যাট লিপ ক্রেয়ন', 'velvet-luxe', 'lips', 850, ['shades' => 6, 'unit' => '2.5 g', 'origin' => 'Korea', 'new' => true, 'attrs' => ['finish' => 'Matte', 'gender' => 'Women', 'origin' => 'Korea']]),
            $cos('liquid-lipstick-velvet', 'Velvet Liquid Lipstick', 'ভেলভেট লিকুইড লিপস্টিক', 'velvet-luxe', 'lips', 1200, ['shades' => 6, 'unit' => '4 ml', 'origin' => 'France', 'special' => 20, 'attrs' => ['finish' => 'Matte', 'gender' => 'Women', 'origin' => 'France']]),
            $cos('tinted-lip-balm', 'Tinted Lip Balm', 'টিন্টেড লিপ বাম', 'glowdora', 'lips', 450, ['shades' => 3, 'unit' => '4 g', 'origin' => 'Korea', 'attrs' => ['finish' => 'Glossy', 'gender' => 'Women', 'origin' => 'Korea']]),
            $cos('cushion-foundation', 'Cushion Foundation SPF 30', 'কুশন ফাউন্ডেশন SPF ৩০', 'glowdora', 'face', 2200, ['shades' => 4, 'unit' => '15 g', 'origin' => 'Korea', 'new' => true, 'attrs' => ['finish' => 'Dewy', 'skin-type' => 'All Skin Types', 'gender' => 'Women', 'origin' => 'Korea']]),
            $cos('blush-duo', 'Silk Blush Duo', 'সিল্ক ব্লাশ ডুও', 'velvet-luxe', 'face', 1350, ['shades' => 3, 'unit' => '8 g', 'origin' => 'France', 'attrs' => ['finish' => 'Satin', 'gender' => 'Women', 'origin' => 'France']]),
            $cos('volume-mascara', 'Volume Boost Mascara', 'ভলিউম বুস্ট মাসকারা', 'glowdora', 'eyes', 950, ['unit' => '9 ml', 'origin' => 'USA', 'attrs' => ['gender' => 'Women', 'origin' => 'USA']]),
            $cos('vitamin-c-serum', 'Vitamin C Brightening Serum', 'ভিটামিন সি ব্রাইটেনিং সিরাম', 'seoulskin-lab', 'serums', 1850, ['unit' => '30 ml', 'origin' => 'Korea', 'special' => 15, 'new' => true, 'ingredients' => 'Aqua, Ascorbic Acid 15%, Niacinamide, Glycerin, Hyaluronic Acid', 'how' => 'Apply 3-4 drops to clean skin every morning, then moisturiser and sunscreen.', 'benefits' => 'Brightens dark spots, evens skin tone, boosts glow.', 'attrs' => ['skin-type' => 'All Skin Types', 'skin-concern' => 'Dark Spots', 'gender' => 'Unisex', 'origin' => 'Korea']]),
            $cos('niacinamide-serum', 'Niacinamide 10% Serum', 'নিয়াসিনামাইড ১০% সিরাম', 'seoulskin-lab', 'serums', 1450, ['unit' => '30 ml', 'origin' => 'Korea', 'ingredients' => 'Aqua, Niacinamide 10%, Zinc PCA, Panthenol', 'how' => 'Use morning and night after toner.', 'benefits' => 'Minimises pores, controls oil, calms redness.', 'attrs' => ['skin-type' => 'Oily', 'skin-concern' => 'Pores', 'gender' => 'Unisex', 'origin' => 'Korea']]),
            $cos('gentle-foam-cleanser', 'Gentle Foaming Cleanser', 'জেন্টল ফোমিং ক্লিনজার', 'seoulskin-lab', 'cleansers', 780, ['unit' => '150 ml', 'origin' => 'Japan', 'attrs' => ['skin-type' => 'Sensitive', 'skin-concern' => 'Dryness', 'gender' => 'Unisex', 'origin' => 'Japan']]),
            $cos('salicylic-cleanser', 'Salicylic Acne Cleanser', 'স্যালিসিলিক অ্যাকনে ক্লিনজার', 'seoulskin-lab', 'cleansers', 820, ['unit' => '120 ml', 'origin' => 'Korea', 'attrs' => ['skin-type' => 'Oily', 'skin-concern' => 'Acne', 'gender' => 'Unisex', 'origin' => 'Korea']]),
            $cos('daily-sunscreen-spf50', 'Daily Sunscreen SPF 50 PA++++', 'ডেইলি সানস্ক্রিন SPF ৫০', 'glowdora', 'sunscreen', 1100, ['unit' => '50 ml', 'origin' => 'Japan', 'special' => 10, 'attrs' => ['skin-type' => 'All Skin Types', 'skin-concern' => 'Sun Protection', 'gender' => 'Unisex', 'origin' => 'Japan']]),
            $cos('ceramide-moisturizer', 'Ceramide Barrier Moisturizer', 'সেরামাইড ময়েশ্চারাইজার', 'seoulskin-lab', 'moisturizers', 1600, ['unit' => '50 g', 'origin' => 'Korea', 'attrs' => ['skin-type' => 'Dry', 'skin-concern' => 'Dryness', 'gender' => 'Unisex', 'origin' => 'Korea']]),
            $cos('argan-shampoo', 'Argan Oil Shampoo', 'আরগান অয়েল শ্যাম্পু', 'glowdora', 'shampoo', 690, ['unit' => '250 ml', 'origin' => 'India', 'attrs' => ['gender' => 'Unisex', 'origin' => 'India']]),
            [
                'slug' => 'urban-runner-sneaker', 'name' => 'Urban Runner Sneaker', 'bn' => 'আর্বান রানার স্নিকার', 'brand' => $b['stridepro'],
                'cats' => [$c['sneakers'], $c['shoes']], 'price' => 3490, 'sizes' => self::SIZES, 'colours' => self::COLOURS, 'new' => true,
                'attrs' => ['gender' => 'Unisex'],
            ],
            [
                'slug' => 'leather-slide-sandal', 'name' => 'Leather Slide Sandal', 'bn' => 'লেদার স্লাইড স্যান্ডেল', 'brand' => $b['stridepro'],
                'cats' => [$c['sandals'], $c['shoes']], 'price' => 1890, 'sizes' => self::SIZES, 'special' => 25,
                'attrs' => ['gender' => 'Women'],
            ],
        ];
    }

    private function faqs(): void
    {
        $items = [
            'vitamin-c-serum' => [
                ['Can I use it with sunscreen?', 'Yes. Apply it before moisturiser and always finish with sunscreen in the morning.', 'সানস্ক্রিনের সাথে ব্যবহার করা যাবে?', 'হ্যাঁ। ময়েশ্চারাইজারের আগে লাগান এবং সকালে শেষে সানস্ক্রিন ব্যবহার করুন।'],
                ['Is it suitable for sensitive skin?', 'Patch test first. Start with every other day if your skin is sensitive.', 'সংবেদনশীল ত্বকে চলবে?', 'আগে প্যাচ টেস্ট করুন। সংবেদনশীল ত্বকে প্রথমে একদিন পর পর ব্যবহার করুন।'],
            ],
            'niacinamide-serum' => [
                ['How long until I see results?', 'Most people notice smoother skin and fewer breakouts in 4 to 6 weeks.', 'কতদিনে ফল পাব?', 'সাধারণত ৪ থেকে ৬ সপ্তাহে ত্বক মসৃণ হয় ও ব্রণ কমে।'],
            ],
        ];

        foreach ($items as $slug => $faqs) {
            $product = Product::withoutGlobalScopes()->where('slug', $slug)->first();

            if (! $product || $product->faqs()->exists()) {
                continue;
            }

            foreach ($faqs as $position => [$qEn, $aEn, $qBn, $aBn]) {
                $faq = $product->faqs()->create(['position' => $position]);
                $faq->fill(['en' => ['question' => $qEn, 'answer' => $aEn], 'bn' => ['question' => $qBn, 'answer' => $aBn]])->save();
            }
        }
    }

    /** Two live flash-deal campaigns on non-variant products (flash prices apply to those). */
    private function campaigns(): void
    {
        $defs = [
            ['Skincare Week', 'স্কিনকেয়ার সপ্তাহ', 3, ['vitamin-c-serum', 'niacinamide-serum', 'gentle-foam-cleanser', 'ceramide-moisturizer']],
            ['Daily Essentials Deal', 'ডেইলি এসেনশিয়ালস ডিল', 7, ['daily-sunscreen-spf50', 'argan-shampoo', 'volume-mascara', 'salicylic-cleanser']],
        ];

        foreach ($defs as [$en, $bn, $days, $slugs]) {
            if (DB::table('flash_sale_translations')->where('campaign_name', $en)->exists()) {
                continue;
            }

            $sale = FlashSale::create(['en' => ['campaign_name' => $en], 'bn' => ['campaign_name' => $bn]]);
            $rows = [];

            foreach ($slugs as $position => $slug) {
                $product = Product::withoutGlobalScopes()->where('slug', $slug)->first();

                if ($product) {
                    $base = $product->getRawOriginal('price');
                    $rows[$product->id] = ['end_date' => now()->addDays($days)->toDateString(), 'price' => round($base * 0.75), 'qty' => 40, 'position' => $position];
                }
            }

            $sale->products()->sync($rows);
            FlashSale::flushLive();
        }
    }

    private function seoBlocks(): void
    {
        $blocks = [
            ['category_translations', 'category_id', 'serums', 'categories',
                "Serums are lightweight, concentrated treatments that target one concern at a time: dullness, dark spots, pores or dryness. Pick one active, use it consistently for 4 to 6 weeks, and always finish with sunscreen in the morning.",
                "Q: Can I layer two serums?\nA: Yes, apply the thinnest texture first and give each layer a minute to absorb.\n\nQ: Morning or night?\nA: Vitamin C works best in the morning; niacinamide can go morning and night.",
                "সিরাম হালকা, ঘনীভূত ট্রিটমেন্ট যা একটি নির্দিষ্ট সমস্যায় কাজ করে।",
                "Q: দুটি সিরাম একসাথে ব্যবহার করা যাবে?\nA: হ্যাঁ, পাতলা টেক্সচার আগে লাগান।"],
            ['brand_translations', 'brand_id', 'seoulskin-lab', 'brands',
                "SeoulSkin Lab formulates science-led skincare inspired by Korean routines: gentle cleansers, brightening serums and barrier-repair moisturisers.",
                "Q: Are SeoulSkin Lab products authentic?\nA: Yes. Every item is sourced from the brand's authorised distributors.\n\nQ: Is the range suitable for sensitive skin?\nA: Most items are fragrance-free; patch test first.",
                "সিওলস্কিন ল্যাব কোরিয়ান রুটিন থেকে অনুপ্রাণিত বিজ্ঞানভিত্তিক স্কিনকেয়ার তৈরি করে।",
                "Q: পণ্যগুলো কি আসল?\nA: হ্যাঁ, অনুমোদিত ডিস্ট্রিবিউটর থেকে সংগৃহীত।"],
        ];

        foreach ($blocks as [$table, $fk, $slug, $parent, $textEn, $faqEn, $textBn, $faqBn]) {
            $id = DB::table($parent)->where('slug', $slug)->value('id');

            if (! $id || filled(DB::table($table)->where([$fk => $id, 'locale' => 'en'])->value('seo_text'))) {
                continue;
            }

            DB::table($table)->where([$fk => $id, 'locale' => 'en'])->update(['seo_text' => $textEn, 'faq_text' => $faqEn]);
            DB::table($table)->where([$fk => $id, 'locale' => 'bn'])->update(['seo_text' => $textBn, 'faq_text' => $faqBn]);
        }
    }

    /** Fictional reviewers only ("Demo Shopper ..."); no real customer data. */
    private function reviews(): void
    {
        $plan = [
            'vitamin-c-serum' => [5, 5, 4, 5, 3],
            'niacinamide-serum' => [4, 4, 5],
            'matte-lip-crayon' => [5, 4, 4, 2],
            'cushion-foundation' => [3, 4],
            'daily-sunscreen-spf50' => [5, 5, 5, 4],
            'urban-runner-sneaker' => [4, 3, 5, 1],
        ];
        $comments = [5 => 'Absolutely love it, will buy again.', 4 => 'Very good, does what it says.', 3 => 'Decent, but not amazing.', 2 => 'Not for me.', 1 => 'Disappointed with the quality.'];

        foreach ($plan as $slug => $ratings) {
            $id = DB::table('products')->where('slug', $slug)->value('id');

            if (! $id) {
                continue;
            }

            if (DB::table('reviews')->where('product_id', $id)->where('reviewer_name', 'like', 'Demo Shopper%')->exists()) {
                // Fictional demo shoppers A, C, E... are shown as verified so the badge is visible in the demo.
                foreach (array_keys($ratings) as $i) {
                    DB::table('reviews')->where('product_id', $id)->where('reviewer_name', 'Demo Shopper ' . chr(65 + $i))->update(['is_verified' => $i % 2 === 0]);
                }

                continue;
            }

            foreach ($ratings as $i => $rating) {
                DB::table('reviews')->insert([
                    'product_id' => $id, 'reviewer_id' => null, 'rating' => $rating, 'reviewer_name' => 'Demo Shopper ' . chr(65 + $i),
                    'comment' => $comments[$rating], 'is_approved' => 1, 'is_verified' => $i % 2 === 0, 'created_at' => now()->subDays($i + 1), 'updated_at' => now()->subDays($i + 1),
                ]);
            }
        }
    }

    /** A few expiring and low-stock items so the admin reports have something to show in the demo. */
    private function stockHealth(): void
    {
        foreach (['vitamin-c-serum' => 25, 'matte-lip-crayon' => 52, 'cushion-foundation' => -3, 'daily-sunscreen-spf50' => 400, 'niacinamide-serum' => 300] as $slug => $days) {
            DB::table('products')->where('slug', $slug)->whereNull('expires_at')->update(['expires_at' => now()->addDays($days)->toDateString()]);
        }

        foreach (['argan-shampoo' => 4, 'cushion-foundation' => 0] as $slug => $qty) {
            DB::table('products')->where('slug', $slug)->where('manage_stock', 1)->where('qty', '>', $qty)->update(['qty' => $qty, 'in_stock' => $qty > 0]);
        }
    }

    private function parentOf(string $cat): string
    {
        return ['lips' => 'makeup', 'face' => 'makeup', 'eyes' => 'makeup', 'serums' => 'skincare', 'cleansers' => 'skincare', 'sunscreen' => 'skincare', 'moisturizers' => 'skincare', 'shampoo' => 'hair-care'][$cat];
    }

    private function makeProduct(array $s): void
    {
        $sku = strtoupper(Str::limit(str_replace('-', '', $s['slug']), 10, ''));

        if ($existing = Product::withoutGlobalScopes()->where('sku', $sku)->first()) {
            DB::table('products')->where('id', $existing->id)->update(['slug' => $s['slug']]);

            return;
        }

        $hasVariants = isset($s['shades']) || isset($s['sizes']);

        $product = Product::create([
            'slug' => $s['slug'], 'sku' => $sku,
            'brand_id' => $s['brand'], 'price' => $hasVariants ? null : $s['price'],
            'special_price' => isset($s['special']) && ! $hasVariants ? round($s['price'] * (100 - $s['special']) / 100) : null,
            'special_price_type' => isset($s['special']) && ! $hasVariants ? 'fixed' : null,
            'manage_stock' => $hasVariants ? 0 : 1, 'qty' => $hasVariants ? null : 50, 'in_stock' => 1,
            'is_active' => 1, 'is_virtual' => 0,
            'new_from' => ! empty($s['new']) ? now()->subDays(2) : null, 'new_to' => ! empty($s['new']) ? now()->addDays(60) : null,
            'unit_label' => $s['unit'] ?? null, 'country_of_origin' => $s['origin'] ?? null,
            'barcode' => '88' . str_pad((string) crc32($s['slug']), 11, '0', STR_PAD_LEFT),
            'expiry_note' => isset($s['unit']) ? 'Best before 24 months from manufacture date' : null,
            'en' => [
                'name' => $s['name'],
                'description' => "<p>{$s['name']} - authentic, carefully selected for Bangladeshi skin and climate.</p>",
                'short_description' => "Authentic {$s['name']}",
                'ingredients' => $s['ingredients'] ?? null, 'how_to_use' => $s['how'] ?? null, 'benefits' => $s['benefits'] ?? null,
            ],
            'bn' => ['name' => $s['bn'], 'description' => "<p>{$s['bn']} - আসল ও বিশ্বস্ত পণ্য।</p>", 'short_description' => $s['bn']],
        ]);

        DB::table('products')->where('id', $product->id)->update(['slug' => $s['slug']]);
        $product->slug = $s['slug'];
        $product->categories()->sync($s['cats']);
        $product->syncFiles(['base_image' => [$this->image("demo/{$s['slug']}.svg", $s['name'], '#d6336c', 600, 600)->id]]);

        if (isset($s['shades'])) {
            $this->variants($product, $s, [['Shade', 'শেড', 'color', array_slice(self::SHADES, 0, $s['shades'])]]);
        } elseif (isset($s['sizes'])) {
            $groups = [['Size', 'সাইজ', 'text', array_map(fn ($z) => [$z, $z, $z], $s['sizes'])]];
            if (isset($s['colours'])) {
                $groups[] = ['Colour', 'রঙ', 'color', $s['colours']];
            }
            $this->variants($product, $s, $groups);
        }

        $this->pendingAttrs[$product->id] = $s['attrs'] ?? [];
    }

    private array $pendingAttrs = [];

    /** @param array<int, array{0:string,1:string,2:string,3:array}> $groups */
    private function variants(Product $product, array $s, array $groups): void
    {
        $sets = [];
        $position = 0;

        foreach ($groups as [$name, $bnName, $type, $values]) {
            $variation = Variation::create(['uid' => Str::random(8), 'type' => $type, 'is_global' => false, 'position' => ++$position, 'en' => ['name' => $name], 'bn' => ['name' => $bnName]]);
            $product->variations()->attach($variation->id);
            $set = [];

            foreach (array_values($values) as $i => $v) {
                $isColour = $type === 'color';
                $value = $variation->values()->create([
                    'uid' => Str::random(8), 'value' => $isColour ? $v[1] : $v[0], 'position' => $i + 1,
                    'en' => ['label' => $v[0]], 'bn' => ['label' => $isColour ? $v[2] : $v[1]],
                ]);
                $set[] = ['uid' => $value->uid, 'label' => $v[0], 'colour' => $isColour ? $v[1] : null];
            }

            $sets[] = $set;
        }

        $combos = [[]];
        foreach ($sets as $set) {
            $next = [];
            foreach ($combos as $combo) {
                foreach ($set as $item) {
                    $next[] = array_merge($combo, [$item]);
                }
            }
            $combos = $next;
        }

        foreach ($combos as $i => $combo) {
            $oos = $i % 7 === 6 || (isset($s['shades']) && $s['shades'] >= 6 && $i === count($combos) - 1);
            $uids = collect($combo)->pluck('uid')->sort()->values()->all();
            $variant = $product->variants()->withoutGlobalScope('active')->create([
                'uid' => implode('.', $uids), 'uids' => implode('.', $uids),
                'name' => collect($combo)->pluck('label')->implode(' / '),
                'sku' => strtoupper(Str::limit($product->sku, 6, '')) . '-' . ($i + 1),
                'price' => $s['price'], 'special_price' => isset($s['special']) ? round($s['price'] * (100 - $s['special']) / 100) : null,
                'special_price_type' => isset($s['special']) ? 'fixed' : null,
                'manage_stock' => 1, 'qty' => $oos ? 0 : 25, 'in_stock' => $oos ? 0 : 1,
                'is_default' => $i === 0, 'is_active' => 1, 'position' => $i + 1,
            ]);
            $colour = collect($combo)->pluck('colour')->filter()->first() ?? '#d6336c';
            $variant->syncFiles(['base_image' => [$this->image("demo/{$product->slug}-v" . ($i + 1) . '.svg', $variant->name, $colour, 600, 600)->id]]);
        }
    }

    private function assignAttributes(): void
    {
        foreach ($this->pendingAttrs as $productId => $attrs) {
            foreach ($attrs as $slug => $label) {
                $attribute = Attribute::where('slug', $slug)->first();
                $value = $attribute?->values->first(fn ($v) => $v->value === $label);

                if (! $value) {
                    continue;
                }

                $paId = DB::table('product_attributes')->insertGetId(['product_id' => $productId, 'attribute_id' => $attribute->id]);
                DB::table('product_attribute_values')->insert(['product_attribute_id' => $paId, 'attribute_value_id' => $value->id]);
            }
        }
    }

    private function image(string $path, string $label, string $colour, int $w, int $h): File
    {
        $label = htmlspecialchars($label, ENT_XML1);
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="' . $w . '" height="' . $h . '" viewBox="0 0 ' . $w . ' ' . $h . '">'
            . '<rect width="100%" height="100%" fill="' . $colour . '"/><rect width="100%" height="100%" fill="#fff" opacity="0.25"/>'
            . '<text x="50%" y="50%" text-anchor="middle" dominant-baseline="middle" font-family="Arial, sans-serif" font-size="' . max(18, (int) ($w / 16)) . '" fill="#fff">' . $label . '</text></svg>';

        Storage::disk('public')->put($path, $svg);

        return File::updateOrCreate(
            ['disk' => 'public', 'path' => $path],
            ['user_id' => 1, 'filename' => basename($path), 'extension' => 'svg', 'mime' => 'image/svg+xml', 'size' => strlen($svg)]
        );
    }
}

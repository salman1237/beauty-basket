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
use Modules\Menu\Entities\Menu;
use Modules\Menu\Entities\MenuItem;
use Modules\Media\Entities\File;
use Modules\Product\Entities\Product;
use Modules\Slider\Entities\Slider;
use Modules\Variation\Entities\Variation;

/**
 * Imports the shop's real catalogue from database/catalogue/*.json (catalogue.json = beauty, footwear.json = shoes;
 * both built from the shops' Facebook photos). Safe to re-run: categories, brands and products are matched by slug and
 * updated in place; slider slides, brand logos, category images, SEO text and the menu are only added when missing.
 * --purge-demo hides the fictional demo catalogue (products are soft-deleted, never hard-deleted).
 */
class CatalogueImportCommand extends Command
{
    protected $signature = 'beauty-basket:catalogue {--purge-demo : Remove the fictional demo products, brands, categories and campaigns}';

    protected $description = 'Import the real Beauty Basket catalogue (categories, brands, products, images, home slider).';

    private const DEMO_PRODUCTS = [
        'matte-lip-crayon', 'liquid-lipstick-velvet', 'tinted-lip-balm', 'cushion-foundation', 'blush-duo', 'volume-mascara',
        'vitamin-c-serum', 'niacinamide-serum', 'gentle-foam-cleanser', 'salicylic-cleanser', 'daily-sunscreen-spf50',
        'ceramide-moisturizer', 'argan-shampoo', 'urban-runner-sneaker', 'leather-slide-sandal',
    ];

    private const DEMO_BRANDS = ['glowdora', 'seoulskin-lab', 'velvet-luxe', 'stridepro'];

    private const DEMO_CATEGORIES = ['lips', 'face', 'eyes', 'serums', 'cleansers', 'moisturizers', 'sneakers', 'sandals', 'shoes'];

    private const DEMO_CAMPAIGNS = ['Skincare Week', 'Daily Essentials Deal'];

    private string $dir;

    public function handle(): int
    {
        $this->dir = database_path('catalogue');
        $data = $this->load();

        $this->call('beauty-basket:attributes');

        DB::transaction(function () use ($data) {
            if ($this->option('purge-demo')) {
                $this->purgeDemo();
            }

            $categories = $this->categories($data['categories']);
            $brands = $this->brands($data['brands']);

            foreach ($data['products'] as $spec) {
                $this->product($spec, $categories, $brands);
            }

            $this->categoryImages($data['products'], $categories);
            $this->seo($data['seo'] ?? []);
            $this->slider($data['slider']);
            $this->menu($data['categories'], $categories);
        });

        $this->call('beauty-basket:shops');

        Cache::flush();
        $this->info(count($data['products']) . ' catalogue products imported; ' . Product::count() . ' active products in the store.');

        return self::SUCCESS;
    }

    /** All catalogue files merged in order (catalogue.json first), so category positions stay stable. */
    private function load(): array
    {
        $files = collect(glob("{$this->dir}/*.json"))->sortBy(fn ($f) => basename($f) === 'catalogue.json' ? '' : basename($f));
        $data = ['categories' => [], 'brands' => [], 'products' => [], 'seo' => [], 'slider' => []];

        foreach ($files as $file) {
            $part = json_decode(file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);

            foreach (array_keys($data) as $key) {
                $data[$key] = array_merge($data[$key], $part[$key] ?? []);
            }
        }

        return $data;
    }

    /** @return array<string, int> slug => id */
    private function categories(array $tree): array
    {
        $ids = [];
        $position = 0;

        foreach ($tree as $root) {
            $parent = $this->category($root, null, ++$position);
            $ids[$root['slug']] = $parent->id;

            foreach ($root['children'] as $child) {
                $ids[$child['slug']] = $this->category($child, $parent->id, ++$position)->id;
            }
        }

        return $ids;
    }

    private function category(array $c, ?int $parent, int $position): Category
    {
        $attrs = ['parent_id' => $parent, 'position' => $position, 'is_searchable' => 1, 'is_active' => 1,
            'en' => ['name' => $c['name']], 'bn' => ['name' => $c['name_bn']]];

        $category = Category::withoutGlobalScopes()->where('slug', $c['slug'])->first();

        if ($category) {
            $category->load(['translations' => fn ($q) => $q->withoutGlobalScope('locale')])->update($attrs);
        } else {
            $category = Category::create($attrs + ['slug' => $c['slug']]);
            DB::table('categories')->where('id', $category->id)->update(['slug' => $c['slug']]);
        }

        return $category;
    }

    /** @return array<string, int> slug => id */
    private function brands(array $list): array
    {
        $ids = [];

        foreach ($list as $b) {
            $attrs = ['is_active' => 1, 'en' => ['name' => $b['name']], 'bn' => ['name' => $b['name_bn']]];
            $brand = Brand::withoutGlobalScopes()->where('slug', $b['slug'])->first();

            if ($brand) {
                $brand->load(['translations' => fn ($q) => $q->withoutGlobalScope('locale')])->update($attrs);
            } else {
                $brand = Brand::create($attrs + ['slug' => $b['slug']]);
                DB::table('brands')->where('id', $brand->id)->update(['slug' => $b['slug']]);
            }

            if (! empty($b['logo']) && ! $brand->load('files')->logo->id) {
                $brand->syncFiles(['logo' => [$this->file("catalogue/{$b['logo']}", "{$this->dir}/images/{$b['logo']}")->id]]);
            }

            $ids[$b['slug']] = $brand->id;
        }

        return $ids;
    }

    private function product(array $s, array $categories, array $brands): void
    {
        $variations = $s['variations'] ?? array_filter([$s['variation'] ?? null]);
        $hasVariants = $variations !== [];
        $leaf = $categories[$s['category']];
        $root = DB::table('categories')->where('id', $leaf)->value('parent_id');

        $attrs = [
            'brand_id' => $s['brand'] ? $brands[$s['brand']] : null,
            'price' => $hasVariants ? null : $s['price'],
            'special_price' => $hasVariants ? null : $s['special_price'],
            'special_price_type' => ! $hasVariants && $s['special_price'] ? 'fixed' : null,
            'manage_stock' => 0, 'qty' => null, 'in_stock' => 1, 'is_active' => 1, 'is_virtual' => 0,
            'unit_label' => $s['unit'], 'country_of_origin' => array_key_exists('origin', $s) ? $s['origin'] : 'India',
            'en' => [
                'name' => $s['name'],
                'short_description' => $s['short_description'],
                'description' => ($s['description'] ?? '<p>' . e($s['name']) . '. Authentic product, sourced directly from India.</p>') . '<ul>'
                    . collect($s['features'])->map(fn ($f) => '<li>' . e($f) . '</li>')->implode('') . '</ul>',
                'benefits' => implode("\n", $s['features']),
                'how_to_use' => $s['how_to_use'],
            ],
            'bn' => [
                'name' => $s['name_bn'],
                'short_description' => $s['name_bn'],
                'description' => $s['description_bn'] ?? '<p>' . e($s['name_bn']) . '। আসল পণ্য, সরাসরি ভারত থেকে সংগৃহীত।</p><p>' . e($s['how_to_use_bn']) . '</p>',
                'how_to_use' => $s['how_to_use_bn'],
            ],
        ];

        $product = Product::withoutGlobalScopes()->where('slug', $s['slug'])->first();

        if ($product) {
            $product->load(['translations' => fn ($q) => $q->withoutGlobalScope('locale')])->update($attrs);
        } else {
            $product = Product::create($attrs + ['slug' => $s['slug'], 'sku' => 'BB-' . strtoupper(substr(md5($s['slug']), 0, 7))]);
            DB::table('products')->where('id', $product->id)->update(['slug' => $s['slug']]);
            $product->slug = $s['slug'];
        }

        $product->categories()->sync(array_filter([$leaf, $root]));

        $files = collect($s['images'])->map(fn ($img) => $this->file('catalogue/' . $img['file'], "{$this->dir}/images/{$img['file']}")->id);
        $product->syncFiles(['base_image' => [$files->first()], 'additional_images' => $files->slice(1)->values()->all()]);

        if ($hasVariants && ! DB::table('product_variants')->where('product_id', $product->id)->exists()) {
            $this->variants($product, $s, $variations, $files->all());
        } elseif ($hasVariants) {
            $product->variants()->withoutGlobalScope('active')->update([
                'price' => $s['price'], 'special_price' => $s['special_price'], 'special_price_type' => $s['special_price'] ? 'fixed' : null,
            ]);
        }

        $this->attributes($product->id, $s['attributes']);
    }

    /**
     * One variant per combination of values (e.g. Color x Size). A colour variant gets the photo of that colour as its
     * image when the spec tags one (images[].color), so picking a colour on the product page swaps the picture.
     */
    private function variants(Product $product, array $s, array $variations, array $fileIds): void
    {
        $axes = [];

        foreach (array_values($variations) as $pos => $v) {
            $isColour = $v['type'] === 'color';
            $variation = Variation::create(['uid' => Str::random(8), 'type' => $v['type'], 'is_global' => false, 'position' => $pos + 1,
                'en' => ['name' => $v['name']], 'bn' => ['name' => $v['name_bn']]]);
            $product->variations()->attach($variation->id);

            $axes[] = collect($v['values'])->map(fn ($value, $i) => [
                'uid' => $variation->values()->create([
                    'uid' => Str::random(8), 'value' => $isColour ? $value[2] : $value[0], 'position' => $i + 1,
                    'en' => ['label' => $value[0]], 'bn' => ['label' => $value[1]],
                ])->uid,
                'label' => $value[0],
            ])->all();
        }

        $colourImage = collect($s['images'])->keys()
            ->filter(fn ($k) => isset($s['images'][$k]['color']))
            ->mapWithKeys(fn ($k) => [$s['images'][$k]['color'] => $fileIds[$k]]);

        $combos = array_reduce($axes, fn ($acc, $axis) => collect($acc)->flatMap(fn ($c) => collect($axis)->map(fn ($v) => [...$c, $v]))->all(), [[]]);

        foreach ($combos as $i => $combo) {
            $uids = collect($combo)->pluck('uid')->sort()->implode('.');
            $variant = $product->variants()->withoutGlobalScope('active')->create([
                'uid' => count($combo) === 1 ? $combo[0]['uid'] : substr(md5($uids), 0, 12),
                'uids' => $uids, 'name' => collect($combo)->pluck('label')->implode(' / '),
                'sku' => $product->sku . '-' . ($i + 1),
                'price' => $s['price'], 'special_price' => $s['special_price'], 'special_price_type' => $s['special_price'] ? 'fixed' : null,
                'manage_stock' => 0, 'qty' => null, 'in_stock' => 1, 'is_default' => $i === 0, 'is_active' => 1, 'position' => $i + 1,
            ]);

            $image = collect($combo)->map(fn ($v) => $colourImage[$v['label']] ?? null)->filter()->first();

            if ($image) {
                $variant->syncFiles(['base_image' => [$image]]);
            }
        }
    }

    private function attributes(int $productId, array $wanted): void
    {
        $old = DB::table('product_attributes')->where('product_id', $productId)->pluck('id');
        DB::table('product_attribute_values')->whereIn('product_attribute_id', $old)->delete();
        DB::table('product_attributes')->whereIn('id', $old)->delete();

        foreach ($wanted as $slug => $label) {
            $attribute = Attribute::where('slug', $slug)->first();
            $value = $attribute?->values->first(fn ($v) => $v->value === $label);

            if ($value) {
                $paId = DB::table('product_attributes')->insertGetId(['product_id' => $productId, 'attribute_id' => $attribute->id]);
                DB::table('product_attribute_values')->insert(['product_attribute_id' => $paId, 'attribute_value_id' => $value->id]);
            }
        }
    }

    /** Each category circle shows the first product photo of that category, unless an admin already set a logo. */
    private function categoryImages(array $products, array $categories): void
    {
        $firstImage = [];

        foreach ($products as $p) {
            $leaf = $p['category'];
            $root = collect($categories)->search(DB::table('categories')->where('id', $categories[$leaf])->value('parent_id'));
            $firstImage[$leaf] ??= $p['images'][0]['file'];
            if ($root) {
                $firstImage[$root] ??= $p['images'][0]['file'];
            }
        }

        foreach ($firstImage as $slug => $file) {
            $category = Category::withoutGlobalScopes()->with('files')->find($categories[$slug]);

            if ($category && ! $category->logo->id) {
                $category->syncFiles(['logo' => [$this->file("catalogue/{$file}", "{$this->dir}/images/{$file}")->id]]);
            }
        }
    }

    /** SEO copy and FAQ for listing pages; never overwrites text an admin has already written. */
    private function seo(array $blocks): void
    {
        foreach ($blocks as $b) {
            $fk = Str::singular($b['table']) . '_id';
            $table = Str::singular($b['table']) . '_translations';
            $id = DB::table($b['table'])->where('slug', $b['slug'])->value('id');

            if (! $id || filled(DB::table($table)->where([$fk => $id, 'locale' => 'en'])->value('seo_text'))) {
                continue;
            }

            DB::table($table)->where([$fk => $id, 'locale' => 'en'])->update(['seo_text' => $b['text'], 'faq_text' => $b['faq']]);
            DB::table($table)->where([$fk => $id, 'locale' => 'bn'])->update(['seo_text' => $b['text_bn'], 'faq_text' => $b['faq_bn']]);
        }
    }

    /** Creates the home slider once, then only appends catalogue slides whose image is not on it yet. */
    private function slider(array $slides): void
    {
        $slider = setting('storefront_slider') ? Slider::find(setting('storefront_slider')) : null;

        if (! $slider) {
            $slider = Slider::create(['speed' => 1000, 'autoplay' => true, 'autoplay_speed' => 5000, 'fade' => false, 'dots' => true, 'arrows' => true,
                'en' => ['name' => 'Home'], 'bn' => ['name' => 'হোম']]);
            setting(['storefront_slider' => $slider->id]);
        }

        $used = DB::table('slider_slide_translations as t')->join('slider_slides as s', 's.id', '=', 't.slider_slide_id')
            ->where('s.slider_id', $slider->id)->pluck('t.file_id')->filter()->all();
        $position = (int) DB::table('slider_slides')->where('slider_id', $slider->id)->max('position');

        foreach ($slides as $slide) {
            $file = $this->file("catalogue/{$slide['image']}", "{$this->dir}/images/{$slide['image']}");

            if (in_array($file->id, $used)) {
                continue;
            }

            $translation = ['file_id' => $file->id, 'caption_1' => null, 'caption_2' => null, 'call_to_action_text' => null, 'direction' => 'left'];
            $slider->slides()->create([
                'call_to_action_url' => $slide['url'] ?? '/products', 'open_in_new_window' => false, 'position' => ++$position,
                'options' => ['caption_1' => ['delay' => null, 'effect' => 'fadeInRight'], 'caption_2' => ['delay' => null, 'effect' => 'fadeInRight'],
                    'call_to_action' => ['delay' => null, 'effect' => 'fadeInRight']],
                'en' => $translation, 'bn' => $translation,
            ]);
        }
    }

    /**
     * Header navigation: when no menu is configured yet, build one from the catalogue categories (roots with their
     * subcategories as dropdowns) and use it for both the primary and the category menu. Never touches an admin's menu.
     */
    private function menu(array $tree, array $categories): void
    {
        if (setting('storefront_primary_menu') && Menu::find(setting('storefront_primary_menu'))) {
            return;
        }

        $menu = Menu::create(['is_active' => true, 'en' => ['name' => 'Main Menu'], 'bn' => ['name' => 'মূল মেনু']]);
        $rootItem = MenuItem::withoutGlobalScope('not_root')->where('menu_id', $menu->id)->value('id');
        $item = fn (array $c, int $parent, int $pos) => MenuItem::create([
            'menu_id' => $menu->id, 'parent_id' => $parent, 'type' => 'category', 'category_id' => $categories[$c['slug']],
            'target' => '_self', 'position' => $pos, 'is_root' => false, 'is_fluid' => false, 'is_active' => true,
            'en' => ['name' => $c['name']], 'bn' => ['name' => $c['name_bn']],
        ]);

        foreach ($tree as $i => $root) {
            $parent = $item($root, $rootItem, $i + 1);

            foreach ($root['children'] as $j => $child) {
                $item($child, $parent->id, $j + 1);
            }
        }

        setting(['storefront_primary_menu' => $menu->id]);

        if (! setting('storefront_category_menu') || ! Menu::find(setting('storefront_category_menu'))) {
            setting(['storefront_category_menu' => $menu->id]);
        }
    }

    private function purgeDemo(): void
    {
        $products = Product::withoutGlobalScopes()->whereIn('slug', self::DEMO_PRODUCTS)->get();
        $products->each->delete();

        DB::table('flash_sale_translations')->whereIn('campaign_name', self::DEMO_CAMPAIGNS)->pluck('flash_sale_id')
            ->each(fn ($id) => FlashSale::find($id)?->delete());

        foreach (Brand::withoutGlobalScopes()->whereIn('slug', self::DEMO_BRANDS)->get() as $brand) {
            DB::table('products')->where('brand_id', $brand->id)->update(['brand_id' => null]);
            $brand->delete();
        }

        foreach (array_reverse(self::DEMO_CATEGORIES) as $slug) {
            Category::withoutGlobalScopes()->where('slug', $slug)->first()?->delete();
        }

        $this->info("Demo catalogue removed ({$products->count()} products soft-deleted).");
    }

    private function file(string $path, string $source): File
    {
        if (! Storage::disk('public')->exists($path) || Storage::disk('public')->size($path) !== filesize($source)) {
            Storage::disk('public')->put($path, file_get_contents($source));
        }

        return File::updateOrCreate(
            ['disk' => 'public', 'path' => $path],
            ['user_id' => 1, 'filename' => basename($path), 'extension' => 'jpg', 'mime' => 'image/jpeg', 'size' => filesize($source)]
        );
    }
}

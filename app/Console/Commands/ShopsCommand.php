<?php

namespace FleetCart\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Modules\Category\Entities\Category;
use Modules\Media\Entities\File;
use Modules\Menu\Entities\Menu;
use Modules\Menu\Entities\MenuItem;
use Modules\Slider\Entities\Slider;

/**
 * Puts every category under one of the owner's two shops: Sharik's Vogue (footwear) and Beauty Basket (the rest).
 * Run by hand and by the catalogue import, never on container start, so categories that the owner moves in the
 * admin afterwards stay where they put them. Safe to repeat: only main categories that are not a shop are moved.
 */
class ShopsCommand extends Command
{
    protected $signature = 'beauty-basket:shops {--slider : Also show the two-shop slider on the home page; the slider it replaces is kept}';

    protected $description = "Group the categories under Sharik's Vogue and Beauty Basket, with a header menu for the two.";

    private const SHOPS = [
        'shariks-vogue' => ['en' => "Sharik's Vogue", 'bn' => "শারিক'স ভোগ"],
        'beauty-basket' => ['en' => 'Beauty Basket', 'bn' => 'বিউটি বাস্কেট'],
    ];

    private const SHARIKS_VOGUE = ['footwear'];


    public function handle(): int
    {
        DB::transaction(function () {
            $main = Category::withoutGlobalScopes()->whereNull('parent_id')->whereNotIn('slug', array_keys(self::SHOPS))
                ->orderBy('position')->get(['id', 'slug']);

            $this->keepHomeTiles($main->pluck('id')->all());

            $shops = $this->shops();

            foreach ($main as $category) {
                $shop = in_array($category->slug, self::SHARIKS_VOGUE, true) ? 'shariks-vogue' : 'beauty-basket';
                DB::table('categories')->where('id', $category->id)->update(['parent_id' => $shops[$shop]]);
            }

            Cache::tags('categories')->flush();
            $this->headerMenu($shops);

            if ($this->option('slider')) {
                $this->slider(array_keys($shops));
            }
        });

        Cache::flush();
        $this->info('Main categories: ' . Category::whereNull('parent_id')->orderBy('position')->get()->pluck('name')->implode(', '));

        return self::SUCCESS;
    }


    /** @return array<string, int> slug => id */
    private function shops(): array
    {
        $ids = [];

        foreach (self::SHOPS as $slug => $names) {
            $id = DB::table('categories')->where('slug', $slug)->value('id');

            if (! $id) {
                $id = Category::create([
                    'parent_id' => null, 'position' => count($ids) + 1, 'is_searchable' => 1, 'is_active' => 1,
                    'en' => ['name' => $names['en']], 'bn' => ['name' => $names['bn']],
                ])->id;
                DB::table('categories')->where('id', $id)->update(['slug' => $slug]);
            }

            $ids[$slug] = $id;
        }

        return $ids;
    }


    /** Without a choice in the admin the home page shows the main categories; keep the tiles it had, not two shops. */
    private function keepHomeTiles(array $ids): void
    {
        if ($ids && ! array_filter((array) setting('bb_home_categories'))) {
            setting(['bb_home_categories' => array_map('strval', $ids)]);
        }
    }


    /** The header gets its own menu (shop > category > subcategory); "All categories" keeps the flat one it shared. */
    private function headerMenu(array $shops): void
    {
        if (MenuItem::withoutGlobalScopes()->where('menu_id', setting('storefront_primary_menu'))->whereIn('category_id', $shops)->exists()) {
            return;
        }

        $menu = Menu::create(['is_active' => true, 'en' => ['name' => 'Header Menu'], 'bn' => ['name' => 'হেডার মেনু']]);

        $this->menuItems($menu->id, MenuItem::withoutGlobalScopes()->where('menu_id', $menu->id)->value('id'), $shops);

        setting(['storefront_primary_menu' => $menu->id]);
    }


    /** One slide per shop (resources/branding/slide-{shop}.jpg, 1920x800), each a link to that shop. */
    private function slider(array $shops): void
    {
        $files = array_map(fn ($shop) => $this->slideFile("branding/slide-{$shop}.jpg")->id, $shops);
        $sliderId = DB::table('slider_slides')->join('slider_slide_translations as t', 't.slider_slide_id', '=', 'slider_slides.id')
            ->whereIn('t.file_id', $files)->value('slider_id');

        if (! $sliderId) {
            $slider = Slider::create(['speed' => 1000, 'autoplay' => true, 'autoplay_speed' => 5000, 'fade' => false, 'dots' => true, 'arrows' => true,
                'en' => ['name' => "Sharik's Vogue and Beauty Basket"], 'bn' => ['name' => "শারিক'স ভোগ ও বিউটি বাস্কেট"]]);

            foreach ($shops as $position => $shop) {
                $translation = ['file_id' => $files[$position], 'caption_1' => null, 'caption_2' => null, 'call_to_action_text' => null, 'direction' => 'left'];
                $slider->slides()->create([
                    'call_to_action_url' => "/categories/{$shop}/products", 'open_in_new_window' => false, 'position' => $position,
                    'options' => array_fill_keys(['caption_1', 'caption_2', 'call_to_action'], ['delay' => null, 'effect' => 'fadeInRight']),
                    'en' => $translation, 'bn' => $translation,
                ]);
            }

            $sliderId = $slider->id;
        }

        setting(['storefront_slider' => $sliderId]);
    }


    private function slideFile(string $path): File
    {
        $contents = file_get_contents(resource_path($path));
        Storage::disk('public')->put($path, $contents);

        return File::updateOrCreate(['disk' => 'public', 'path' => $path], [
            'user_id' => 1, 'filename' => basename($path), 'extension' => 'jpg', 'mime' => 'image/jpeg', 'size' => strlen($contents),
        ]);
    }


    private function menuItems(int $menuId, int $parentItemId, array $categoryIds): void
    {
        foreach (array_values($categoryIds) as $position => $categoryId) {
            $names = DB::table('category_translations')->where('category_id', $categoryId)->pluck('name', 'locale');

            $item = MenuItem::create([
                'menu_id' => $menuId, 'parent_id' => $parentItemId, 'type' => 'category', 'category_id' => $categoryId,
                'target' => '_self', 'position' => $position + 1, 'is_root' => false, 'is_fluid' => false, 'is_active' => true,
                'en' => ['name' => $names['en']], 'bn' => ['name' => $names['bn'] ?? $names['en']],
            ]);

            $this->menuItems($menuId, $item->id, Category::where('parent_id', $categoryId)->orderBy('position')->pluck('id')->all());
        }
    }
}

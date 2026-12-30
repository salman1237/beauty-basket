<?php

namespace FleetCart\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Modules\Brand\Entities\Brand;
use Modules\Category\Entities\Category;
use Modules\Media\Entities\File;
use Modules\Setting\Entities\Setting;

class BrandCommand extends Command
{
    protected $signature = 'beauty-basket:brand';

    protected $description = 'Apply the Beauty Basket branding (name, colours, logo, favicon, footer text). Safe to re-run.';

    public const STORE_NAME = 'Beauty Basket';

    private const PHONE = '01976683232';

    private const PRIMARY = '#d6336c';

    public function handle(): int
    {
        // Same basket and lettering as the home slide; a new file name per design avoids stale browser caches.
        $logo = $this->makeFile('beauty-basket-logo.png');
        $favicon = $this->makeFile('beauty-basket-favicon.png');

        Setting::setMany([
            'translatable' => [
                'store_name' => self::STORE_NAME,
                'storefront_welcome_text' => 'Cash on delivery available all over Bangladesh',
                'storefront_copyright_text' => '© {{ year }} <a href="{{ store_url }}">{{ store_name }}</a>. All rights reserved.',
                'storefront_address' => 'Dhaka, Bangladesh',
                'cod_label' => setting('cod_label') ?: 'Cash on Delivery',
                'cod_description' => setting('cod_description') ?: 'Pay in cash when your order arrives.',
                'flat_rate_label' => setting('flat_rate_label') ?: 'Standard Delivery',
                'inside_dhaka_label' => setting('inside_dhaka_label') ?: 'Inside Dhaka',
                'outside_dhaka_label' => setting('outside_dhaka_label') ?: 'Outside Dhaka',
                'free_shipping_label' => setting('free_shipping_label') ?: 'Free Delivery',
                'storefront_header_logo' => $logo->id,
                'admin_logo' => $logo->id,
                'admin_small_logo' => $favicon->id,
            ],
            'storefront_theme_color' => 'custom_color',
            'storefront_custom_theme_color' => self::PRIMARY,
            'storefront_favicon' => $favicon->id,
            // Replaces the installer's placeholder only; a number set in the admin is kept.
            'store_phone' => in_array(setting('store_phone'), [null, '', '01700000000'], true) ? self::PHONE : setting('store_phone'),
            // Steadfast sends this with its parcel updates; made once, shown in the admin settings.
            'steadfast_webhook_token' => setting('steadfast_webhook_token') ?: Str::random(48),
            'default_timezone' => 'Asia/Dhaka',
            'supported_locales' => ['en', 'bn'],
            ...collect(\Modules\Storefront\BeautyHome::SECTIONS)->mapWithKeys(fn ($section) => ["bb_home_{$section}_enabled" => $this->keep("bb_home_{$section}_enabled", true)])->all(),
            // The owner does not offer free delivery; it can be switched on in the admin, and that choice is kept.
            'free_shipping_enabled' => $this->keep('free_shipping_enabled', false),
            'free_shipping_min_amount' => setting('free_shipping_min_amount', 2000),
            // Delivery is charged by district; change the amounts in admin > Settings > Inside / Outside Dhaka.
            'inside_dhaka_enabled' => $this->keep('inside_dhaka_enabled', true),
            'inside_dhaka_cost' => $this->keep('inside_dhaka_cost', 80),
            'outside_dhaka_enabled' => $this->keep('outside_dhaka_enabled', true),
            'outside_dhaka_cost' => $this->keep('outside_dhaka_cost', 130),
            'flat_rate_enabled' => $this->keep('flat_rate_enabled', false),
            'flat_rate_cost' => (float) setting('flat_rate_cost') ?: 80,
            'cod_enabled' => $this->keep('cod_enabled', true),
            'default_locale' => 'en',
            'supported_currencies' => ['BDT'],
            'default_currency' => 'BDT',
        ]);

        $this->sideBanners();
        $this->categoryBanners();
        $this->brandLogos();

        \Modules\Currency\Entities\CurrencyRate::updateOrCreate(['currency' => 'BDT'], ['rate' => 1]);

        Cache::flush();
        $this->info(self::STORE_NAME . ' branding applied.');

        return self::SUCCESS;
    }


    /** The stored value, even when it is "off"; `setting($key, $default)` would turn an "off" back into the default. */
    private function keep(string $key, mixed $default): mixed
    {
        return setting()->all()[$key] ?? $default;
    }

    /** Fills the two banners beside the home slider (English and Bangla image). A banner set in the admin is kept. */
    private function sideBanners(): void
    {
        foreach (['footwear', 'fragrance'] as $index => $category) {
            $name = 'storefront_slider_banner_' . ($index + 1);

            if (File::find(setting("{$name}_file_id"))) {
                continue;
            }

            $setting = Setting::firstOrNew(['key' => "{$name}_file_id"]);
            $setting->is_translatable = true;

            foreach (['en', 'bn'] as $locale) {
                $setting->translateOrNew($locale)->value = $this->makeFile("banner-{$category}-{$locale}.jpg")->id;
            }

            $setting->save();

            Setting::setMany([
                "{$name}_call_to_action_url" => "/categories/{$category}/products",
                "{$name}_open_in_new_window" => false,
            ]);
        }
    }

    /** Photo for the home category tiles and the category pages. A banner set in the admin is kept. */
    private function categoryBanners(): void
    {
        foreach (['skincare', 'hair-care', 'bath-body', 'fragrance', 'footwear'] as $slug) {
            $category = Category::with('files')->where('slug', $slug)->first();

            if ($category && ! $category->banner->exists) {
                $category->syncFiles(['banner' => $this->makeFile("category-{$slug}.jpg")->id]);
            }
        }
    }

    /** Gives every catalogue brand its logo from resources/branding/brands/{slug}. A logo set in the admin is kept. */
    private function brandLogos(): void
    {
        foreach (glob(resource_path('branding/brands/*')) as $path) {
            $brand = Brand::with('files')->where('slug', pathinfo($path, PATHINFO_FILENAME))->first();

            if ($brand && ! $brand->logo->exists) {
                $brand->syncFiles(['logo' => $this->makeFile('brands/' . basename($path))->id]);
            }
        }
    }

    /** Publishes an image from resources/branding to the public disk. */
    private function makeFile(string $name): File
    {
        $path = "branding/{$name}";
        $contents = file_get_contents(resource_path($path));

        Storage::disk('public')->put($path, $contents);

        return File::updateOrCreate(
            ['disk' => 'public', 'path' => $path],
            [
                'user_id' => 1,
                'filename' => basename($name),
                'extension' => pathinfo($name, PATHINFO_EXTENSION),
                'mime' => str_ends_with($name, '.png') ? 'image/png' : 'image/jpeg',
                'size' => strlen($contents),
            ]
        );
    }
}

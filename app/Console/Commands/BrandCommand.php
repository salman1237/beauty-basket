<?php

namespace FleetCart\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Modules\Media\Entities\File;
use Modules\Setting\Entities\Setting;

class BrandCommand extends Command
{
    protected $signature = 'beauty-basket:brand';

    protected $description = 'Apply Beauty Basket branding (name, colours, logo, favicon, footer text). Safe to re-run.';

    private const PRIMARY = '#d6336c';

    public function handle(): int
    {
        $logo = $this->makeFile('branding/logo.svg', $this->logoSvg());
        $favicon = $this->makeFile('branding/favicon.svg', $this->faviconSvg());

        Setting::setMany([
            'translatable' => [
                'store_name' => 'Beauty Basket',
                'storefront_welcome_text' => 'Free delivery on orders over ৳2,000 · Cash on delivery available',
                'storefront_copyright_text' => '© {{ year }} <a href="{{ store_url }}">{{ store_name }}</a>. All rights reserved.',
                'storefront_address' => 'Dhaka, Bangladesh',
                'cod_label' => setting('cod_label') ?: 'Cash on Delivery',
                'cod_description' => setting('cod_description') ?: 'Pay in cash when your order arrives.',
                'flat_rate_label' => setting('flat_rate_label') ?: 'Standard Delivery',
                'free_shipping_label' => setting('free_shipping_label') ?: 'Free Delivery',
                'storefront_header_logo' => $logo->id,
            ],
            'storefront_theme_color' => 'custom_color',
            'storefront_custom_theme_color' => self::PRIMARY,
            'storefront_favicon' => $favicon->id,
            'default_timezone' => 'Asia/Dhaka',
            'supported_locales' => ['en', 'bn'],
            ...collect(\Modules\Storefront\BeautyHome::SECTIONS)->mapWithKeys(fn ($section) => ["bb_home_{$section}_enabled" => setting("bb_home_{$section}_enabled", true)])->all(),
            // Matches the "Free delivery on orders over ৳2,000" promise in the utility bar; owner edits are kept.
            'free_shipping_enabled' => setting('free_shipping_enabled', true),
            'free_shipping_min_amount' => setting('free_shipping_min_amount', 2000),
            'flat_rate_enabled' => setting('flat_rate_enabled', true),
            'flat_rate_cost' => (float) setting('flat_rate_cost') ?: 80,
            'cod_enabled' => setting('cod_enabled', true),
            'default_locale' => 'en',
            'supported_currencies' => ['BDT'],
            'default_currency' => 'BDT',
        ]);

        \Modules\Currency\Entities\CurrencyRate::updateOrCreate(['currency' => 'BDT'], ['rate' => 1]);

        Cache::flush();
        $this->info('Beauty Basket branding applied.');

        return self::SUCCESS;
    }

    private function makeFile(string $path, string $svg): File
    {
        Storage::disk('public')->put($path, $svg);

        return File::updateOrCreate(
            ['disk' => 'public', 'path' => $path],
            [
                'user_id' => 1,
                'filename' => basename($path),
                'extension' => 'svg',
                'mime' => 'image/svg+xml',
                'size' => strlen($svg),
            ]
        );
    }

    private function logoSvg(): string
    {
        $c = self::PRIMARY;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="220" height="48" viewBox="0 0 220 48"><g fill="none" stroke="$c" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><path d="M8 18h28l-3 22H11z"/><path d="M15 18v-4a7 7 0 0 1 14 0v4"/></g><text x="46" y="32" font-family="Poppins, Arial, sans-serif" font-size="24" font-weight="700" fill="$c">Beauty<tspan fill="#2b2b2b"> Basket</tspan></text></svg>
SVG;
    }

    private function faviconSvg(): string
    {
        $c = self::PRIMARY;

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" width="64" height="64" viewBox="0 0 64 64"><rect width="64" height="64" rx="14" fill="$c"/><g fill="none" stroke="#fff" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"><path d="M16 26h32l-3 24H19z"/><path d="M24 26v-5a8 8 0 0 1 16 0v5"/></g></svg>
SVG;
    }
}

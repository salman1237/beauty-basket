<?php

use Modules\Setting\Entities\Setting;
use Modules\Storefront\BeautyHome;

uses(Tests\TestCase::class);

it('lists the nine home sections in the Perfecto-style order', function () {
    expect(BeautyHome::SECTIONS)->toBe([
        'hero', 'brand_tiles', 'new_arrivals', 'best_sellers', 'category_circles',
        'best_offer', 'popular_brands', 'dermatologist', 'promo_tiles',
    ]);
});

it('treats a section as on unless the admin switched it off', function () {
    expect(BeautyHome::enabled('nonexistent_section'))->toBeTrue();
});

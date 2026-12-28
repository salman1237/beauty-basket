<?php

use Modules\Setting\Entities\Setting;
use Modules\Storefront\BeautyHome;

uses(Tests\TestCase::class);

it('lists the nine home sections in display order', function () {
    expect(BeautyHome::SECTIONS)->toBe([
        'hero', 'category_circles', 'brand_tiles', 'new_arrivals', 'best_sellers',
        'best_offer', 'popular_brands', 'dermatologist', 'promo_tiles',
    ]);
});

it('treats a section as on unless the admin switched it off', function () {
    expect(BeautyHome::enabled('nonexistent_section'))->toBeTrue();
});

it('hides a section the admin switched off', function () {
    Illuminate\Support\Facades\DB::beginTransaction();
    setting(['bb_home_promo_tiles_enabled' => 0]);
    app()->forgetInstance('setting');

    expect(BeautyHome::enabled('promo_tiles'))->toBeFalse()->and(BeautyHome::enabled('popular_brands'))->toBeTrue();
    Illuminate\Support\Facades\DB::rollBack();
});

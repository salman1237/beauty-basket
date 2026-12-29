<?php

use Modules\Setting\Entities\Setting;
use Modules\Storefront\BeautyHome;

uses(Tests\TestCase::class);

it('lists the nine home sections in display order', function () {
    expect(BeautyHome::SECTIONS)->toBe([
        'hero', 'popular_brands', 'category_circles', 'brand_tiles', 'new_arrivals',
        'best_sellers', 'best_offer', 'dermatologist', 'promo_tiles',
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

it('shows the categories picked in the admin, in that order', function () {
    Illuminate\Support\Facades\DB::beginTransaction();
    $ids = Modules\Category\Entities\Category::orderBy('id')->limit(3)->pluck('id')->reverse()->values()->all();

    setting(['bb_home_categories' => array_map('strval', $ids)]);
    app()->forgetInstance('setting');
    expect(BeautyHome::shopCategories()->pluck('id')->all())->toBe($ids)
        ->and(array_slice(array_keys(BeautyHome::categoryChoices()), 0, 3))->toBe($ids)
        ->and(count(BeautyHome::categoryChoices()))->toBe(count(Modules\Category\Entities\Category::treeList()));

    // A picked category that no longer exists is skipped.
    setting(['bb_home_categories' => [999999, $ids[0]]]);
    app()->forgetInstance('setting');
    expect(BeautyHome::shopCategories()->pluck('id')->all())->toBe([$ids[0]])
        ->and(BeautyHome::categoryChoices())->not->toHaveKey(999999);

    // None picked: the main categories.
    setting(['bb_home_categories' => null]);
    app()->forgetInstance('setting');
    expect(BeautyHome::shopCategories()->whereNotNull('parent_id'))->toBeEmpty()
        ->and(BeautyHome::shopCategories())->not->toBeEmpty();
    Illuminate\Support\Facades\DB::rollBack();
});

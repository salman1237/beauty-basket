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

describe('home products', function () {
    beforeEach(function () {
        Illuminate\Support\Facades\DB::beginTransaction();
        setting(['bb_home_new_arrivals' => null, 'bb_home_best_sellers' => null]);
        app()->forgetInstance('setting');
        Illuminate\Support\Facades\Cache::flush();
    });
    afterEach(fn () => Illuminate\Support\Facades\DB::rollBack());

    it('mixes the main categories in New Arrivals', function () {
        $shops = Modules\Category\Entities\Category::whereNull('parent_id')->orderBy('position')->limit(2)->pluck('slug');
        $in = fn ($slug) => Illuminate\Support\Facades\DB::table('product_categories')->whereIn('category_id', Modules\Category\Entities\Category::idsWithin($slug))->pluck('product_id');
        $ids = BeautyHome::newArrivals()->pluck('id');

        expect($ids)->toHaveCount(8)->and($ids->unique())->toHaveCount(8)
            ->and($in($shops[0]))->toContain($ids[0])
            ->and($in($shops[1]))->toContain($ids[1]);
    });

    it('fills Best Sellers up to eight, sellers first', function () {
        $sold = Modules\Product\Entities\Product::orderByDesc('id')->value('id');
        Illuminate\Support\Facades\Cache::put('bb.best_sellers', [$sold], 600);
        $ids = BeautyHome::bestSellers()->pluck('id');

        expect($ids)->toHaveCount(8)->and($ids->unique())->toHaveCount(8)->and($ids[0])->toBe($sold);
    });

    it('shows exactly the products picked in the admin', function (string $setting, string $method) {
        $picked = Modules\Product\Entities\Product::orderBy('id')->limit(3)->pluck('id')->reverse()->values()->all();
        setting([$setting => array_map('strval', $picked)]);
        app()->forgetInstance('setting');

        expect(BeautyHome::$method()->pluck('id')->all())->toBe($picked);
    })->with([['bb_home_new_arrivals', 'newArrivals'], ['bb_home_best_sellers', 'bestSellers']]);
});

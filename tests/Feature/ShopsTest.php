<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Category\Entities\Category;
use Modules\Menu\Entities\MenuItem;
use Modules\Product\Entities\Product;
use Modules\Product\Filters\Facets;
use Modules\Product\Filters\ProductFilter;
use Modules\Product\Filters\QueryStringFilter;

uses(Tests\TestCase::class);

/** Each real run is a process of its own, so the settings are read again. */
function runShops(array $options = []): void
{
    app()->forgetInstance('setting');
    expect(Illuminate\Support\Facades\Artisan::call('beauty-basket:shops', $options))->toBe(0);
    app()->forgetInstance('setting');
}

beforeEach(fn () => DB::beginTransaction());
afterEach(function () {
    DB::rollBack();
    Cache::flush();
});

it('puts every main category under one of the two shops and can be repeated', function () {
    $extra = Category::create(['parent_id' => null, 'position' => 99, 'is_searchable' => 1, 'is_active' => 1, 'en' => ['name' => 'Shops Test'], 'bn' => ['name' => 'Shops Test']]);

    runShops();
    runShops();

    $shops = DB::table('categories')->whereNull('parent_id')->orderBy('position')->pluck('slug', 'id');
    expect($shops->values()->all())->toBe(['shariks-vogue', 'beauty-basket'])
        ->and(DB::table('categories')->where('parent_id', $shops->search('shariks-vogue'))->pluck('slug')->all())->toBe(['footwear'])
        ->and(DB::table('categories')->where('id', $extra->id)->value('parent_id'))->toBe($shops->search('beauty-basket'))
        ->and(MenuItem::where('menu_id', setting()->all()['storefront_primary_menu'] ?? 0)->whereIn('category_id', $shops->keys())->count())->toBe(2);
});

function productsIn(string $category): array
{
    $filter = new ProductFilter(Request::create('/', 'GET', ['category' => $category]), new QueryStringFilter);

    return (new Product)->filter($filter)->select('products.id')->resetOrders()->pluck('id')->sort()->values()->all();
}

it('lists and counts the products of all categories below a shop', function () {
    runShops();

    $footwear = productsIn('footwear');
    expect($footwear)->not->toBeEmpty()->and(productsIn('shariks-vogue'))->toBe($footwear);

    $counts = collect((new Facets(collect()))->categories())->pluck('count', 'slug');
    expect($counts['shariks-vogue'])->toBe(count($footwear))
        ->and($counts['beauty-basket'])->toBe(count(productsIn('beauty-basket')));
});

it('lists a product in its shop when only the lowest category is ticked', function () {
    runShops();

    $heels = DB::table('categories')->where('slug', 'heels')->value('id');
    $product = Product::whereHas('categories', fn ($q) => $q->where('categories.id', $heels))->firstOrFail();
    $product->categories()->sync([$heels]);

    expect(productsIn('shariks-vogue'))->toContain($product->id)
        ->and(productsIn('footwear'))->toContain($product->id)
        ->and(productsIn('beauty-basket'))->not->toContain($product->id)
        ->and(Category::ancestorIds()[$heels])->toHaveCount(2);
});

it('finds nothing for an unknown category', function () {
    expect(Category::idsWithin('no-such-category'))->toBe([])->and(Category::idsWithin(null))->toBe([]);
});

it('shows one slide per shop, linked to it, and keeps the slider it replaces', function () {
    $before = DB::table('sliders')->pluck('id')->all();

    runShops(['--slider' => true]);
    $slider = setting()->all()['storefront_slider'];
    runShops(['--slider' => true]);

    expect(setting()->all()['storefront_slider'])->toBe($slider)
        ->and(DB::table('slider_slides')->where('slider_id', $slider)->orderBy('position')->pluck('call_to_action_url')->all())
        ->toBe(['/categories/shariks-vogue/products', '/categories/beauty-basket/products'])
        ->and(DB::table('sliders')->whereIn('id', $before)->count())->toBe(count($before));
});

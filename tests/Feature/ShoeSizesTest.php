<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Product\Filters\Facets;
use Modules\Product\Filters\ProductFilter;
use Modules\Product\Filters\QueryStringFilter;
use Modules\Variation\Entities\Variation;
use Illuminate\Support\Str;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function listingIds(array $query)
{
    $filter = new ProductFilter(\Illuminate\Http\Request::create('/', 'GET', $query), new QueryStringFilter);

    return (new Product)->filter($filter)->select('products.id')->resetOrders()->pluck('id');
}

/** A throwaway shoe with sizes 40 and 41 (rolled back with the test transaction). */
function makeShoe(): Product
{
    $shoe = Product::create(['sku' => 'TEST-SHOE-' . Str::random(5), 'manage_stock' => 0, 'in_stock' => 1, 'is_active' => 1, 'is_virtual' => 0,
        'en' => ['name' => 'Test Shoe', 'description' => 'Test shoe']]);
    $variation = Variation::create(['uid' => Str::random(8), 'type' => 'text', 'is_global' => false, 'position' => 1, 'en' => ['name' => 'Size']]);
    $shoe->variations()->attach($variation->id);

    foreach (['40', '41'] as $i => $size) {
        $value = $variation->values()->create(['uid' => Str::random(8), 'value' => $size, 'position' => $i + 1, 'en' => ['label' => $size]]);
        $shoe->variants()->withoutGlobalScope('active')->create([
            'uid' => $value->uid, 'uids' => $value->uid, 'name' => $size, 'sku' => $shoe->sku . '-' . $size, 'price' => 1000,
            'manage_stock' => 0, 'in_stock' => 1, 'is_default' => $i === 0, 'is_active' => 1, 'position' => $i + 1,
        ]);
    }

    return $shoe;
}

it('lists the shoe sizes as a facet with product counts', function () {
    makeShoe();
    request()->query->replace([]);
    $sizes = (new Facets(collect()))->sizes();

    expect(collect($sizes)->pluck('label')->all())->toContain('40', '41')
        ->and($sizes[0])->toHaveKeys(['label', 'count']);
});

it('filters products by in-stock size', function () {
    $shoe = makeShoe();

    expect(listingIds(['size' => '40'])->all())->toContain($shoe->id);
    expect(listingIds(['size' => '99'])->all())->toBe([]);
    // products without sizes are never returned by a size filter
    $other = Product::query()->where('id', '!=', $shoe->id)->orderBy('id')->firstOrFail();
    expect(listingIds(['size' => '40'])->all())->not->toContain($other->id);
});

it('ships a shoe size chart config', function () {
    $chart = config('size_chart.shoes');

    expect($chart)->toHaveKeys([38, 42])->and($chart[40])->toHaveCount(3);
});

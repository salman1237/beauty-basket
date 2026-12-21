<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Product\Filters\Facets;
use Modules\Product\Filters\ProductFilter;
use Modules\Product\Filters\QueryStringFilter;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function listingIds(array $query)
{
    $filter = new ProductFilter(\Illuminate\Http\Request::create('/', 'GET', $query), new QueryStringFilter);

    return (new Product)->filter($filter)->select('products.id')->resetOrders()->pluck('id');
}

it('lists the shoe sizes as a facet with product counts', function () {
    request()->query->replace([]);
    $sizes = (new Facets(collect()))->sizes();

    expect(collect($sizes)->pluck('label')->all())->toContain('40', '41')
        ->and($sizes[0])->toHaveKeys(['label', 'count']);
});

it('filters products by in-stock size', function () {
    $shoe = Product::where('slug', 'urban-runner-sneaker')->firstOrFail();

    expect(listingIds(['size' => '40'])->all())->toContain($shoe->id);
    expect(listingIds(['size' => '99'])->all())->toBe([]);
    // skincare has no sizes, so a size filter never returns it
    $serum = Product::where('slug', 'vitamin-c-serum')->firstOrFail();
    expect(listingIds(['size' => '40'])->all())->not->toContain($serum->id);
});

it('ships a shoe size chart config', function () {
    $chart = config('size_chart.shoes');

    expect($chart)->toHaveKeys([38, 42])->and($chart[40])->toHaveCount(3);
});

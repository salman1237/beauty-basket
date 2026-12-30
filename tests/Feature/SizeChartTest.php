<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Category\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Storefront\Http\Requests\SaveStorefrontRequest;
use Modules\Storefront\SizeChart;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function shoeWithSizes(): Product
{
    return Product::whereHas('categories', fn ($q) => $q->whereIn('categories.id', SizeChart::categoryIds()))
        ->whereHas('variations', fn ($q) => $q->where('type', 'text'))->with(['variations', 'categories'])->firstOrFail();
}

it('shows the chart on shoes with a size, unless it is switched off for the product', function () {
    $shoe = shoeWithSizes();
    expect(SizeChart::isShownFor($shoe))->toBeTrue();

    $shoe->show_size_chart = false;
    expect(SizeChart::isShownFor($shoe))->toBeFalse();
});

it('never shows the chart outside Footwear, even with a Size variation', function () {
    $shoe = shoeWithSizes();
    $shoe->setRelation('categories', Category::where('slug', 'skincare')->get());

    expect(SizeChart::isShownFor($shoe))->toBeFalse();
});

it('starts with the chart switched on for a new product', function () {
    $product = Product::create(['slug' => 'chart-' . uniqid(), 'price' => 500, 'manage_stock' => 0, 'in_stock' => 1, 'is_active' => 1, 'en' => ['name' => 'Chart', 'description' => 'd']]);

    expect(Product::find($product->id)->show_size_chart)->toBeTrue();
});

it('uses the chart saved in the admin, and the standard one when all rows are removed', function () {
    $standard = count(config('size_chart.shoes'));
    expect(SizeChart::fromForm(['eu' => [' 36 ', '', '37'], 'uk' => ['3', '9'], 'us' => [], 'cm' => ['22.5', 'x', '23']]))->toBe([
        ['eu' => '36', 'uk' => '3', 'us' => '', 'cm' => '22.5'],
        ['eu' => '37', 'uk' => '', 'us' => '', 'cm' => '23'],
    ])->and(SizeChart::fromForm(['eu' => ['']]))->toBeNull()->and(SizeChart::fromForm('nonsense'))->toBeNull();

    setting(['bb_size_chart' => [['eu' => '36', 'uk' => '3', 'us' => '5', 'cm' => '22.5']]]);
    app()->forgetInstance('setting');
    expect(SizeChart::rows())->toHaveCount(1);

    setting(['bb_size_chart' => null]);
    app()->forgetInstance('setting');
    expect(SizeChart::rows())->toHaveCount($standard)->and(SizeChart::rows()[0])->toBe(['eu' => '36', 'uk' => '3.5', 'us' => '5', 'cm' => '22.8']);
});

it('leaves the saved chart alone when a form without it is saved', function () {
    $request = SaveStorefrontRequest::create('/', 'PUT', ['store' => 'x']);
    $request->validationData();
    expect($request->has('bb_size_chart'))->toBeFalse();
});

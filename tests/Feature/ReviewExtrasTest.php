<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Review\Entities\Review;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('builds a 5-to-1 histogram with zeros included', function () {
    $product = Product::query()->where('slug', 'vitamin-c-serum')->firstOrFail();
    $h = Review::histogram($product);

    expect(array_keys($h))->toBe([5, 4, 3, 2, 1]);
    expect(array_sum($h))->toBe(Review::where('product_id', $product->id)->count());
});

it('verifies only logged-in buyers of the product', function () {
    expect(Review::isVerifiedBuyer(null, 1))->toBeFalse();
    expect(Review::isVerifiedBuyer(999999, 1))->toBeFalse();
});

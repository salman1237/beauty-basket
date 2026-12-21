<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('syncs FAQ items from the admin request and drops removed or blank ones', function () {
    $product = Product::create([
        'slug' => 'faq-test-' . uniqid(), 'sku' => 'FAQ1', 'price' => 100, 'manage_stock' => 0, 'in_stock' => 1, 'is_active' => 1,
        'en' => ['name' => 'FAQ Product', 'description' => 'd'],
    ]);

    request()->merge(['faqs' => [
        ['id' => null, 'question' => 'Q1?', 'answer' => 'A1'],
        ['id' => null, 'question' => 'Q2?', 'answer' => 'A2'],
        ['id' => null, 'question' => '', 'answer' => 'ignored'],
    ]]);
    $product->save();

    expect($product->faqs()->count())->toBe(2);

    $keep = $product->faqs()->first();
    request()->merge(['faqs' => [['id' => $keep->id, 'question' => 'Q1 edited?', 'answer' => 'A1']]]);
    $product->save();

    expect($product->faqs()->count())->toBe(1)
        ->and($product->faqs()->first()->question)->toBe('Q1 edited?');
});

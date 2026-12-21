<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('saves cosmetic fields and translatable content in en and bn', function () {
    $product = Product::create([
        'slug' => 'cosmetic-test-' . uniqid(),
        'sku' => 'CT-1',
        'price' => 500,
        'manage_stock' => 0,
        'in_stock' => 1,
        'is_active' => 1,
        'unit_label' => '50 ml',
        'country_of_origin' => 'Korea',
        'barcode' => '8801234567890',
        'expiry_note' => '24 months after opening: 12M',
        'en' => ['name' => 'Serum', 'description' => 'd', 'ingredients' => 'Water', 'how_to_use' => 'Apply', 'benefits' => 'Glow'],
        'bn' => ['name' => 'সিরাম', 'description' => 'ড', 'ingredients' => 'পানি', 'how_to_use' => 'লাগান', 'benefits' => 'উজ্জ্বলতা'],
    ]);

    $fresh = Product::withoutGlobalScopes()->find($product->id);

    expect($fresh->unit_label)->toBe('50 ml')
        ->and($fresh->country_of_origin)->toBe('Korea')
        ->and($fresh->barcode)->toBe('8801234567890')
        ->and($fresh->translate('en')->ingredients)->toBe('Water')
        ->and(DB::table('product_translations')->where(['product_id' => $product->id, 'locale' => 'bn'])->value('ingredients'))->toBe('পানি')
        ->and(DB::table('product_translations')->where(['product_id' => $product->id, 'locale' => 'bn'])->value('benefits'))->toBe('উজ্জ্বলতা');
});

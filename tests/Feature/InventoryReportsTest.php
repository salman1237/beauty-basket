<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Report\Http\Controllers\Admin\InventoryReportController as Reports;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('lists low-stock products sold-out first and ignores healthy ones', function () {
    $low = Product::where('slug', 'argan-shampoo')->firstOrFail();
    $low->forceFill(['manage_stock' => 1, 'qty' => 3])->saveQuietly();
    $ok = Product::where('slug', 'daily-sunscreen-spf50')->firstOrFail();
    $ok->forceFill(['manage_stock' => 1, 'qty' => 80])->saveQuietly();

    $rows = Reports::lowStockRows(10);

    expect($rows->pluck('id')->all())->toContain($low->id)->not->toContain($ok->id);
    expect($rows->pluck('qty')->all())->toBe(collect($rows->pluck('qty')->all())->sort()->values()->all());
    expect(Reports::lowStockRows(2)->pluck('id')->all())->not->toContain($low->id);
});

it('lists near-expiry and expired products within the window', function () {
    $soon = Product::where('slug', 'vitamin-c-serum')->firstOrFail();
    $soon->forceFill(['expires_at' => now()->addDays(10)->toDateString()])->saveQuietly();
    $later = Product::where('slug', 'niacinamide-serum')->firstOrFail();
    $later->forceFill(['expires_at' => now()->addDays(300)->toDateString()])->saveQuietly();
    $gone = Product::where('slug', 'matte-lip-crayon')->firstOrFail();
    $gone->forceFill(['expires_at' => now()->subDays(5)->toDateString()])->saveQuietly();

    $rows = Reports::nearExpiryRows(60)->keyBy('id');

    expect($rows->keys()->all())->toContain($soon->id, $gone->id)->not->toContain($later->id);
    expect($rows[$gone->id]['days_left'])->toBeLessThan(0);
    expect($rows[$soon->id]['days_left'])->toBeBetween(9, 10);
});

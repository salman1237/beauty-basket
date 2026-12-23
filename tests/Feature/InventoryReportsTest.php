<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Report\Http\Controllers\Admin\InventoryReportController as Reports;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('lists low-stock products sold-out first and ignores healthy ones', function () {
    [$low, $ok] = Product::query()->orderBy('id')->take(2)->get()->all();
    $low->forceFill(['manage_stock' => 1, 'qty' => 3])->saveQuietly();
    $ok->forceFill(['manage_stock' => 1, 'qty' => 80])->saveQuietly();

    $rows = Reports::lowStockRows(10);

    expect($rows->pluck('id')->all())->toContain($low->id)->not->toContain($ok->id);
    expect($rows->pluck('qty')->all())->toBe(collect($rows->pluck('qty')->all())->sort()->values()->all());
    expect(Reports::lowStockRows(2)->pluck('id')->all())->not->toContain($low->id);
});

it('lists near-expiry and expired products within the window', function () {
    [$soon, $later, $gone] = Product::query()->orderBy('id')->take(3)->get()->all();
    $soon->forceFill(['expires_at' => now()->addDays(10)->toDateString()])->saveQuietly();
    $later->forceFill(['expires_at' => now()->addDays(300)->toDateString()])->saveQuietly();
    $gone->forceFill(['expires_at' => now()->subDays(5)->toDateString()])->saveQuietly();

    $rows = Reports::nearExpiryRows(60)->keyBy('id');

    expect($rows->keys()->all())->toContain($soon->id, $gone->id)->not->toContain($later->id);
    expect($rows[$gone->id]['days_left'])->toBeLessThan(0);
    expect($rows[$soon->id]['days_left'])->toBeBetween(9, 10);
});

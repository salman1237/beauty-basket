<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\FlashSale\Entities\FlashSale;
use Modules\Product\Entities\Product;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function dealProduct(string $sku, int $price): Product
{
    return Product::create([
        'slug' => strtolower($sku) . '-' . uniqid(), 'sku' => $sku, 'price' => $price, 'manage_stock' => 0, 'in_stock' => 1, 'is_active' => 1,
        'en' => ['name' => "Deal {$sku}", 'description' => 'd'],
    ]);
}

it('prices products from several live campaigns at once and ignores expired ones', function () {
    $a = dealProduct('FD-A', 1000);
    $b = dealProduct('FD-B', 2000);
    $old = dealProduct('FD-C', 3000);

    $one = FlashSale::create(['en' => ['campaign_name' => 'Test Campaign One']]);
    $two = FlashSale::create(['en' => ['campaign_name' => 'Test Campaign Two']]);
    $expired = FlashSale::create(['en' => ['campaign_name' => 'Test Expired']]);

    $one->products()->sync([$a->id => ['end_date' => now()->addDays(2)->toDateString(), 'price' => 700, 'qty' => 10, 'position' => 0]]);
    $two->products()->sync([$b->id => ['end_date' => now()->addDays(5)->toDateString(), 'price' => 1500, 'qty' => 10, 'position' => 0]]);
    $expired->products()->sync([$old->id => ['end_date' => now()->subDay()->toDateString(), 'price' => 100, 'qty' => 10, 'position' => 0]]);
    FlashSale::flushLive();

    expect(FlashSale::contains($a))->toBeTrue()
        ->and(FlashSale::contains($b))->toBeTrue()
        ->and(FlashSale::contains($old))->toBeFalse()
        ->and((float) $a->fresh()->selling_price->amount())->toBe(700.0)
        ->and((float) $b->fresh()->selling_price->amount())->toBe(1500.0)
        ->and((float) $old->fresh()->selling_price->amount())->toBe(3000.0);

    $live = FlashSale::liveCampaigns()->pluck('id');
    expect($live)->toContain($one->id, $two->id)->not->toContain($expired->id);

    expect(FlashSale::findLiveBySlug($one->slug)?->id)->toBe($one->id)
        ->and(FlashSale::findLiveBySlug($expired->slug))->toBeNull();
});

<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Str;
use Modules\Product\Entities\Product;
use Modules\Variation\Entities\Variation;

uses(Tests\TestCase::class, DatabaseTransactions::class);

/** A throwaway shoe with 2 colours x 3 sizes (rolled back with the test transaction). */
function makeColourSizeShoe(): Product
{
    $shoe = Product::create(['sku' => 'TEST-CS-' . Str::random(5), 'manage_stock' => 0, 'in_stock' => 1, 'is_active' => 1, 'is_virtual' => 0,
        'price' => 1000, 'en' => ['name' => 'Test Colour Size Shoe', 'description' => 'Test']]);
    $axes = [];

    foreach ([['color', 'Color', [['Black', '#111111'], ['Nude', '#D9B99B']]], ['text', 'Size', [['38', '38'], ['39', '39'], ['40', '40']]]] as $pos => [$type, $name, $values]) {
        $variation = Variation::create(['uid' => Str::random(8), 'type' => $type, 'is_global' => false, 'position' => $pos + 1, 'en' => ['name' => $name]]);
        $shoe->variations()->attach($variation->id);
        $axes[] = collect($values)->map(fn ($v, $i) => $variation->values()->create(['uid' => Str::random(8), 'value' => $v[1], 'position' => $i + 1, 'en' => ['label' => $v[0]]])->uid)->all();
    }

    $i = 0;
    foreach ($axes[0] as $c) {
        foreach ($axes[1] as $s) {
            $shoe->variants()->withoutGlobalScope('active')->create([
                'uid' => Str::random(12), 'uids' => collect([$c, $s])->sort()->implode('.'), 'name' => "v{$i}", 'sku' => $shoe->sku . '-' . $i,
                'price' => 1000, 'manage_stock' => 0, 'in_stock' => 1, 'is_default' => $i === 0, 'is_active' => 1, 'position' => ++$i,
            ]);
        }
    }

    return $shoe;
}

it('labels a colour x size product card with its colour count, not every combination', function () {
    $shoe = makeColourSizeShoe();
    $card = Product::query()->forCard()->where('products.id', $shoe->id)->firstOrFail();

    expect($card->card_label)->toBe('2 Colours');
    expect(Product::find($shoe->id)->card_label)->toBe('2 Colours');
});

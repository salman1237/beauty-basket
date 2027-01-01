<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Modules\Order\Entities\Order;
use Modules\Order\Http\Controllers\Admin\OrderStatusController;
use Modules\Order\Http\Requests\StorePosOrderRequest;
use Modules\Order\Services\PosOrderService;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductVariant;

uses(Tests\TestCase::class);

beforeEach(fn () => DB::beginTransaction());
afterEach(fn () => DB::rollBack());

function trackStock(Product|ProductVariant $item, int $qty): void
{
    DB::table($item->getTable())->where('id', $item->id)->update(['manage_stock' => 1, 'qty' => $qty, 'in_stock' => 1]);
}

function posOrder(array $items, array $data = []): Order
{
    return app(PosOrderService::class)->create($data + [
        'items' => $items, 'source' => 'facebook', 'payment_method' => 'cash', 'status' => Order::COMPLETED,
    ]);
}

it('saves an offline sale at the catalogue price and takes it from the stock', function () {
    $product = Product::whereDoesntHave('variants')->first();
    trackStock($product, 10);

    $order = posOrder([['product_id' => $product->id, 'qty' => 2], ['product_id' => $product->id, 'qty' => 1]], ['discount' => 20])->fresh();
    $subTotal = $product->selling_price->amount() * 3;

    expect($product->fresh()->qty)->toBe(7)
        ->and($order->products)->toHaveCount(1)
        ->and($order->sub_total->amount())->toEqual($subTotal)
        ->and($order->total->amount())->toEqual($subTotal - 20)
        ->and($order->sourceName())->toBe('Facebook')
        ->and($order->payment_method)->toBe('Cash')
        ->and($order->hasAddress())->toBeFalse();
});

it('takes the stock of the chosen variant and records its options', function () {
    $product = Product::whereHas('variants')->first();
    $variant = $product->variants->first();
    trackStock($variant, 5);

    $order = posOrder([['product_id' => $product->id, 'variant_id' => $variant->id, 'qty' => 2]])->fresh();
    $variations = $order->products->first()->variations;

    expect($variant->fresh()->qty)->toBe(3)
        ->and($variations)->toHaveCount(count(explode('.', $variant->uids)))
        ->and($variant->name)->toContain($variations->first()->values->first()->label);
});

it('refuses to sell more than there is and leaves no half-saved order', function () {
    $product = Product::whereDoesntHave('variants')->first();
    trackStock($product, 1);
    $orders = Order::count();

    expect(fn () => posOrder([['product_id' => $product->id, 'qty' => 2]]))->toThrow(ValidationException::class, 'only 1 left')
        ->and($product->fresh()->qty)->toBe(1)
        ->and(Order::count())->toBe($orders);
});

it('refuses a product whose size or colour was not chosen, and a discount above the subtotal', function () {
    $withVariants = Product::whereHas('variants')->first();
    $simple = Product::whereDoesntHave('variants')->first();

    expect(fn () => posOrder([['product_id' => $withVariants->id, 'qty' => 1]]))->toThrow(ValidationException::class)
        ->and(fn () => posOrder([['product_id' => $simple->id, 'qty' => 1]], ['discount' => 9999999]))->toThrow(ValidationException::class);
});

it('adds the delivery charge and puts the stock back when the order is cancelled', function () {
    $product = Product::whereDoesntHave('variants')->first();
    trackStock($product, 4);

    $order = posOrder([['product_id' => $product->id, 'qty' => 1]], [
        'shipping_method' => 'outside_dhaka', 'shipping_cost' => 130, 'district' => 'Khulna', 'thana' => 'Koyra',
        'customer_name' => 'Test', 'customer_phone' => '+8801712345678', 'address' => 'House 1',
    ])->fresh();

    expect($order->total->amount())->toEqual($product->selling_price->amount() + 130)
        ->and($order->customer_phone)->toBe('01712345678')
        ->and($product->fresh()->qty)->toBe(3);

    request()->merge(['status' => Order::CANCELED]);
    app(OrderStatusController::class)->update($order, app(\Modules\Product\Services\Stock::class));

    expect($product->fresh()->qty)->toBe(4);
});

it('needs an address only when the order is delivered', function () {
    $sale = ['items' => [['product_id' => 1, 'qty' => 1]], 'source' => 'shop', 'payment_method' => 'cash', 'status' => 'completed'];
    $rules = (new StorePosOrderRequest)->rules();

    expect(Validator::make($sale, $rules)->passes())->toBeTrue()
        ->and(Validator::make($sale + ['shipping_method' => 'inside_dhaka'], $rules)->errors()->keys())
        ->toBe(['customer_name', 'customer_phone', 'district', 'thana', 'address']);
});

<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Checkout\Http\Controllers\PaymentCanceledController;
use Modules\Order\Entities\Order;
use Modules\Order\Http\Controllers\Admin\OrderStatusController;
use Modules\Order\Services\PosOrderService;
use Modules\Product\Entities\Product;
use Modules\Product\Exceptions\NotEnoughStockException;
use Modules\Product\Services\Stock;
use Modules\Report\Http\Controllers\Admin\InventoryReportController;
use Modules\Report\ProductsStockReport;
use Modules\Report\ProfitReport;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function simpleProduct(int $skip = 0): Product
{
    return Product::whereDoesntHave('variants')->orderBy('id')->skip($skip)->firstOrFail();
}

function setStock(Product $product, ?int $received = null, ?int $count = null, ?string $cost = null, ?int $variantId = null): Product
{
    app(Stock::class)->update($product->id, $variantId, $received, $count, $cost);

    return $product->fresh();
}

function sell(Product $product, int $qty, array $data = []): Order
{
    return app(PosOrderService::class)->create($data + [
        'items' => [['product_id' => $product->id, 'qty' => $qty]], 'source' => 'shop', 'payment_method' => 'cash', 'status' => Order::COMPLETED,
    ]);
}

function changeStatus(Order $order, string $status): void
{
    request()->merge(['status' => $status]);
    app(OrderStatusController::class)->update($order->fresh(), app(Stock::class));
}

function movements(Product $product): array
{
    return DB::table('stock_movements')->where('product_id', $product->id)->orderBy('id')->get()->map(fn ($m) => [$m->reason, $m->change, $m->qty_after])->all();
}

it('starts tracking when goods are received and averages the buying price', function () {
    $product = setStock(simpleProduct(), received: 10, cost: '100');

    expect([(int) $product->manage_stock, $product->qty, $product->cost_price])->toBe([1, 10, '100.0000']);

    $product = setStock($product, received: 30, cost: '150.50');

    expect([$product->qty, $product->cost_price])->toBe([40, '137.8750'])
        ->and(movements($product))->toBe([['received', 10, 10], ['received', 30, 40]]);
});

it('replaces the stock by a count and the buying price by a corrected one', function () {
    $product = setStock(setStock(simpleProduct(), received: 10, cost: '100'), count: 7);
    $product = setStock($product, cost: '90');

    expect([$product->qty, $product->cost_price])->toBe([7, '90.0000'])
        ->and(movements($product))->toBe([['received', 10, 10], ['counted', -3, 7], ['cost', 0, 7]]);
});

it('keeps the categories of a product whose stock changes', function () {
    $product = simpleProduct();
    $categories = $product->categories()->pluck('categories.id')->all();
    request()->merge(['items' => [['product_id' => $product->id, 'received' => 5]]]);

    setStock($product, received: 5);

    expect($categories)->not->toBeEmpty()->and($product->categories()->pluck('categories.id')->all())->toBe($categories);
});

it('asks for the size of a product that has sizes', function () {
    setStock(Product::whereHas('variants')->firstOrFail(), received: 5);
})->throws(ValidationException::class);

it('gives back exactly what an order took, once', function () {
    $product = setStock(simpleProduct(), received: 5);
    $order = sell($product, 2);
    expect($product->fresh()->qty)->toBe(3);

    changeStatus($order, Order::CANCELED);
    changeStatus($order, Order::REFUNDED);
    expect($product->fresh()->qty)->toBe(5);

    changeStatus($order, Order::PROCESSING);
    expect($product->fresh()->qty)->toBe(3)
        ->and(array_column(movements($product), 0))->toBe(['received', 'order', 'order_returned', 'order']);
});

it('does not add stock for an order made before the stock was tracked', function () {
    DB::table('products')->where('id', simpleProduct()->id)->update(['manage_stock' => 0, 'qty' => null]);
    $order = sell(simpleProduct(), 2);
    $product = setStock(simpleProduct(), received: 5);

    changeStatus($order, Order::CANCELED);

    expect($product->fresh()->qty)->toBe(5);
});

it('refuses to reopen a cancelled order whose goods were sold meanwhile', function () {
    $product = setStock(simpleProduct(), received: 3);
    $order = sell($product, 3);
    changeStatus($order, Order::CANCELED);
    sell($product, 2);

    expect(fn () => changeStatus($order, Order::PENDING))->toThrow(NotEnoughStockException::class)
        ->and($order->fresh()->status)->toBe(Order::CANCELED)
        ->and($product->fresh()->qty)->toBe(1);
});

it('treats stock below zero as sold out, and a product with sizes by its sizes', function () {
    $product = simpleProduct();
    DB::table('products')->where('id', $product->id)->update(['manage_stock' => 1, 'qty' => -1, 'in_stock' => 1]);
    expect($product->fresh()->isInStock())->toBeFalse();

    $sized = Product::whereHas('variants')->firstOrFail();
    DB::table('product_variants')->where('product_id', $sized->id)->update(['manage_stock' => 1, 'qty' => 0, 'in_stock' => 1]);
    expect($sized->fresh()->isInStock())->toBeFalse();

    setStock($sized, received: 1, variantId: $sized->variants->first()->id);
    expect($sized->fresh()->isInStock())->toBeTrue();
});

it('writes changes made on the product page to the history', function () {
    $product = setStock(simpleProduct(), received: 5);
    $product->forceFill(['qty' => 9])->save();

    $variant = Product::whereHas('variants')->firstOrFail()->variants->first();
    $variant->update(['manage_stock' => 1, 'qty' => 4]);
    $variant->update(['name' => $variant->name . ' ']);

    expect(movements($product))->toBe([['received', 5, 5], ['product_form', 4, 9]])
        ->and(DB::table('stock_movements')->where('product_variant_id', $variant->id)->pluck('change')->all())->toBe([4]);
});

it('never shows the buying price in product or order data', function () {
    $product = setStock(simpleProduct(), received: 5, cost: '123.45');
    $sized = Product::whereHas('variants')->firstOrFail();
    setStock($sized, received: 5, cost: '123.45', variantId: $sized->variants->first()->id);
    $order = sell($product, 1)->fresh('products');

    expect($product->toJson() . json_encode($product->clean()) . $sized->fresh()->load('variants')->toJson() . $order->toJson())
        ->not->toContain('cost_price')->not->toContain('unit_cost')->not->toContain('123.45');
});

it('only removes an unpaid order from the payment cancelled address', function () {
    $product = setStock(simpleProduct(), received: 5);
    $paid = sell($product, 1);
    $unpaid = sell($product, 2);
    DB::table('orders')->where('id', $unpaid->id)->update(['status' => Order::PENDING_PAYMENT]);
    $request = Request::create('/', 'GET', server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest']);

    foreach ([$paid, $unpaid] as $order) {
        app(PaymentCanceledController::class)->store($request, app(Stock::class), $order->id);
    }

    expect(Order::find($paid->id))->not->toBeNull()
        ->and(Order::withTrashed()->find($unpaid->id))->toBeNull()
        ->and($product->fresh()->qty)->toBe(4);
});

it('leaves deleted products out of the low stock report and lists sizes in the stock report', function () {
    $product = setStock(simpleProduct(), count: 0);
    expect(InventoryReportController::lowStockRows(0)->pluck('id'))->toContain($product->id);
    DB::table('products')->where('id', $product->id)->update(['deleted_at' => now()]);
    expect(InventoryReportController::lowStockRows(0)->pluck('id'))->not->toContain($product->id);

    $sized = Product::whereHas('variants')->firstOrFail();
    $variant = $sized->variants->first();
    setStock($sized, received: 4321, variantId: $variant->id);
    request()->merge(['quantity_above' => 4320]);
    $rows = (new ProductsStockReport)->report(Request::create('/'))->get();

    expect($rows)->toHaveCount(1)->and([$rows[0]->id, $rows[0]->variant_name, (int) $rows[0]->stock, (int) $rows[0]->available])->toBe([$sized->id, $variant->name, 4321, 1]);
});

it('works out profit and loss from completed orders', function () {
    DB::table('orders')->update(['deleted_at' => now()]);
    DB::table('products')->whereIn('id', [simpleProduct()->id, simpleProduct(1)->id, simpleProduct(2)->id])->update(['selling_price' => 500, 'cost_price' => null]);
    $good = setStock(simpleProduct(), received: 10, cost: '300');
    $bad = setStock(simpleProduct(1), received: 10, cost: '650.50');
    $unknown = simpleProduct(2);

    sell($good, 2, ['discount' => 100]);                          // 900 - 600 = 300
    sell($bad, 1);                                                // 500 - 650.50 = -150.50
    $late = sell($unknown, 1);                                    // no buying price yet
    sell($good, 1, ['status' => Order::PROCESSING]);              // not completed
    changeStatus(sell($good, 4), Order::CANCELED);
    setStock($good, cost: '1');                                   // must not change what was already sold

    $totals = ProfitReport::totals(now(), now());
    expect([(int) $totals->orders, (float) $totals->sales, (float) $totals->cost, (float) $totals->profit])->toBe([3, 1900.0, 1250.5, 149.5])
        ->and([(int) $totals->unknown_qty, (float) $totals->unknown_sales])->toBe([1, 500.0])
        ->and((int) ProfitReport::open(now(), now())->orders)->toBe(1)
        ->and(ProfitReport::byProduct(now(), now())->pluck('profit', 'product_id')->map(fn ($p) => (float) $p)->all())->toBe([$good->id => 300.0, $unknown->id => 0.0, $bad->id => -150.5]);

    setStock($unknown, cost: '200');                              // entered afterwards: the sale gets it
    expect((float) ProfitReport::totals(now(), now())->profit)->toBe(449.5)
        ->and((float) $late->fresh()->products->first()->unit_cost)->toBe(200.0)
        ->and((float) ProfitReport::byMonth()->firstWhere('month', now()->format('Y-m'))->profit)->toBe(449.5)
        ->and((int) ProfitReport::totals(now()->subDays(9), now()->subDays(8))->orders)->toBe(0);
});

<?php

use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Modules\Order\Services\PosOrderService;
use Modules\Product\Entities\Product;
use Modules\Setting\Http\Requests\UpdateSettingRequest;
use Modules\Storefront\MetaPixel;

uses(Tests\TestCase::class);

beforeEach(fn () => DB::beginTransaction());
afterEach(fn () => DB::rollBack());

const PIXEL = '123456789012345';

function setPixel(?string $id): void
{
    setting(['meta_pixel_id' => $id]);
    app()->forgetInstance('setting'); // read it back as the next request would
}

function visitPage(string $routeName, array $headers = []): void
{
    $request = Request::create('/');
    $request->headers->add($headers);
    $request->setRouteResolver(fn () => (new Route('GET', '/', []))->name($routeName));
    app()->instance('request', $request);
}

it('sends nothing until a valid pixel ID is set', function (?string $id, ?string $expected) {
    setPixel($id);
    visitPage('home');

    expect(MetaPixel::id())->toBe($expected);
})->with([[null, null], ['', null], ["1');alert(1)//", null], [PIXEL, PIXEL]]);

it('stays off on private pages and right after a password reset link', function () {
    setPixel(PIXEL);

    foreach (['reset', 'reset.complete', 'account.orders.index', 'track_order.create', 'track_order.show'] as $name) {
        visitPage($name);
        expect(MetaPixel::id())->toBeNull($name);
    }

    visitPage('login', ['referer' => 'http://localhost/en/password/reset/someone@example.com/code123']);
    expect(MetaPixel::id())->toBeNull();

    foreach (['login', 'products.show', 'checkout.create', 'checkout.complete.show'] as $name) {
        visitPage($name);
        expect(MetaPixel::id())->toBe(PIXEL, $name);
    }
});

it('reports a product with its ID and price', function () {
    $product = Product::whereDoesntHave('variants')->first();

    expect(MetaPixel::product($product))->toMatchArray([
        'content_ids' => [(string) $product->id], 'value' => round($product->selling_price->amount(), 2), 'currency' => 'BDT',
    ]);
});

it('reports the order total and items without customer details', function () {
    $product = Product::whereDoesntHave('variants')->first();
    $order = app(PosOrderService::class)->create([
        'items' => [['product_id' => $product->id, 'qty' => 2]], 'source' => 'facebook', 'payment_method' => 'cash',
        'status' => 'completed', 'customer_first_name' => 'Rahima', 'customer_phone' => '01712345678',
    ])->fresh();
    $data = MetaPixel::order($order);

    expect($data['value'])->toEqual(round($order->total->amount(), 2))
        ->and($data['num_items'])->toBe(2)
        ->and($data['contents'][0]['id'])->toBe((string) $product->id)
        ->and(json_encode($data))->not->toContain('Rahima')->not->toContain('01712345678');
});

it('accepts only a numeric pixel ID in the settings', function (?string $id, bool $ok) {
    $rule = (new UpdateSettingRequest)->rules()['meta_pixel_id'];

    expect(Validator::make(['meta_pixel_id' => $id], ['meta_pixel_id' => $rule])->passes())->toBe($ok);
})->with([[PIXEL, true], [null, true], ['abc', false], ["1');alert(1)//", false]]);

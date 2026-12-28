<?php

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Illuminate\Validation\ValidationException;
use Modules\Order\Entities\Order;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Http\Controllers\SteadfastWebhookController;
use Modules\Order\Services\PosOrderService;
use Modules\Order\Services\SteadfastCourier;
use Modules\Product\Entities\Product;
use Symfony\Component\HttpKernel\Exception\HttpException;

uses(Tests\TestCase::class);

beforeEach(function () {
    DB::beginTransaction();
    Http::preventStrayRequests();
    setting(['steadfast_enabled' => 1, 'steadfast_api_key' => 'test-key', 'steadfast_secret_key' => 'test-secret', 'steadfast_webhook_token' => 'hook-token']);
    app()->forgetInstance('setting');
});
afterEach(fn () => DB::rollBack());

function deliveryOrder(array $data = []): Order
{
    return app(PosOrderService::class)->create($data + [
        'items' => [['product_id' => Product::whereDoesntHave('variants')->first()->id, 'qty' => 1]],
        'source' => 'facebook', 'payment_method' => 'cod', 'status' => Order::PROCESSING,
        'customer_name' => 'Rahima Begum', 'customer_phone' => '01712345678',
        'address' => 'House 1, Road 2', 'district' => 'Khulna', 'thana' => 'Dumuria',
        'shipping_method' => 'outside_dhaka', 'shipping_cost' => 130,
    ])->fresh();
}

function fakeBooking(array $body = null, int $status = 200): void
{
    Http::fake(['*/create_order' => Http::response($body ?? [
        'status' => 200, 'consignment' => ['consignment_id' => 990001, 'tracking_code' => 'TRK990001', 'status' => 'in_review'],
    ], $status)]);
}

function bookOrder(Order $order, array $data = []): void
{
    app(SteadfastCourier::class)->book($order, $data + SteadfastCourier::parcel($order));
}

function webhook(array $payload, ?string $token = 'hook-token')
{
    $request = Illuminate\Http\Request::create('/webhooks/steadfast', 'POST', $payload);
    $token && $request->headers->set('Authorization', "Bearer {$token}");

    return app(SteadfastWebhookController::class)->store($request, app(SteadfastCourier::class));
}

it('prefills the parcel and collects cash only for cash on delivery', function () {
    $order = deliveryOrder();

    expect(SteadfastCourier::parcel($order))->toMatchArray([
        'recipient_name' => 'Rahima Begum', 'recipient_phone' => '01712345678',
        'recipient_address' => 'House 1, Road 2, Dumuria, Khulna', 'cod_amount' => (int) round($order->total->amount()),
    ])->and(SteadfastCourier::parcel(deliveryOrder(['payment_method' => 'bkash']))['cod_amount'])->toBe(0);
});

it('books the parcel once and saves its tracking code', function () {
    fakeBooking();
    $order = deliveryOrder();
    bookOrder($order);

    expect($order->fresh())->steadfast_consignment_id->toBe('990001')->tracking_number->toBe('TRK990001')
        ->courier_name->toBe('Steadfast')->steadfast_status->toBe('in_review')->status->toBe(Order::PROCESSING);

    Http::assertSent(fn ($r) => $r->hasHeader('Api-Key', 'test-key') && $r->hasHeader('Secret-Key', 'test-secret')
        && $r['invoice'] === "SV-{$order->id}" && $r['cod_amount'] === (int) round($order->total->amount()));

    expect(fn () => bookOrder($order))->toThrow(ValidationException::class);
    Http::assertSentCount(1);
});

it('tells the staff why a parcel was not booked and saves nothing', function (array $body, int $status, string $message) {
    fakeBooking($body, $status);
    $order = deliveryOrder();

    expect(fn () => bookOrder($order))->toThrow(ValidationException::class, $message)
        ->and($order->fresh()->steadfast_consignment_id)->toBeNull();
    Http::assertSentCount(1);
})->with([
    [['message' => 'Unauthorized'], 401, 'did not accept the keys'],
    [['message' => 'Too many'], 429, 'Wait an hour'],
    [['status' => 400, 'errors' => ['invoice' => ['The invoice has already been taken.']]], 200, 'already has a parcel'],
    [['status' => 422, 'errors' => ['recipient_phone' => ['Phone is invalid.']]], 422, 'Phone is invalid.'],
    [[], 500, 'HTTP 500'],
]);

it('survives Steadfast being unreachable', function () {
    Http::fake(fn () => throw new ConnectionException('timeout'));

    expect(fn () => bookOrder(deliveryOrder()))->toThrow(ValidationException::class, 'may or may not be booked');
});

it('does not offer booking for closed, unpaid or address-less orders', function () {
    expect(SteadfastCourier::canBook(deliveryOrder()))->toBeTrue()
        ->and(SteadfastCourier::canBook(deliveryOrder(['status' => Order::COMPLETED])))->toBeFalse()
        ->and(SteadfastCourier::canBook(deliveryOrder(['shipping_method' => null, 'address' => null])))->toBeFalse();

    $unpaid = deliveryOrder();
    $unpaid->status = Order::PENDING_PAYMENT;
    expect(SteadfastCourier::canBook($unpaid))->toBeFalse();
});

it('rejects status updates without the right token', function (?string $token) {
    expect(fn () => webhook(['consignment_id' => 1, 'status' => 'delivered'], $token))->toThrow(HttpException::class);
})->with([null, 'wrong']);

it('completes the order once when the parcel is delivered', function () {
    Event::fake([OrderStatusChanged::class]);
    $order = deliveryOrder();
    $order->update(['steadfast_consignment_id' => '990001']);

    webhook(['consignment_id' => 990001, 'status' => 'Delivered', 'updated_at' => '2026-12-28 15:00:00']);
    webhook(['consignment_id' => 990001, 'status' => 'Delivered', 'updated_at' => '2026-12-28 15:00:00']);
    webhook(['consignment_id' => 990001, 'status' => 'pending', 'updated_at' => '2026-12-28 09:00:00']); // late arrival

    expect($order->fresh())->status->toBe(Order::COMPLETED)->steadfast_status->toBe('delivered');
    Event::assertDispatchedTimes(OrderStatusChanged::class, 1);
});

it('keeps the order open and the stock untouched when the parcel is cancelled', function () {
    $order = deliveryOrder();
    $order->update(['steadfast_consignment_id' => '990001']);

    webhook(['consignment_id' => 990001, 'status' => 'cancelled', 'updated_at' => '2026-12-28 15:00:00']);

    expect($order->fresh())->status->toBe(Order::PROCESSING)->steadfast_status->toBe('cancelled');
});

it('does not reopen a canceled order and ignores unknown parcels and other events', function () {
    $order = deliveryOrder();
    $order->update(['steadfast_consignment_id' => '990001', 'status' => Order::CANCELED]);

    webhook(['consignment_id' => 990001, 'status' => 'delivered']);
    expect($order->fresh()->status)->toBe(Order::CANCELED);

    expect(webhook(['consignment_id' => 5, 'status' => 'delivered'])->status())->toBe(200)
        ->and(webhook(['notification_type' => 'payout', 'consignment_id' => ['x']])->status())->toBe(200);
});

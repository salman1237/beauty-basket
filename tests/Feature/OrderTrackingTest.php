<?php

use Modules\Order\Entities\Order;

uses(Tests\TestCase::class);
use Modules\Storefront\Http\Controllers\OrderTrackingController as Tracking;

it('matches phone numbers regardless of prefix formatting', function () {
    expect(Tracking::samePhone('01712345678', '+8801712345678'))->toBeTrue();
    expect(Tracking::samePhone('8801712345678', '017-1234-5678'))->toBeTrue();
    expect(Tracking::samePhone('01712345678', '01712345679'))->toBeFalse();
    expect(Tracking::samePhone(null, '01712345678'))->toBeFalse();
    expect(Tracking::samePhone('123', '123'))->toBeFalse();
});

it('builds a timeline from order state', function () {
    $order = new Order(['status' => Order::PROCESSING]);
    $steps = collect(Tracking::timeline($order))->mapWithKeys(fn ($s) => [$s[0] => $s[1]]);
    expect($steps['processing'])->toBeTrue()->and($steps['shipped'])->toBeFalse();

    $order->tracking_number = 'TRK1';
    $steps = collect(Tracking::timeline($order))->mapWithKeys(fn ($s) => [$s[0] => $s[1]]);
    expect($steps['shipped'])->toBeTrue()->and($steps['delivered'])->toBeFalse();

    $order->status = Order::COMPLETED;
    $steps = collect(Tracking::timeline($order))->mapWithKeys(fn ($s) => [$s[0] => $s[1]]);
    expect($steps['delivered'])->toBeTrue();

    $order->status = Order::CANCELED;
    expect(collect(Tracking::timeline($order))->pluck(0)->all())->toBe(['placed', 'canceled']);
});

it('stores courier fields on orders', function () {
    expect(\Illuminate\Support\Facades\Schema::hasColumns('orders', ['courier_name', 'tracking_number']))->toBeTrue();
});

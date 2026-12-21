<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Order\Entities\Order;
use Modules\User\Entities\LoyaltyEntry;
use Modules\User\Loyalty;

uses(Tests\TestCase::class, DatabaseTransactions::class);

function fakeOrder(int $userId, int $id, string $status, float $total): Order
{
    $order = new Order();
    $order->setRawAttributes(['id' => $id, 'customer_id' => $userId, 'status' => $status, 'total' => $total, 'currency' => 'BDT', 'currency_rate' => 1]);

    return $order;
}

it('awards points once, only for completed orders', function () {
    $uid = \DB::table('users')->value('id');
    $before = Loyalty::balance($uid);

    expect(Loyalty::awardForOrder(fakeOrder($uid, 900001, Order::PENDING, 2500)))->toBe(0);

    $earned = Loyalty::awardForOrder(fakeOrder($uid, 900001, Order::COMPLETED, 2500));
    expect($earned)->toBe(25 * Loyalty::earnPer100());
    expect(Loyalty::awardForOrder(fakeOrder($uid, 900001, Order::COMPLETED, 2500)))->toBe(0);
    expect(Loyalty::balance($uid))->toBe($before + $earned);
});

it('redeems points into a single-use coupon and refuses overspending', function () {
    $uid = \DB::table('users')->value('id');
    Loyalty::adjust($uid, 100, 'test');
    $before = Loyalty::balance($uid);

    expect(Loyalty::redeem($uid, $before + 1))->toBeNull();

    $coupon = Loyalty::redeem($uid, 40);
    expect($coupon)->not->toBeNull();
    expect($coupon->value->amount())->toEqual(40 * Loyalty::pointValue());
    expect($coupon->usage_limit_per_coupon)->toBe(1);
    expect(Loyalty::balance($uid))->toBe($before - 40);
    expect(LoyaltyEntry::where('user_id', $uid)->where('reason', 'redeem')->exists())->toBeTrue();
});

it('computes points from an amount using the earn rate', function () {
    expect(Loyalty::pointsFor(99))->toBe(0);
    expect(Loyalty::pointsFor(1000))->toBe(10 * Loyalty::earnPer100());
});

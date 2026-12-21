<?php

namespace Modules\User;

use Modules\Coupon\Entities\Coupon;
use Modules\Order\Entities\Order;
use Illuminate\Support\Facades\DB;
use Modules\User\Entities\LoyaltyEntry;

/**
 * Loyalty points. The ledger is the single source of truth: balance = sum(points).
 * Redemption mints a single-use fixed-value coupon, so cart/checkout core is untouched.
 */
class Loyalty
{
    public static function earnPer100(): int
    {
        return max(0, (int) setting('loyalty_points_per_100', 1));
    }


    /** BDT value of one point. */
    public static function pointValue(): int
    {
        return max(1, (int) setting('loyalty_point_value', 1));
    }


    public static function pointsFor(float|int $amount): int
    {
        return (int) floor($amount / 100) * self::earnPer100();
    }


    public static function balance(int $userId): int
    {
        return (int) LoyaltyEntry::where('user_id', $userId)->sum('points');
    }


    /** Award points for a completed order, once per order. */
    public static function awardForOrder(Order $order): int
    {
        if ($order->status !== Order::COMPLETED || ! $order->customer_id) {
            return 0;
        }

        $points = self::pointsFor($order->total->amount());

        if ($points <= 0 || LoyaltyEntry::where('order_id', $order->id)->where('reason', 'earn')->exists()) {
            return 0;
        }

        LoyaltyEntry::create([
            'user_id' => $order->customer_id,
            'points' => $points,
            'reason' => 'earn',
            'order_id' => $order->id,
            'note' => '#' . $order->id,
        ]);

        return $points;
    }


    public static function adjust(int $userId, int $points, ?string $note = null): void
    {
        if ($points === 0) {
            return;
        }

        LoyaltyEntry::create(['user_id' => $userId, 'points' => $points, 'reason' => 'adjust', 'note' => $note]);
    }


    /** Spend points and return a single-use coupon worth points * pointValue BDT. Null if not enough points. */
    public static function redeem(int $userId, int $points): ?Coupon
    {
        if ($points < 1) {
            return null;
        }

        return DB::transaction(function () use ($userId, $points) {
            // Lock the user's ledger rows so two parallel requests cannot overspend.
            LoyaltyEntry::where('user_id', $userId)->lockForUpdate()->get();

            if (self::balance($userId) < $points) {
                return null;
            }

            $coupon = Coupon::create([
                'name' => 'Loyalty ' . $points,
                'code' => 'LP-' . strtoupper(\Illuminate\Support\Str::random(8)),
                'is_percent' => false,
                'value' => $points * self::pointValue(),
                'free_shipping' => false,
                'is_active' => true,
                'usage_limit_per_coupon' => 1,
                'usage_limit_per_customer' => 1,
            ]);

            LoyaltyEntry::create(['user_id' => $userId, 'points' => -$points, 'reason' => 'redeem', 'note' => $coupon->code]);

            return $coupon;
        });
    }
}

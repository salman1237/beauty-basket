<?php

namespace Modules\Report;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Order\Entities\Order;

/**
 * Profit = what customers paid for the goods (after discounts) minus what the goods cost the shop.
 * Delivery charges are left out on both sides. All sums are made by the database, in decimals.
 */
class ProfitReport
{
    /** Confirmed or on their way, but the money is not in yet. */
    private const OPEN = [Order::PENDING, Order::PROCESSING, Order::ON_HOLD];

    /** The line after its share of the order's discount. */
    private const SALE = '(l.line_total - IF(o.sub_total > 0, o.discount * l.line_total / o.sub_total, 0))';


    public static function totals(Carbon $from, Carbon $to): object
    {
        return self::sums(self::lines([Order::COMPLETED], $from, $to))->first();
    }


    public static function open(Carbon $from, Carbon $to): object
    {
        return self::sums(self::lines(self::OPEN, $from, $to))->first();
    }


    public static function byProduct(Carbon $from, Carbon $to): Collection
    {
        return self::sums(self::lines([Order::COMPLETED], $from, $to))->addSelect('l.product_id')
            ->groupBy('l.product_id')->orderByDesc('profit')->orderByDesc('sales')->get();
    }


    /** The last twelve months, newest first; months without a sale are left out. */
    public static function byMonth(): Collection
    {
        return self::sums(self::lines([Order::COMPLETED], now()->startOfMonth()->subMonths(11), now()))
            ->selectRaw("DATE_FORMAT(o.created_at, '%Y-%m') as month")
            ->groupBy('month')->orderByDesc('month')->get();
    }


    private static function lines(array $statuses, Carbon $from, Carbon $to)
    {
        return DB::table('order_products as l')
            ->join('orders as o', 'o.id', '=', 'l.order_id')
            ->whereNull('o.deleted_at')
            ->whereIn('o.status', $statuses)
            ->whereBetween('o.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }


    /** Lines without a buying price count as sales but not in the profit; they are reported separately. */
    private static function sums($query)
    {
        $sale = self::SALE;

        return $query->selectRaw("
            COUNT(DISTINCT o.id) as orders,
            COALESCE(SUM(l.qty), 0) as qty,
            COALESCE(SUM({$sale}), 0) as sales,
            COALESCE(SUM(l.unit_cost * l.qty), 0) as cost,
            COALESCE(SUM(IF(l.unit_cost IS NULL, 0, {$sale} - l.unit_cost * l.qty)), 0) as profit,
            COALESCE(SUM(IF(l.unit_cost IS NULL, l.qty, 0)), 0) as unknown_qty,
            COALESCE(SUM(IF(l.unit_cost IS NULL, {$sale}, 0)), 0) as unknown_sales
        ");
    }
}

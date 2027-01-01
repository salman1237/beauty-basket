<?php

namespace Modules\Product\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Order\Entities\Order;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductVariant;
use Modules\Product\Exceptions\NotEnoughStockException;

/**
 * Every stock change goes through here and is written to `stock_movements`.
 *
 * It writes with the query builder on purpose: saving a Product model during a request replaces its categories,
 * tags and related products with what the request holds (see Product::booted()).
 */
class Stock
{
    public const RECEIVED = 'received';
    public const COUNTED = 'counted';
    public const COST = 'cost';
    public const PRODUCT_FORM = 'product_form';
    public const ORDER = 'order';
    public const ORDER_RETURNED = 'order_returned';

    public const REASONS = [self::RECEIVED, self::COUNTED, self::COST, self::PRODUCT_FORM, self::ORDER, self::ORDER_RETURNED];


    /**
     * Call this first in the transaction that saves an order. Saving the order lines puts a shared lock on the products,
     * and two customers who both hold one could then not take the stock (a deadlock).
     *
     * @param Collection<int, array{0: int, 1: int|null}> $items product id, variant id
     */
    public function lockForSale(Collection $items): void
    {
        $items->unique()->sort()->each(fn ($item) => $this->lock($item[0], $item[1]));
    }


    /**
     * Take what the order still needs. Items whose stock is not tracked are skipped.
     *
     * @throws NotEnoughStockException and then nothing is taken
     */
    public function takeForOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($this->orderItems($order) as $line) {
                $item = $this->lock($line->product_id, $line->product_variant_id);

                if (! $item?->manage_stock) {
                    continue;
                }

                $needed = (int) $line->qty - $this->takenBy($order, $line);

                if ($needed <= 0) {
                    continue;
                }

                if ((int) $item->qty < $needed) {
                    throw new NotEnoughStockException(trans('product::stock.not_enough', [
                        'name' => Product::withoutGlobalScopes()->find($line->product_id)?->name,
                        'left' => max(0, (int) $item->qty),
                    ]));
                }

                $this->move($line->product_id, $line->product_variant_id, (int) $item->qty - $needed, -$needed, self::ORDER, $order->id);
            }
        });
    }


    /** Put back exactly what the order took: nothing when it took nothing or was already returned. */
    public function returnFromOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            foreach ($this->orderItems($order) as $line) {
                $item = $this->lock($line->product_id, $line->product_variant_id);
                $taken = $this->takenBy($order, $line);

                if ($item?->manage_stock && $taken > 0) {
                    $this->move($line->product_id, $line->product_variant_id, (int) $item->qty + $taken, $taken, self::ORDER_RETURNED, $order->id);
                }
            }
        });
    }


    /**
     * One row of the Stock page: pieces `received`, or the `count` on the shelf, and the buying price (`cost`) of one piece.
     * A count starts the tracking of an item. New pieces at another price give the average buying price.
     */
    public function update(int $productId, ?int $variantId, ?int $received, ?int $count, ?string $cost): void
    {
        DB::transaction(function () use ($productId, $variantId, $received, $count, $cost) {
            $item = $this->lock($productId, $variantId);

            if (! $item || (! $variantId && DB::table('product_variants')->where('product_id', $productId)->whereNull('deleted_at')->exists())) {
                throw ValidationException::withMessages(['items' => trans('product::stock.item_unavailable')]);
            }

            $before = $item->manage_stock ? (int) $item->qty : 0;
            $after = $count ?? $before + (int) $received;
            $countsStock = $count !== null || $received;

            if ($cost !== null) {
                $this->setCost($productId, $variantId, $this->averageCost($item->cost_price, $before, $cost, (int) $received));
            }

            if ($countsStock) {
                $this->table($variantId)->where('id', $variantId ?? $productId)->update(['manage_stock' => 1] + ($after > 0 ? ['in_stock' => 1] : []));
                $this->move($productId, $variantId, $after, $after - $before, $received ? self::RECEIVED : self::COUNTED, null, $cost);
            } elseif ($cost !== null) {
                $this->log($productId, $variantId, 0, $item->manage_stock ? $before : null, self::COST, null, $cost);
            }
        });
    }


    /** Called when a product or size is saved outside this class, mostly with the product form. */
    public function logSaved(Product|ProductVariant $item): void
    {
        $tracked = $item->getOriginal('manage_stock') && ! $item->wasRecentlyCreated;
        $before = $tracked ? (int) $item->getOriginal('qty') : 0;

        if ($item->manage_stock && ((int) $item->qty !== $before || ! $tracked)) {
            [$productId, $variantId] = $item instanceof ProductVariant ? [$item->product_id, $item->id] : [$item->id, null];

            $this->log($productId, $variantId, (int) $item->qty - $before, (int) $item->qty, self::PRODUCT_FORM);
        }
    }


    public static function costOf(int $productId, ?int $variantId): ?string
    {
        return DB::table($variantId ? 'product_variants' : 'products')->where('id', $variantId ?? $productId)->value('cost_price');
    }


    private function averageCost(?string $oldCost, int $oldQty, string $cost, int $received): string
    {
        if ($oldCost === null || $oldQty <= 0 || ! $received) {
            return $cost;
        }

        // Done by the database, in decimals.
        return DB::selectOne('select round((cast(? as decimal(18,4)) * ? + cast(? as decimal(18,4)) * ?) / ?, 4) as cost', [
            $oldCost, $oldQty, $cost, $received, $oldQty + $received,
        ])->cost;
    }


    /** Sales made before the first buying price was known get that price, or they would be missing from the profit report. */
    private function setCost(int $productId, ?int $variantId, string $cost): void
    {
        $this->table($variantId)->where('id', $variantId ?? $productId)->update(['cost_price' => $cost]);

        DB::table('order_products')->where('product_id', $productId)->where('product_variant_id', $variantId)
            ->whereNull('unit_cost')->update(['unit_cost' => $cost]);
    }


    /** Always in the same order, so that two orders cannot wait for each other. */
    private function orderItems(Order $order): Collection
    {
        return DB::table('order_products')->where('order_id', $order->id)
            ->selectRaw('product_id, product_variant_id, sum(qty) as qty')
            ->groupBy('product_id', 'product_variant_id')
            ->orderBy('product_id')->orderBy('product_variant_id')
            ->get();
    }


    private function takenBy(Order $order, object $line): int
    {
        return -1 * (int) DB::table('stock_movements')->where('order_id', $order->id)
            ->where('product_id', $line->product_id)->where('product_variant_id', $line->product_variant_id)
            ->lockForUpdate()->sum('change');
    }


    private function lock(int $productId, ?int $variantId): ?object
    {
        return $this->table($variantId)->where('id', $variantId ?? $productId)
            ->when($variantId, fn ($query) => $query->where('product_id', $productId))
            ->whereNull('deleted_at')->lockForUpdate()->first(['manage_stock', 'qty', 'cost_price']);
    }


    private function table(?int $variantId)
    {
        return DB::table($variantId ? 'product_variants' : 'products');
    }


    private function move(int $productId, ?int $variantId, int $after, int $change, string $reason, ?int $orderId = null, ?string $cost = null): void
    {
        $this->table($variantId)->where('id', $variantId ?? $productId)->update(['qty' => $after]);
        $this->log($productId, $variantId, $change, $after, $reason, $orderId, $cost);
    }


    private function log(int $productId, ?int $variantId, int $change, ?int $after, string $reason, ?int $orderId = null, ?string $cost = null): void
    {
        DB::table('stock_movements')->insert([
            'product_id' => $productId,
            'product_variant_id' => $variantId,
            'order_id' => $orderId,
            // A customer's own order is not a change made by staff.
            'user_id' => request()->routeIs('*admin.*') ? auth()->id() : null,
            'reason' => $reason,
            'change' => $change,
            'qty_after' => $after,
            'unit_cost' => $cost,
            'created_at' => now(),
        ]);
    }
}

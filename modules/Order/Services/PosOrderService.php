<?php

namespace Modules\Order\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Currency\Entities\CurrencyRate;
use Modules\Order\Entities\Order;
use Modules\Order\Entities\OrderProduct;
use Modules\Order\Rules\BangladeshMobile;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductVariant;
use Modules\Product\Services\ChosenProductVariations;
use Modules\Support\Money;
use Modules\Variation\Entities\VariationValue;

/**
 * Orders the staff enter for sales made outside the website (shop, Facebook, phone).
 * Prices come from the catalogue, never from the browser, and the stock is taken in the same transaction.
 */
class PosOrderService
{
    /** @throws ValidationException when an item is unknown or there is not enough stock */
    public function create(array $data): Order
    {
        return DB::transaction(function () use ($data) {
            $lines = $this->lines($data['items']);
            $subTotal = $lines->reduce(fn (Money $sum, $line) => $sum->add($line['total']), Money::inDefaultCurrency(0));
            $discount = Money::inDefaultCurrency($data['discount'] ?? 0);

            if ($discount->greaterThan($subTotal)) {
                throw ValidationException::withMessages(['discount' => trans('order::pos.errors.discount_too_high')]);
            }

            $order = Order::create($this->attributes($data, $subTotal, $discount));

            $lines->each(fn ($line) => $this->storeLine($order, $line));

            return $order;
        });
    }


    /** Locks each product or variant, checks its stock and works out the line total. */
    private function lines(array $items): Collection
    {
        return collect($items)
            ->groupBy(fn ($item) => $item['product_id'] . '-' . ($item['variant_id'] ?? ''))
            ->values()
            ->map(function (Collection $same) {
                $qty = (int) $same->sum('qty');
                $product = Product::lockForUpdate()->find($same[0]['product_id']);
                $variant = empty($same[0]['variant_id']) ? null : ProductVariant::lockForUpdate()
                    ->where('product_id', $same[0]['product_id'])
                    ->find($same[0]['variant_id']);

                if (! $product || (! $variant && (! empty($same[0]['variant_id']) || $product->variants()->exists()))) {
                    throw ValidationException::withMessages(['items' => trans('order::pos.errors.item_unavailable')]);
                }

                $item = $variant ?? $product;

                $this->ensureInStock($item, $qty, $variant ? "{$product->name} ({$variant->name})" : $product->name);

                return [
                    'product' => $product,
                    'variant' => $variant,
                    'item' => $item,
                    'qty' => $qty,
                    'total' => $item->selling_price->multiply($qty),
                ];
            });
    }


    private function ensureInStock(Product|ProductVariant $item, int $qty, string $name): void
    {
        $left = $item->isInStock() ? ($item->manage_stock ? (int) $item->qty : $qty) : 0;

        if ($left < $qty) {
            throw ValidationException::withMessages([
                'items' => trans('order::pos.errors.not_enough_stock', ['name' => $name, 'left' => $left, 'qty' => $qty]),
            ]);
        }
    }


    private function storeLine(Order $order, array $line): void
    {
        /** @var OrderProduct $orderProduct */
        $orderProduct = $order->products()->create([
            'product_id' => $line['product']->id,
            'product_variant_id' => $line['variant']?->id,
            'unit_price' => $line['item']->selling_price->amount(),
            'qty' => $line['qty'],
            'line_total' => $line['total']->amount(),
        ]);

        if ($line['variant']) {
            $orderProduct->storeVariations($this->variations($line['product'], $line['variant']));
        }

        if ($line['item']->manage_stock) {
            $line['item']->decrement('qty', $line['qty']);
        }
    }


    /** The chosen colour, size, ... of a variant, in the form the cart uses. */
    private function variations(Product $product, ProductVariant $variant)
    {
        $chosen = VariationValue::whereIn('uid', explode('.', $variant->uids))->get()->pluck('id', 'variation.id')->all();

        return (new ChosenProductVariations($product, $chosen))->getEntities();
    }


    private function attributes(array $data, Money $subTotal, Money $discount): array
    {
        $delivered = ! empty($data['shipping_method']);
        $shippingCost = Money::inDefaultCurrency($delivered ? ($data['shipping_cost'] ?? 0) : 0);

        $address = [
            'first_name' => ($data['customer_name'] ?? null) ?: trans('order::pos.walk_in_customer'),
            'last_name' => '',
            'address_1' => $data['address'] ?? '',
            'city' => $data['district'] ?? '',
            'state' => $data['thana'] ?? '',
            'zip' => '',
            'country' => 'BD',
        ];

        return [
            'source' => $data['source'],
            'customer_email' => '',
            'customer_phone' => BangladeshMobile::normalize($data['customer_phone'] ?? null) ?: null,
            'customer_first_name' => $address['first_name'],
            'customer_last_name' => '',
            ...collect($address)->mapWithKeys(fn ($value, $key) => ["billing_{$key}" => $value ?? ''])->all(),
            ...collect($address)->mapWithKeys(fn ($value, $key) => ["shipping_{$key}" => $value ?? ''])->all(),
            'billing_district' => $data['district'] ?? null,
            'billing_thana' => $data['thana'] ?? null,
            'sub_total' => $subTotal->amount(),
            'shipping_method' => $delivered ? $data['shipping_method'] : null,
            'shipping_cost' => $shippingCost->amount(),
            'discount' => $discount->amount(),
            'total' => $subTotal->subtract($discount)->add($shippingCost)->amount(),
            'payment_method' => $data['payment_method'],
            'currency' => setting('default_currency'),
            'currency_rate' => CurrencyRate::for(setting('default_currency')),
            'locale' => locale(),
            'status' => $data['status'],
            'note' => $data['note'] ?? null,
        ];
    }
}

<?php

namespace Modules\Storefront;

use Modules\Support\Money;
use Modules\Product\Entities\Product;
use Modules\Order\Entities\Order;

/**
 * Data for the Meta (Facebook) Pixel. Only product and price data goes out:
 * never a customer's name, phone, email or address.
 */
class MetaPixel
{
    /**
     * Pages whose address or content is private to one customer.
     */
    private const PRIVATE_ROUTES = ['reset*', 'account.*', 'track_order.*'];


    /**
     * The pixel ID to use on the current page, or null when nothing may be sent.
     */
    public static function id(): ?string
    {
        $id = trim((string) setting('meta_pixel_id'));

        if (!preg_match('/^\d{10,20}$/', $id) || request()->routeIs(...self::PRIVATE_ROUTES)) {
            return null;
        }

        // The pixel also reports the previous page, and a reset link holds the customer's email and code.
        if (str_contains((string) request()->headers->get('referer'), '/password/reset')) {
            return null;
        }

        return $id;
    }


    public static function product(Product $product): array
    {
        $price = ($product->variant ?? $product)->selling_price;

        return [
            'content_type' => 'product',
            'content_ids' => [(string) $product->id],
            'content_name' => $product->name,
        ] + self::money($price->convertToCurrentCurrency());
    }


    /**
     * @param \Modules\Cart\Cart $cart
     */
    public static function cart($cart): array
    {
        $items = $cart->items()->map(fn ($item) => [$item->product->id, $item->qty, $item->unitPrice()]);

        return self::contents($items) + self::money($cart->subTotal()->convertToCurrentCurrency());
    }


    public static function order(Order $order): array
    {
        $items = $order->products->map(fn ($item) => [$item->product_id, $item->qty, $item->unit_price]);

        return self::contents($items) + self::money($order->total);
    }


    private static function contents($items): array
    {
        return [
            'content_type' => 'product',
            'content_ids' => $items->map(fn ($item) => (string) $item[0])->unique()->values()->all(),
            'contents' => $items->map(fn ($item) => [
                'id' => (string) $item[0],
                'quantity' => (int) $item[1],
                'item_price' => round($item[2]->amount(), 2),
            ])->values()->all(),
            'num_items' => (int) $items->sum(fn ($item) => $item[1]),
        ];
    }


    private static function money(Money $money): array
    {
        return ['value' => round($money->amount(), 2), 'currency' => $money->currency()];
    }
}

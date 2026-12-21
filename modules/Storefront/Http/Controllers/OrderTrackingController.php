<?php

namespace Modules\Storefront\Http\Controllers;

use Illuminate\Contracts\View\View;
use Modules\Order\Entities\Order;

class OrderTrackingController
{
    public function create(): View
    {
        return view('storefront::public.track_order.index', ['order' => null, 'searched' => false]);
    }


    public function show(): View
    {
        $data = request()->validate([
            'order_number' => ['required', 'digits_between:1,12'],
            'phone' => ['required', 'string', 'max:20'],
        ]);

        $order = Order::find((int) $data['order_number']);

        // Same answer for "no such order" and "wrong phone": never reveal which one failed.
        if ($order && ! self::samePhone($order->customer_phone, $data['phone'])) {
            $order = null;
        }

        return view('storefront::public.track_order.index', ['order' => $order, 'searched' => true]);
    }


    /** Compare the last 10 digits so 017..., +88017... and 88017... all match. */
    public static function samePhone(?string $a, ?string $b): bool
    {
        $tail = fn (?string $p) => substr(preg_replace('/\D+/', '', (string) $p), -10);

        return strlen($tail($a)) === 10 && $tail($a) === $tail($b);
    }


    /** Timeline steps: label key, reached?, date. */
    public static function timeline(Order $order): array
    {
        $done = in_array($order->status, [Order::COMPLETED], true);
        $shipped = filled($order->tracking_number) || $done;
        $processing = $shipped || in_array($order->status, [Order::PROCESSING], true);
        $canceled = in_array($order->status, [Order::CANCELED, Order::REFUNDED], true);

        return $canceled
            ? [['placed', true], ['canceled', true]]
            : [['placed', true], ['processing', $processing], ['shipped', $shipped], ['delivered', $done]];
    }
}

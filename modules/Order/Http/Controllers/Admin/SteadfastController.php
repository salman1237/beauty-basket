<?php

namespace Modules\Order\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Modules\Order\Entities\Order;
use Modules\Order\Http\Requests\BookSteadfastRequest;
use Modules\Order\Services\SteadfastCourier;

class SteadfastController
{
    public function store(Order $order, BookSteadfastRequest $request, SteadfastCourier $courier)
    {
        $courier->book($order, $request->validated());

        return back()->withSuccess(trans('order::steadfast.booked', ['code' => $order->tracking_number]));
    }


    public function refresh(Order $order, SteadfastCourier $courier)
    {
        abort_if(blank($order->steadfast_consignment_id) || ! SteadfastCourier::enabled(), 404);

        $courier->refresh($order);

        return back()->withSuccess(trans('order::steadfast.refreshed', ['status' => SteadfastCourier::statusLabel($order->steadfast_status)]));
    }


    /** Try the keys typed in the settings form, before they are saved. */
    public function test(Request $request, SteadfastCourier $courier)
    {
        $keys = $request->validate([
            'steadfast_api_key' => ['required', 'string', 'max:255'],
            'steadfast_secret_key' => ['required', 'string', 'max:255'],
        ]);

        $balance = $courier->balance(trim($keys['steadfast_api_key']), trim($keys['steadfast_secret_key']));

        return ['message' => trans('order::steadfast.connected', ['balance' => number_format($balance)])];
    }
}

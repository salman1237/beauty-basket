<?php

namespace Modules\Checkout\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Order\Entities\Order;
use Modules\Product\Services\Stock;

class PaymentCanceledController
{
    /** The customer gave up at the payment page: remove the unpaid order and put its stock back. */
    public function store(Request $request, Stock $stock, $orderId)
    {
        // The address needs no login, so it may only remove an order that is still waiting for its payment.
        $order = Order::where('status', Order::PENDING_PAYMENT)->find($orderId);

        if ($order) {
            $stock->returnFromOrder($order);
            $order->forceDelete();
        }

        if ($request->ajax()) {
            return response()->json(
                [
                    'success' => true,
                    'message' => trans('payment::messages.payment_cancelled'),
                ]
            );
        }

        return redirect()
            ->route('checkout.create')
            ->with('error', trans('payment::messages.payment_cancelled'));
    }
}

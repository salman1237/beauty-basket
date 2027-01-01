<?php

namespace Modules\Order\Http\Controllers\Admin;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Modules\Order\Entities\Order;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Product\Services\Stock;

class OrderStatusController
{
    /**
     * Update the specified resource in storage.
     *
     * @param Order $request
     *
     * @return Response
     */
    public function update(Order $order, Stock $stock)
    {
        $wasClosed = $this->canceledOrRefunded($order->status);

        DB::transaction(function () use ($order, $wasClosed, $stock) {
            $order->update(['status' => request('status')]);

            if ($this->canceledOrRefunded($order->status)) {
                $stock->returnFromOrder($order);
            } elseif ($wasClosed) {
                $stock->takeForOrder($order);
            }
        });

        $message = trans('order::messages.status_updated');

        event(new OrderStatusChanged($order));

        return $message;
    }


    private function canceledOrRefunded($status)
    {
        return in_array($status, [Order::CANCELED, Order::REFUNDED]);
    }
}

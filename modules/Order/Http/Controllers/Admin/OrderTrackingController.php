<?php

namespace Modules\Order\Http\Controllers\Admin;

use Modules\Order\Entities\Order;

class OrderTrackingController
{
    public function update(Order $order)
    {
        $data = request()->validate([
            'courier_name' => ['nullable', 'string', 'max:100'],
            'tracking_number' => ['nullable', 'string', 'max:100'],
        ]);

        $order->update($data);

        return back()->withSuccess(trans('order::messages.tracking_updated'));
    }
}

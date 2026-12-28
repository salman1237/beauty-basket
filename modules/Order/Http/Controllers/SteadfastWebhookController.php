<?php

namespace Modules\Order\Http\Controllers;

use Illuminate\Http\Request;
use Modules\Order\Entities\Order;
use Modules\Order\Services\SteadfastCourier;

/** Steadfast calls this when a parcel's status changes. */
class SteadfastWebhookController
{
    public function store(Request $request, SteadfastCourier $courier)
    {
        $token = setting('steadfast_webhook_token');

        abort_if(blank($token) || ! hash_equals($token, (string) $request->bearerToken()), 401);

        $id = $request->input('consignment_id');
        $status = $request->input('status');
        $updatedAt = $request->input('updated_at');

        // Steadfast also reports tracking notes, returns and payouts; those carry no parcel status.
        if (is_scalar($id) && filled($id) && is_string($status) && filled($status)) {
            $order = Order::where('steadfast_consignment_id', (string) $id)->first();

            $order && $courier->applyStatus($order, $status, is_string($updatedAt) ? $updatedAt : null);
        }

        return response()->json(['status' => 'success']);
    }
}

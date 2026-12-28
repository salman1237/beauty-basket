<?php

namespace Modules\Order\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Order\Entities\Order;
use Modules\Order\Events\OrderStatusChanged;
use Modules\Order\Rules\BangladeshMobile;

/**
 * Books parcels with Steadfast Courier and follows their delivery status.
 * Requests are never retried on their own: booking creates a real parcel, and ten wrong-key answers lock the account for an hour.
 */
class SteadfastCourier
{
    /** Orders that a "delivered" parcel may complete. */
    private const OPEN_STATUSES = [Order::PENDING, Order::PENDING_PAYMENT, Order::PROCESSING, Order::ON_HOLD];


    public static function enabled(): bool
    {
        return setting('steadfast_enabled') && filled(setting('steadfast_api_key')) && filled(setting('steadfast_secret_key'));
    }


    public static function canBook(Order $order): bool
    {
        return self::enabled()
            && blank($order->steadfast_consignment_id)
            // An online payment that has not arrived yet must not be shipped as paid.
            && $order->status !== Order::PENDING_PAYMENT
            && in_array($order->status, self::OPEN_STATUSES, true)
            && $order->hasAddress();
    }


    public static function statusLabel(?string $status): string
    {
        return trans('order::steadfast.statuses')[$status] ?? Str::headline((string) $status);
    }


    /** What the booking form shows before the staff check it. */
    public static function parcel(Order $order): array
    {
        $type = filled($order->shipping_address_1) ? 'shipping' : 'billing';

        $address = collect([
            $order->{"{$type}_address_1"},
            $order->{"{$type}_address_2"},
            $order->{"{$type}_state"},
            $order->{"{$type}_city"},
        ])->filter()->unique()->implode(', ');

        return [
            'recipient_name' => trim($order->{"{$type}_full_name"}) ?: trim($order->customer_full_name),
            'recipient_phone' => $order->customer_phone,
            'recipient_address' => $address,
            // Only cash on delivery is collected; every other method was paid in advance.
            'cod_amount' => $order->getRawOriginal('payment_method') === 'cod' ? (int) round($order->total->amount()) : 0,
            'note' => $order->note,
        ];
    }


    /** @throws ValidationException with a message for the staff when the parcel was not booked */
    public function book(Order $order, array $parcel): void
    {
        $lock = Cache::lock("steadfast-book-{$order->id}", 90);

        if (! $lock->get()) {
            $this->fail('in_progress');
        }

        try {
            $order->refresh();

            if (! self::canBook($order)) {
                $this->fail('cannot_book');
            }

            $response = $this->send('post', '/create_order', [
                'invoice' => $this->invoice($order),
                'recipient_name' => $parcel['recipient_name'],
                'recipient_phone' => BangladeshMobile::normalize($parcel['recipient_phone']),
                'recipient_address' => $parcel['recipient_address'],
                'cod_amount' => (int) $parcel['cod_amount'],
                'note' => $parcel['note'] ?? '',
            ]);

            $consignment = $response->json('consignment');

            if (blank($consignment['consignment_id'] ?? null)) {
                $this->failWith($response);
            }

            $order->update([
                'steadfast_consignment_id' => $consignment['consignment_id'],
                'steadfast_cod_amount' => (int) $parcel['cod_amount'],
                'steadfast_status' => $this->normalizeStatus($consignment['status'] ?? 'in_review'),
                'courier_name' => 'Steadfast',
                'tracking_number' => $consignment['tracking_code'] ?? null,
            ]);
        } finally {
            $lock->release();
        }
    }


    /** Ask Steadfast for the current status, for when its automatic updates are not set up. */
    public function refresh(Order $order): void
    {
        $response = $this->send('get', '/status_by_cid/' . rawurlencode($order->steadfast_consignment_id));

        if (blank($response->json('delivery_status'))) {
            $this->failWith($response);
        }

        $this->applyStatus($order, $response->json('delivery_status'));
    }


    /** @return int|float the merchant balance; proves that the keys work */
    public function balance(string $apiKey, string $secretKey): int|float
    {
        $response = $this->send('get', '/get_balance', [], $apiKey, $secretKey);

        if (! is_numeric($response->json('current_balance'))) {
            $this->failWith($response);
        }

        return $response->json('current_balance') + 0;
    }


    /**
     * Save a parcel status. A delivered parcel completes the order. A cancelled one does not cancel it:
     * that would put the stock back before the parcel has come back.
     */
    public function applyStatus(Order $order, string $status, ?string $updatedAt = null): void
    {
        $status = $this->normalizeStatus($status);
        $updatedAt = $updatedAt ? rescue(fn () => Carbon::parse($updatedAt)->setTimezone(config('app.timezone')), null, false) : null;

        // Steadfast may repeat an update or send them out of order.
        if ($updatedAt && $order->steadfast_updated_at && $updatedAt->lt(Carbon::parse($order->steadfast_updated_at))) {
            return;
        }

        $completes = $status === 'delivered' && in_array($order->status, self::OPEN_STATUSES, true);

        $order->update(array_filter([
            'steadfast_status' => $status,
            'steadfast_updated_at' => $updatedAt,
            'status' => $completes ? Order::COMPLETED : null,
        ]));

        if ($completes) {
            // A mail or SMS problem must not make Steadfast think the update failed.
            rescue(fn () => event(new OrderStatusChanged($order)));
        }
    }


    private function invoice(Order $order): string
    {
        return "SV-{$order->id}";
    }


    /** Steadfast writes a status as "partial_delivered" in one place and "Partial Delivered" in another. */
    private function normalizeStatus(string $status): string
    {
        return Str::limit(str_replace([' ', '-'], '_', mb_strtolower(trim($status))), 50, '');
    }


    private function send(string $method, string $path, array $data = [], ?string $apiKey = null, ?string $secretKey = null): Response
    {
        try {
            return Http::withHeaders([
                'Api-Key' => $apiKey ?? setting('steadfast_api_key'),
                'Secret-Key' => $secretKey ?? setting('steadfast_secret_key'),
            ])
                ->acceptJson()
                ->connectTimeout(10)
                ->timeout(30)
                ->{$method}(rtrim(config('services.steadfast.base_url'), '/') . $path, $data);
        } catch (ConnectionException) {
            $this->fail($method === 'post' ? 'no_answer_booking' : 'no_answer');
        }
    }


    private function failWith(Response $response): never
    {
        if (in_array($response->status(), [401, 403, 429], true)) {
            $this->fail("http_{$response->status()}");
        }

        $errors = $response->json('errors');

        if (is_array($errors) && array_key_exists('invoice', $errors)) {
            $this->fail('duplicate');
        }

        $reason = collect($errors)->flatten()->filter(fn ($error) => is_string($error))->first() ?? $response->json('message');

        $this->fail('rejected', ['reason' => is_string($reason) ? Str::limit($reason, 200) : "HTTP {$response->status()}"]);
    }


    private function fail(string $key, array $replace = []): never
    {
        throw ValidationException::withMessages(['steadfast' => trans("order::steadfast.errors.{$key}", $replace)]);
    }
}

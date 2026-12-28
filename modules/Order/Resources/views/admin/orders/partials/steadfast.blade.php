@php
    use Modules\Order\Services\SteadfastCourier;

    $canBook = SteadfastCourier::canBook($order);
@endphp

@if ($canBook || $order->steadfast_consignment_id)
    <div class="order-steadfast-wrapper" style="padding: 0 15px 15px;">
        <h4>{{ trans('order::steadfast.title') }}</h4>

        @error('steadfast')
            <div class="alert alert-danger">{{ $message }}</div>
        @enderror

        @if ($order->steadfast_consignment_id)
            <p>
                {{ trans('order::steadfast.parcel_status') }}: <strong>{{ SteadfastCourier::statusLabel($order->steadfast_status) }}</strong><br>
                {{ trans('order::steadfast.tracking_code') }}: <strong>{{ $order->tracking_number }}</strong><br>
                {{ trans('order::steadfast.consignment_id') }}: <strong>{{ $order->steadfast_consignment_id }}</strong><br>
                {{ trans('order::steadfast.cod') }}: <strong>BDT {{ number_format($order->steadfast_cod_amount) }}</strong>
            </p>

            @if ($order->steadfast_status === 'cancelled' && ! in_array($order->status, ['canceled', 'refunded']))
                <p class="text-red">{{ trans('order::steadfast.cancelled_hint') }}</p>
            @endif

            @if (SteadfastCourier::enabled())
                <form method="POST" action="{{ route('admin.orders.steadfast.refresh', $order) }}">
                    @csrf
                    <button type="submit" class="btn btn-default">{{ trans('order::steadfast.refresh') }}</button>
                </form>
            @endif
        @else
            @php($parcel = SteadfastCourier::parcel($order))

            <p>{{ trans('order::steadfast.intro') }}</p>

            <form
                method="POST"
                action="{{ route('admin.orders.steadfast.store', $order) }}"
                style="max-width: 560px;"
                onsubmit="const b = this.querySelector('[type=submit]'); b.disabled = true; b.innerText = @js(trans('order::steadfast.sending'));"
            >
                @csrf

                @foreach (['recipient_name' => 'text', 'recipient_phone' => 'tel', 'recipient_address' => 'textarea', 'cod_amount' => 'number', 'note' => 'textarea'] as $field => $type)
                    <div class="form-group">
                        <label for="steadfast-{{ $field }}">{{ trans("order::steadfast.attributes.{$field}") }}</label>

                        @if ($type === 'textarea')
                            <textarea name="{{ $field }}" id="steadfast-{{ $field }}" class="form-control" rows="2">{{ old($field, $parcel[$field]) }}</textarea>
                        @else
                            <input type="{{ $type }}" name="{{ $field }}" id="steadfast-{{ $field }}" class="form-control" value="{{ old($field, $parcel[$field]) }}">
                        @endif

                        @if ($field === 'cod_amount' && $order->getRawOriginal('payment_method') !== 'cod')
                            <span class="help-block">{{ trans('order::steadfast.prepaid_hint') }}</span>
                        @endif

                        @error($field)
                            <span class="help-block text-red">{{ $message }}</span>
                        @enderror
                    </div>
                @endforeach

                <button type="submit" class="btn btn-primary">{{ trans('order::steadfast.send') }}</button>
            </form>
        @endif
    </div>
@endif

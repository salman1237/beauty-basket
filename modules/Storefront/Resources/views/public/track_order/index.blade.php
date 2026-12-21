@extends('storefront::public.layout')

@section('title', trans('storefront::track_order.title'))

@section('content')
    <section class="track-order">
        <div class="container">
            <h1>{{ trans('storefront::track_order.title') }}</h1>

            <form method="POST" action="{{ route('track_order.show') }}" class="track-order-form">
                @csrf
                @honeypot

                <div class="form-group">
                    <label for="order_number">{{ trans('storefront::track_order.order_number') }}</label>
                    <input type="text" inputmode="numeric" name="order_number" id="order_number" class="form-control" value="{{ old('order_number') }}" required>
                    @error('order_number') <span class="error-message">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label for="phone">{{ trans('storefront::track_order.phone') }}</label>
                    <input type="tel" name="phone" id="phone" class="form-control" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required>
                    @error('phone') <span class="error-message">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn btn-primary">{{ trans('storefront::track_order.track') }}</button>
            </form>

            @if ($searched && ! $order)
                <p class="track-order-notfound">{{ trans('storefront::track_order.not_found') }}</p>
            @endif

            @if ($order)
                <div class="track-order-result">
                    <h3>{{ trans('storefront::track_order.order') }} #{{ $order->id }}</h3>

                    <ol class="track-timeline">
                        @foreach (\Modules\Storefront\Http\Controllers\OrderTrackingController::timeline($order) as [$step, $reached])
                            <li class="{{ $reached ? 'reached' : '' }}">{{ trans("storefront::track_order.step_{$step}") }}</li>
                        @endforeach
                    </ol>

                    <p>{{ trans('storefront::track_order.status') }}: <strong>{{ $order->status() }}</strong></p>

                    @if (filled($order->courier_name) || filled($order->tracking_number))
                        <p>
                            {{ trans('storefront::track_order.courier') }}: <strong>{{ $order->courier_name ?: '-' }}</strong><br>
                            {{ trans('storefront::track_order.tracking_number') }}: <strong>{{ $order->tracking_number ?: '-' }}</strong>
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endsection

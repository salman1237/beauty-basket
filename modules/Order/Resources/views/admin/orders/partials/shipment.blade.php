<div class="order-shipment-wrapper" style="padding: 0 15px 15px;">
    <h4>{{ trans('order::orders.shipment') }}</h4>

    <form method="POST" action="{{ route('admin.orders.tracking.update', $order) }}" class="form-inline">
        @csrf
        @method('PUT')

        <input type="text" name="courier_name" class="form-control" value="{{ old('courier_name', $order->courier_name) }}" placeholder="{{ trans('order::orders.courier_name') }}">
        <input type="text" name="tracking_number" class="form-control" value="{{ old('tracking_number', $order->tracking_number) }}" placeholder="{{ trans('order::orders.tracking_number') }}">

        <button type="submit" class="btn btn-primary">{{ trans('order::orders.save_shipment') }}</button>
    </form>
</div>

@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('product::stock.history'))

    <li><a href="{{ route('admin.stock.index') }}">{{ trans('product::stock.title') }}</a></li>
    <li class="active">{{ trans('product::stock.history') }}</li>
@endcomponent

@section('content')
    <div class="box">
        <div class="box-body">
            <form method="GET" class="form-inline" style="margin-bottom: 12px;">
                @foreach (array_filter(request()->only('product', 'variant'), 'is_numeric') as $name => $value)
                    <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                @endforeach

                <select name="reason" class="form-control custom-select-black" onchange="this.form.submit()" aria-label="{{ trans('product::stock.movement.reason') }}">
                    <option value="">{{ trans('product::stock.movement.all') }}</option>
                    @foreach (trans('product::stock.reasons') as $name => $label)
                        <option value="{{ $name }}" @selected($reason === $name)>{{ $label }}</option>
                    @endforeach
                </select>

                @if ($product)
                    <strong style="margin-inline: 10px;">{{ trans('product::stock.movement.of', ['name' => $product->name]) }}</strong>
                    <a href="{{ route('admin.stock.history') }}">{{ trans('product::stock.movement.show_all') }}</a>
                @endif
            </form>

            <div class="table-responsive">
                <table class="table table-striped stock-history">
                    <thead>
                        <tr>
                            <th>{{ trans('product::stock.movement.date') }}</th>
                            <th>{{ trans('product::stock.product') }}</th>
                            <th>{{ trans('product::stock.movement.reason') }}</th>
                            <th>{{ trans('product::stock.movement.change') }}</th>
                            <th>{{ trans('product::stock.movement.after') }}</th>
                            <th>{{ trans('product::stock.cost') }}</th>
                            <th>{{ trans('product::stock.movement.by') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($movements as $movement)
                            <tr>
                                <td class="text-nowrap">{{ \Illuminate\Support\Carbon::parse($movement->created_at)->format('d M Y, h:i A') }}</td>
                                <td>
                                    {{ $products[$movement->product_id]->name ?? trans('product::stock.movement.deleted') }}
                                    @if ($movement->variant) <span class="text-muted">({{ $movement->variant }})</span> @endif
                                </td>
                                <td>
                                    {{ trans("product::stock.reasons.{$movement->reason}") }}
                                    @if ($movement->order_id) <a href="{{ route('admin.orders.show', $movement->order_id) }}">#{{ $movement->order_id }}</a> @endif
                                </td>
                                <td>
                                    @if ($movement->change)
                                        <strong class="{{ $movement->change > 0 ? 'text-success' : 'text-danger' }}">{{ $movement->change > 0 ? '+' : '' }}{{ $movement->change }}</strong>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td>{!! $movement->qty_after ?? '&mdash;' !!}</td>
                                <td>{!! $movement->unit_cost === null ? '&mdash;' : e(\Modules\Support\Money::inDefaultCurrency($movement->unit_cost)->format()) !!}</td>
                                <td>{{ $movement->user_id ? trim("{$movement->first_name} {$movement->last_name}") : trans('product::stock.movement.website') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="7">{{ trans('product::stock.movement.empty') }}</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{ $movements->links() }}
        </div>
    </div>
@endsection

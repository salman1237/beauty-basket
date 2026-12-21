@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('report::inventory.low_stock'))

    <li><a href="{{ route('admin.reports.index') }}">{{ trans('report::sidebar.reports') }}</a></li>
    <li class="active">{{ trans('report::inventory.low_stock') }}</li>
@endcomponent

@section('content')
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" class="form-inline" style="margin-bottom:12px;">
                <label>{{ trans('report::inventory.threshold') }}</label>
                <input type="number" name="threshold" min="0" value="{{ $threshold }}" class="form-control">
                <button type="submit" class="btn btn-primary">{{ trans('report::inventory.apply') }}</button>
            </form>

            <table class="table table-striped low-stock-table">
                <thead>
                    <tr>
                        <th>{{ trans('report::inventory.product') }}</th>
                        <th>{{ trans('report::inventory.variant') }}</th>
                        <th>{{ trans('report::inventory.sku') }}</th>
                        <th>{{ trans('report::inventory.qty') }}</th>
                        <th>{{ trans('report::inventory.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route('admin.products.edit', $row['id']) }}">{{ $row['product'] }}</a></td>
                            <td>{{ $row['variant'] ?: '-' }}</td>
                            <td>{{ $row['sku'] }}</td>
                            <td>{{ $row['qty'] }}</td>
                            <td>
                                <span class="label {{ $row['qty'] <= 0 ? 'label-danger' : 'label-warning' }}">
                                    {{ $row['qty'] <= 0 ? trans('report::inventory.sold_out') : trans('report::inventory.low') }}
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ trans('report::inventory.nothing_low') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

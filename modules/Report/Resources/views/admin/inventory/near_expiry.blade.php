@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('report::inventory.near_expiry'))

    <li><a href="{{ route('admin.reports.index') }}">{{ trans('report::sidebar.reports') }}</a></li>
    <li class="active">{{ trans('report::inventory.near_expiry') }}</li>
@endcomponent

@section('content')
    <div class="box box-default">
        <div class="box-body">
            <form method="GET" class="form-inline" style="margin-bottom:12px;">
                <label>{{ trans('report::inventory.within_days') }}</label>
                <input type="number" name="days" min="1" value="{{ $days }}" class="form-control">
                <button type="submit" class="btn btn-primary">{{ trans('report::inventory.apply') }}</button>
            </form>

            <table class="table table-striped near-expiry-table">
                <thead>
                    <tr>
                        <th>{{ trans('report::inventory.product') }}</th>
                        <th>{{ trans('report::inventory.sku') }}</th>
                        <th>{{ trans('report::inventory.qty') }}</th>
                        <th>{{ trans('report::inventory.expires_at') }}</th>
                        <th>{{ trans('report::inventory.status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td><a href="{{ route('admin.products.edit', $row['id']) }}">{{ $row['product'] }}</a></td>
                            <td>{{ $row['sku'] }}</td>
                            <td>{{ $row['qty'] ?? '-' }}</td>
                            <td>{{ $row['expires_at'] }}</td>
                            <td>
                                @if ($row['days_left'] < 0)
                                    <span class="label label-danger">{{ trans('report::inventory.expired') }}</span>
                                @else
                                    <span class="label label-warning">{{ trans('report::inventory.days_left', ['days' => $row['days_left']]) }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">{{ trans('report::inventory.nothing_expiring') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection

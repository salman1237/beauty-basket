@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('report::profit.title'))

    <li class="active">{{ trans('report::profit.title') }}</li>
@endcomponent

@php($money = fn ($amount) => \Modules\Support\Money::inDefaultCurrency($amount)->format())
@php($period = fn ($from, $to) => route('admin.reports.profit', ['from' => $from->toDateString(), 'to' => $to->toDateString()]))

@section('content')
    <div class="box">
        <div class="box-body">
            <form method="GET" class="form-inline" style="margin-bottom: 12px;">
                <label for="profit-from">{{ trans('report::profit.from') }}</label>
                <input type="date" name="from" id="profit-from" class="form-control" value="{{ $from->toDateString() }}">
                <label for="profit-to">{{ trans('report::profit.to') }}</label>
                <input type="date" name="to" id="profit-to" class="form-control" value="{{ $to->toDateString() }}">
                <button type="submit" class="btn btn-primary">{{ trans('report::profit.apply') }}</button>
                <a class="btn btn-default" href="{{ route('admin.reports.profit') }}">{{ trans('report::profit.this_month') }}</a>
                <a class="btn btn-default" href="{{ $period(now()->startOfMonth()->subMonth(), now()->startOfMonth()->subDay()) }}">{{ trans('report::profit.last_month') }}</a>
            </form>

            <div class="row profit-totals">
                @foreach (['sales' => null, 'cost' => null, 'profit' => $totals->profit < 0 ? 'text-danger' : 'text-success'] as $name => $class)
                    <div class="col-sm-4">
                        <p class="text-muted" style="margin: 10px 0 0;">{{ trans('report::profit.' . ($name === 'profit' && $totals->profit < 0 ? 'loss' : $name)) }}</p>
                        <p class="{{ $class }}" style="font-size: 26px; font-weight: 600;" data-total="{{ $name }}">{{ $money($name === 'profit' ? ltrim($totals->profit, '-') : $totals->{$name}) }}</p>
                    </div>
                @endforeach
            </div>

            @if ($totals->unknown_qty > 0)
                <p class="text-danger">
                    {{ trans('report::profit.unknown', ['qty' => $totals->unknown_qty, 'sales' => $money($totals->unknown_sales)]) }}
                    @if (auth()->user()->hasAccess('admin.stock.index')) <a href="{{ route('admin.stock.index') }}">{{ trans('report::profit.enter_cost') }}</a> @endif
                </p>
            @endif

            @if ($open->orders)
                <p>{{ trans('report::profit.open', ['orders' => $open->orders, 'sales' => $money($open->sales)]) }}</p>
            @endif

            <p class="text-muted">{{ trans('report::profit.help') }}</p>
        </div>
    </div>

    @foreach (['product' => $products, 'month' => $months] as $type => $rows)
        <div class="box">
            <div class="box-header"><h5>{{ trans("report::profit.by_{$type}") }}</h5></div>

            <div class="box-body">
                <div class="table-responsive">
                    <table class="table table-striped profit-by-{{ $type }}">
                        <thead>
                            <tr>
                                @foreach ([$type, 'orders', 'qty', 'sales', 'cost', 'profit_or_loss'] as $column)
                                    <th>{{ trans("report::profit.{$column}") }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>
                                        @if ($type === 'product')
                                            {{ $names[$row->product_id] ?? '#' . $row->product_id }}
                                        @else
                                            @php($month = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $row->month))
                                            <a href="{{ $period($month, $month->copy()->endOfMonth()) }}">{{ $month->translatedFormat('F Y') }}</a>
                                        @endif
                                    </td>
                                    <td>{{ $row->orders }}</td>
                                    <td>{{ $row->qty }}</td>
                                    <td>{{ $money($row->sales) }}</td>
                                    <td>{!! $row->unknown_qty == $row->qty ? '&mdash;' : e($money($row->cost)) !!}{{ $row->unknown_qty > 0 && $row->unknown_qty != $row->qty ? ' *' : '' }}</td>
                                    <td>
                                        @if ($row->unknown_qty == $row->qty)
                                            &mdash;
                                        @else
                                            <strong class="{{ $row->profit < 0 ? 'text-danger' : 'text-success' }}">{{ $row->profit < 0 ? '−' : '' }}{{ $money(ltrim($row->profit, '-')) }}</strong>{{ $row->unknown_qty > 0 ? ' *' : '' }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="6">{{ trans('report::profit.empty') }}</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endforeach
@endsection

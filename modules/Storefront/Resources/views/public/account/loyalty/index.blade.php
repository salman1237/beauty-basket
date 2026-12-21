@extends('storefront::public.account.layout')

@section('title', trans('storefront::loyalty.title'))

@section('account_breadcrumb')
    <li class="active">{{ trans('storefront::loyalty.title') }}</li>
@endsection

@section('panel')
    <div class="panel loyalty-panel">
        <div class="panel-header">
            <h4>{{ trans('storefront::loyalty.title') }}</h4>
        </div>

        <div class="panel-body">
            <p class="loyalty-balance">{{ trans('storefront::loyalty.balance') }}: <strong>{{ $balance }}</strong>
                <small>({{ trans('storefront::loyalty.point_value', ['value' => $pointValue]) }})</small></p>

            @if ($balance > 0)
                <form method="POST" action="{{ route('account.loyalty.redeem') }}" class="form-inline">
                    @csrf
                    <input type="number" name="points" min="1" max="{{ $balance }}" value="{{ $balance }}" class="form-control" required>
                    <button type="submit" class="btn btn-primary">{{ trans('storefront::loyalty.redeem') }}</button>
                    @error('points') <span class="error-message">{{ $message }}</span> @enderror
                </form>
            @endif

            <h5>{{ trans('storefront::loyalty.history') }}</h5>
            <table class="table table-borderless">
                <thead><tr><th>{{ trans('storefront::loyalty.date') }}</th><th>{{ trans('storefront::loyalty.reason') }}</th><th>{{ trans('storefront::loyalty.points') }}</th></tr></thead>
                <tbody>
                    @forelse ($entries as $e)
                        <tr>
                            <td>{{ $e->created_at->format('Y-m-d') }}</td>
                            <td>{{ trans('storefront::loyalty.reason_' . $e->reason) }} {{ $e->note }}</td>
                            <td>{{ $e->points > 0 ? '+' : '' }}{{ $e->points }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3">{{ trans('storefront::loyalty.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>

            {{ $entries->links() }}
        </div>
    </div>
@endsection

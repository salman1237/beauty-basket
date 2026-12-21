@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('user::loyalty.title'))

    <li class="active">{{ trans('user::loyalty.title') }}</li>
@endcomponent

@section('content')
    <div class="box box-default">
        <div class="box-body">
            <h4>{{ trans('user::loyalty.rates') }}</h4>
            <form method="POST" action="{{ route('admin.loyalty.rates') }}" class="form-inline">
                @csrf
                <label>{{ trans('user::loyalty.earn_per_100') }}</label>
                <input type="number" name="loyalty_points_per_100" class="form-control" value="{{ $earnPer100 }}" min="0" max="100">
                <label>{{ trans('user::loyalty.point_value') }}</label>
                <input type="number" name="loyalty_point_value" class="form-control" value="{{ $pointValue }}" min="1" max="1000">
                <button type="submit" class="btn btn-primary">{{ trans('user::loyalty.save') }}</button>
            </form>

            <hr>
            <h4>{{ trans('user::loyalty.adjust') }}</h4>
            <form method="POST" action="{{ route('admin.loyalty.adjust') }}" class="form-inline">
                @csrf
                <select name="user_id" class="form-control" required>
                    @foreach ($users as $id => $email)
                        <option value="{{ $id }}">{{ $email }}</option>
                    @endforeach
                </select>
                <input type="number" name="points" class="form-control" placeholder="{{ trans('user::loyalty.points_hint') }}" required>
                <input type="text" name="note" class="form-control" placeholder="{{ trans('user::loyalty.note') }}">
                <button type="submit" class="btn btn-primary">{{ trans('user::loyalty.adjust_btn') }}</button>
                @error('points') <span class="text-danger">{{ $message }}</span> @enderror
            </form>

            <hr>
            <table class="table table-striped">
                <thead><tr><th>#</th><th>{{ trans('user::loyalty.user') }}</th><th>{{ trans('user::loyalty.points') }}</th><th>{{ trans('user::loyalty.reason') }}</th><th>{{ trans('user::loyalty.note') }}</th><th>{{ trans('user::loyalty.date') }}</th></tr></thead>
                <tbody>
                    @foreach ($entries as $e)
                        <tr>
                            <td>{{ $e->id }}</td>
                            <td>{{ $users[$e->user_id] ?? $e->user_id }}</td>
                            <td>{{ $e->points }}</td>
                            <td>{{ $e->reason }}</td>
                            <td>{{ $e->note }}</td>
                            <td>{{ $e->created_at }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $entries->links() }}
        </div>
    </div>
@endsection

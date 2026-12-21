@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('contact::appointments.title'))

    <li class="active">{{ trans('contact::appointments.title') }}</li>
@endcomponent

@section('content')
    <div class="box box-default">
        <div class="box-body">
            @forelse ($appointments as $a)
                <div class="appointment-row" style="border-bottom:1px solid #eee; padding:12px 0;">
                    <p>
                        <strong>#{{ $a->id }} {{ $a->name }}</strong>
                        &middot; {{ $a->phone }} @if ($a->email) &middot; {{ $a->email }} @endif
                        &middot; {{ $a->preferred_at->format('d M Y, h:i A') }}
                        <span class="label label-default">{{ trans('contact::appointments.status_' . $a->status) }}</span>
                    </p>
                    <p>{{ $a->concern }}</p>
                    @if ($a->photo)
                        <p><a href="{{ asset('storage/' . $a->photo) }}" target="_blank" rel="noopener">{{ trans('contact::appointments.photo') }}</a></p>
                    @endif

                    <form method="POST" action="{{ route('admin.appointments.update', $a->id) }}" class="form-inline">
                        @csrf
                        @method('PUT')
                        <select name="status" class="form-control">
                            @foreach (\Modules\Contact\Entities\Appointment::STATUSES as $s)
                                <option value="{{ $s }}" @selected($a->status === $s)>{{ trans('contact::appointments.status_' . $s) }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="admin_note" class="form-control" value="{{ $a->admin_note }}" placeholder="{{ trans('contact::appointments.note') }}">
                        <button type="submit" class="btn btn-primary btn-sm">{{ trans('contact::appointments.save') }}</button>
                    </form>
                </div>
            @empty
                <p>{{ trans('contact::appointments.empty') }}</p>
            @endforelse

            {{ $appointments->links() }}
        </div>
    </div>
@endsection

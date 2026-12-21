@extends('storefront::public.layout')

@section('title', trans('storefront::appointments.title'))

@section('content')
    <section class="appointment-wrap">
        <div class="container">
            <h1>{{ trans('storefront::appointments.title') }}</h1>
            <p>{{ trans('storefront::appointments.intro') }}</p>

            <form method="POST" action="{{ route('appointments.store') }}" enctype="multipart/form-data" class="appointment-form">
                @csrf
                @honeypot

                @foreach ([['name', 'text', true], ['phone', 'tel', true], ['email', 'email', false]] as [$field, $type, $required])
                    <div class="form-group">
                        <label for="ap-{{ $field }}">{{ trans("storefront::appointments.{$field}") }}@if ($required)<span>*</span>@endif</label>
                        <input type="{{ $type }}" id="ap-{{ $field }}" name="{{ $field }}" class="form-control" value="{{ old($field) }}" @required($required)>
                        @error($field) <span class="error-message">{{ $message }}</span> @enderror
                    </div>
                @endforeach

                <div class="form-group">
                    <label for="ap-concern">{{ trans('storefront::appointments.concern') }}<span>*</span></label>
                    <textarea id="ap-concern" name="concern" rows="4" class="form-control" required>{{ old('concern') }}</textarea>
                    @error('concern') <span class="error-message">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label for="ap-preferred_at">{{ trans('storefront::appointments.preferred_at') }}<span>*</span></label>
                    <input type="datetime-local" id="ap-preferred_at" name="preferred_at" class="form-control" value="{{ old('preferred_at') }}" required>
                    @error('preferred_at') <span class="error-message">{{ $message }}</span> @enderror
                </div>

                <div class="form-group">
                    <label for="ap-photo">{{ trans('storefront::appointments.photo') }}</label>
                    <input type="file" id="ap-photo" name="photo" accept="image/png,image/jpeg,image/webp">
                    @error('photo') <span class="error-message">{{ $message }}</span> @enderror
                </div>

                <button type="submit" class="btn btn-primary">{{ trans('storefront::appointments.submit') }}</button>
            </form>
        </div>
    </section>
@endsection

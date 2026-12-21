@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('product::questions.title'))

    <li class="active">{{ trans('product::questions.title') }}</li>
@endcomponent

@section('content')
    <div class="box box-default">
        <div class="box-body">
            @forelse ($questions as $q)
                <div class="product-question" style="border-bottom:1px solid #eee; padding:12px 0;">
                    <p>
                        <strong>{{ $q->product?->name }}</strong>
                        <small class="text-muted">&middot; {{ $q->user?->full_name }} &middot; {{ $q->created_at->format('Y-m-d H:i') }}</small>
                    </p>
                    <p>{{ $q->question }}</p>

                    <form method="POST" action="{{ route('admin.product_questions.update', $q->id) }}">
                        @csrf
                        @method('PUT')
                        <textarea name="answer" class="form-control" rows="2" required>{{ $q->answer }}</textarea>
                        <button type="submit" class="btn btn-primary btn-sm" style="margin-top:6px;">{{ trans('product::questions.save_answer') }}</button>
                    </form>

                    <form method="POST" action="{{ route('admin.product_questions.destroy', $q->id) }}" style="display:inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-link btn-sm text-danger">{{ trans('product::questions.delete') }}</button>
                    </form>
                </div>
            @empty
                <p>{{ trans('product::questions.empty') }}</p>
            @endforelse

            {{ $questions->links() }}
        </div>
    </div>
@endsection

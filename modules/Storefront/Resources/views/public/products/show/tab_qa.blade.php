<div id="qa" class="tab-pane custom-page-content">
    <h4>{{ trans('storefront::product_qa.title') }}</h4>

    @forelse ($product->answeredQuestions as $qa)
        <div class="product-qa-item">
            <p><strong>Q:</strong> {{ $qa->question }}</p>
            <p><strong>{{ trans('storefront::product_qa.answer') }}:</strong> {!! nl2br(e($qa->answer)) !!}</p>
        </div>
    @empty
        <p>{{ trans('storefront::product_qa.none') }}</p>
    @endforelse

    @auth
        <form method="POST" action="{{ route('products.questions.store', $product->id) }}" class="product-qa-form">
            @csrf
            @honeypot
            <label for="qa-question">{{ trans('storefront::product_qa.ask') }}</label>
            <textarea id="qa-question" name="question" class="form-control" rows="3" maxlength="500" required placeholder="{{ trans('storefront::product_qa.placeholder') }}"></textarea>
            @error('question') <span class="error-message">{{ $message }}</span> @enderror
            <button type="submit" class="btn btn-primary">{{ trans('storefront::product_qa.submit') }}</button>
        </form>
    @else
        <a href="{{ route('login') }}" class="btn btn-default">{{ trans('storefront::product_qa.login') }}</a>
    @endauth
</div>

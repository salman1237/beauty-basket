@php($products = $bb::bestSellers())
@if ($products->isNotEmpty())
    <section class="bb-section bb-best-sellers">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.best_sellers') }}</h2>
                <a href="{{ route('products.index') }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            <div class="bb-grid">
                @foreach ($products as $product)
                    @include('storefront::public.partials.product_card', ['data' => $product])
                @endforeach
            </div>
        </div>
    </section>
@endif

@php($products = $bb::newArrivals())
@if ($products->isNotEmpty())
    <section class="bb-section bb-new-arrivals">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.new_arrivals') }}</h2>
                <a href="{{ route('products.index', ['sort' => 'latest']) }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            <div class="bb-grid">
                @foreach ($products as $product)
                    @include('storefront::public.partials.product_card', ['data' => $product])
                @endforeach
            </div>
        </div>
    </section>
@endif

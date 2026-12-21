@if (! is_null($slider))
    @include('storefront::public.home.sections.hero')
@else
    <section class="bb-hero">
        <div class="container">
            <div class="bb-hero-inner">
                <h1>{{ trans('storefront::beauty.hero_title') }}</h1>
                <p>{{ trans('storefront::beauty.hero_text') }}</p>
                <a href="{{ route('products.index') }}" class="btn btn-primary">{{ trans('storefront::beauty.shop_now') }}</a>
            </div>
        </div>
    </section>
@endif

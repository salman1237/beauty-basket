@php($brands = $bb::brands())
@if ($brands->isNotEmpty())
    <section class="bb-section bb-popular-brands">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.popular_brands') }}</h2>
                <a href="{{ route('brands.index') }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            <div class="bb-brand-cards">
                @foreach ($brands as $brand)
                    <a href="{{ $brand->url() }}" class="bb-brand-card">
                        @if ($brand->logo->exists)
                            <img src="{{ $brand->logo->path }}" alt="{{ $brand->name }}" loading="lazy">
                        @endif

                        <strong>{{ $brand->name }}</strong>

                        @if (filled($brand->tagline))
                            <small>{{ $brand->tagline }}</small>
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

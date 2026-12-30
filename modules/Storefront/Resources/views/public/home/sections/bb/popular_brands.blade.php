@php($brands = $bb::brands())
@if ($brands->isNotEmpty())
    <section class="bb-section bb-popular-brands">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.popular_brands') }}</h2>
                <a href="{{ route('brands.index') }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            {{-- One row that moves from right to left. The list is there twice so that it loops without a gap. --}}
            <div class="bb-brand-marquee" style="--bb-marquee-time: {{ max(20, $brands->count() * 4) }}s">
                <div class="bb-brand-track">
                    @foreach ([false, true] as $isCopy)
                        <div class="bb-brand-set" @if ($isCopy) aria-hidden="true" @endif>
                            @foreach ($brands as $brand)
                                <a href="{{ $brand->url() }}" class="bb-brand-card" @if ($isCopy) tabindex="-1" @endif>
                                    @if ($brand->logo->exists)
                                        <img src="{{ $brand->logo->path }}" alt="{{ $brand->name }}" loading="lazy">
                                    @else
                                        <strong>{{ $brand->name }}</strong>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
@endif

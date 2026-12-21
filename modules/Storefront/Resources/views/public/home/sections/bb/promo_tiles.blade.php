@php($tiles = $bb::promoTiles())
@if ($tiles->isNotEmpty())
    <section class="bb-section bb-promo-tiles">
        <div class="container">
            <div class="bb-promo-grid">
                @foreach ($tiles as $category)
                    <a href="{{ $category->url() }}" class="bb-promo-tile">
                        @if ($category->banner->exists)
                            <img src="{{ $category->banner->path }}" alt="{{ $category->name }}" loading="lazy">
                        @endif

                        <span>{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endif

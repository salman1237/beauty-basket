@if ($navBrands->isNotEmpty())
    <div x-data="{ open: false }" class="brands-panel" @mouseleave="open = false" @click.away="open = false">
        <button type="button" class="brands-panel-toggle" :aria-expanded="open" @click="open = !open">
            {{ trans('storefront::brands.brands') }} <i class="las la-angle-down"></i>
        </button>

        <div x-cloak x-show="open" x-transition class="brands-panel-dropdown">
            <ul class="list-inline">
                @foreach ($navBrands as $brand)
                    <li>
                        <a href="{{ $brand->url() }}">
                            @if ($brand->logo->exists)
                                <img src="{{ $brand->logo->path }}" alt="{{ $brand->name }}" loading="lazy">
                            @endif

                            <strong>{{ $brand->name }}</strong>

                            @if (filled($brand->tagline))
                                <small>{{ $brand->tagline }}</small>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <a href="{{ route('brands.index') }}" class="brands-panel-all">{{ trans('storefront::brands.view_all') }}</a>
        </div>
    </div>
@endif

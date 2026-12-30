@php($categories = $bb::shopCategories())
@if ($categories->isNotEmpty())
    <section class="bb-section bb-category-circles">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.shop_by_category') }}</h2>
                <a href="{{ route('categories.index') }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            <ul class="list-inline bb-category-tiles">
                @foreach ($categories as $category)
                    <li>
                        <a href="{{ $category->url() }}">
                            <span class="bb-category-photo">
                                @if ($category->logo->exists)
                                    <img src="{{ $category->logo->path }}" alt="{{ $category->name }}" loading="lazy">
                                @else
                                    {{ mb_substr($category->name, 0, 1) }}
                                @endif
                            </span>
                            <span>{{ $category->name }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>
@endif

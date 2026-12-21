@php($circles = $bb::categoryCircles())
@if ($circles->isNotEmpty())
    <section class="bb-section bb-category-circles">
        <div class="container">
            <div class="bb-section-head"><h2>{{ trans('storefront::beauty.shop_by_category') }}</h2></div>

            <ul class="list-inline bb-circles">
                @foreach ($circles as $category)
                    <li>
                        <a href="{{ $category->url() }}">
                            <span class="bb-circle">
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

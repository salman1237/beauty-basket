@extends('storefront::public.layout')

@section('title', trans('storefront::categories.all_categories'))

@section('content')
    <section class="all-categories-wrap">
        <div class="container">
            @forelse ($categories as $shop)
                <div class="category-shop">
                    <h2 class="category-shop-name">
                        <a href="{{ $shop->url() }}">{{ $shop->name }}</a>
                    </h2>

                    <div class="category-groups">
                        @foreach ($shop->items as $category)
                            <div class="category-group">
                                <div class="category-group-head">
                                    <h3><a href="{{ $category->url() }}">{{ $category->name }}</a></h3>
                                    <a href="{{ $category->url() }}" aria-label="{{ trans('storefront::beauty.view_all') }}: {{ $category->name }}">{{ trans('storefront::beauty.view_all') }}</a>
                                </div>

                                <ul class="list-inline category-cards">
                                    {{-- A category without subcategories shows its own card. --}}
                                    @foreach ($category->items->isNotEmpty() ? $category->items : [$category] as $card)
                                        <li>
                                            <a href="{{ $card->url() }}" class="category-card">
                                                <span class="category-card-photo">
                                                    @if ($card->logo->exists)
                                                        <img src="{{ $card->logo->path }}" alt="" loading="lazy">
                                                    @else
                                                        {{ mb_substr($card->name, 0, 1) }}
                                                    @endif
                                                </span>

                                                <span class="category-card-name">{{ $card->name }}</span>
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                @include('storefront::public.categories.index.empty_category')
            @endforelse
        </div>
    </section>
@endsection

@push('globals')
    @vite([
        'modules/Storefront/Resources/assets/public/sass/pages/categories/main.scss',
    ])
@endpush

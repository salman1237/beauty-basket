@extends('storefront::public.layout')

@section('title', trans('storefront::flash_deals.offers'))

@section('breadcrumb')
    <li class="active">{{ trans('storefront::flash_deals.offers') }}</li>
@endsection

@section('content')
    <section class="flash-deal-page">
        <div class="container">
            <h1>{{ trans('storefront::flash_deals.offers') }}</h1>

            @if ($campaigns->isEmpty())
                <p class="flash-deal-empty">{{ trans('storefront::flash_deals.none') }}</p>
            @endif

            <div class="flash-offer-list">
                @foreach ($campaigns as $campaign)
                    <a href="{{ $campaign->url() }}" class="flash-offer-card">
                        <h3>{{ $campaign->campaign_name }}</h3>

                        <span>{{ trans('storefront::flash_deals.products_count', ['count' => $campaign->liveProducts()->count()]) }}</span>

                        @include('storefront::public.flash_deals.countdown', ['endsAt' => $campaign->ends_at])
                    </a>
                @endforeach
            </div>
        </div>
    </section>
@endsection

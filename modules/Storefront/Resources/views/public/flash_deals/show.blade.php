@extends('storefront::public.layout')

@section('title', $campaign->campaign_name)

@section('breadcrumb')
    <li><a href="{{ route('offers.index') }}">{{ trans('storefront::flash_deals.offers') }}</a></li>
    <li class="active">{{ $campaign->campaign_name }}</li>
@endsection

@section('content')
    <section class="flash-deal-page">
        <div class="container">
            <div class="flash-deal-header">
                <h1>{{ $campaign->campaign_name }}</h1>

                @include('storefront::public.flash_deals.countdown', ['endsAt' => $campaign->ends_at])
            </div>

            <div class="flash-deal-grid">
                @foreach ($products as $product)
                    <div class="flash-deal-item">
                        @include('storefront::public.partials.product_card', ['data' => $product])
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endsection

@push('globals')
    @vite(['modules/Storefront/Resources/assets/public/js/pages/products/index/main.js'])
@endpush

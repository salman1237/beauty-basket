@php($offer = $bb::bestOffer())
@if ($offer['campaigns']->isNotEmpty())
    <section class="bb-section bb-best-offer">
        <div class="container">
            <div class="bb-section-head">
                <h2>{{ trans('storefront::beauty.todays_best_offer') }}</h2>
                <a href="{{ route('offers.index') }}">{{ trans('storefront::beauty.view_all') }}</a>
            </div>

            <div class="flash-offer-list bb-offer-cards">
                @foreach ($offer['campaigns'] as $campaign)
                    <a href="{{ $campaign->url() }}" class="flash-offer-card">
                        <h3>{{ $campaign->campaign_name }}</h3>

                        @include('storefront::public.flash_deals.countdown', ['endsAt' => $campaign->ends_at])
                    </a>
                @endforeach
            </div>

            <div class="bb-grid">
                @foreach ($offer['products'] as $product)
                    @include('storefront::public.partials.product_card', ['data' => $product])
                @endforeach
            </div>
        </div>
    </section>
@endif

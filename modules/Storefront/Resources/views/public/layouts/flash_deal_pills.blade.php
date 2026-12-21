@if ($flashDealPills->isNotEmpty())
    <div class="flash-deal-pills">
        <div class="container">
            <a href="{{ route('offers.index') }}" class="flash-pill flash-pill-all">{{ trans('storefront::flash_deals.offers') }}</a>

            @foreach ($flashDealPills as $campaign)
                <a href="{{ $campaign->url() }}" class="flash-pill">{{ $campaign->campaign_name }}</a>
            @endforeach
        </div>
    </div>
@endif

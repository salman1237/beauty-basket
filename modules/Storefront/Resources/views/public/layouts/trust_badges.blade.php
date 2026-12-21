<section class="trust-badges" aria-label="{{ trans('storefront::beauty.trust_authentic') }}">
    <div class="container">
        <ul class="trust-badges-list list-inline">
            @foreach ([
                ['la-check-circle', 'trust_authentic'],
                ['la-shipping-fast', 'trust_delivery'],
                ['la-money-bill-wave', 'trust_cod'],
                ['la-undo-alt', 'trust_returns'],
            ] as [$icon, $key])
                <li class="trust-badge">
                    <i class="las {{ $icon }}"></i>
                    <div>
                        <strong>{{ trans("storefront::beauty.{$key}") }}</strong>
                        <span>{{ trans("storefront::beauty.{$key}_text") }}</span>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</section>

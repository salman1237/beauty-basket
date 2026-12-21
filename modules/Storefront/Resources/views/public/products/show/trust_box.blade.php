<ul class="list-inline product-trust-box">
    @foreach (['trust_authentic' => 'la-check-circle', 'trust_delivery' => 'la-shipping-fast', 'trust_cod' => 'la-money-bill-wave', 'trust_returns' => 'la-undo-alt'] as $key => $icon)
        <li><i class="las {{ $icon }}"></i> {{ trans("storefront::beauty.{$key}") }}</li>
    @endforeach
</ul>

@php($freeShippingMin = setting('free_shipping_enabled') ? (float) setting('free_shipping_min_amount', 0) : 0)

@if ($freeShippingMin > 0)
    <div class="free-shipping-bar" x-data="{ min: {{ $freeShippingMin }} }" x-show="!$store.state.cartIsEmpty" x-cloak>
        <p
            class="free-shipping-text"
            x-text="$store.state.cartSubTotal >= min
                ? trans('storefront::beauty.free_shipping_unlocked')
                : trans('storefront::beauty.free_shipping_remaining', { amount: formatCurrency(min - $store.state.cartSubTotal) })"
        ></p>

        <div class="free-shipping-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.min(100, Math.round($store.state.cartSubTotal / min * 100))">
            <span :style="`width: ${Math.min(100, $store.state.cartSubTotal / min * 100)}%`"></span>
        </div>
    </div>
@endif

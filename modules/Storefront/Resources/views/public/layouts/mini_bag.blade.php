@if (! request()->routeIs('checkout.create'))
    <button
        type="button"
        class="mini-bag-tab"
        aria-label="{{ trans('storefront::beauty.mini_bag') }}"
        @click="$store.layout.openSidebarCart()"
    >
        <i class="las la-shopping-bag"></i>
        <span class="mini-bag-label">{{ trans('storefront::beauty.mini_bag') }}</span>
        <span class="mini-bag-count" x-text="$store.state.cartQuantity">{{ $cart->toArray()['quantity'] }}</span>
    </button>
@endif

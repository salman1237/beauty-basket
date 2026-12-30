{{-- Phones and tablets: price and an order button that stay in view, for visitors who arrive from an ad. --}}
<div class="order-bar">
    <div class="order-bar-info">
        <div class="product-price" x-html="productPrice">{!! $item->is_active ? $item->formatted_price : '' !!}</div>

        @if ($product->variant)
            <span
                class="order-bar-choice"
                :class="{ asked: choiceAsked }"
                x-text="choiceAsked
                    ? '{{ trans('storefront::product.choose_first', ['options' => $product->variations->pluck('name')->implode(', ')]) }}'
                    : Object.values(activeVariationValues).join(', ')"
            ></span>
        @endif
    </div>

    <button
        type="button"
        class="btn btn-primary btn-order-now"
        :class="{ 'btn-loading': buyingNow }"
        :disabled="isAddToCartDisabled"
        @click="orderFromBar"
        x-text="isAddToCartDisabled ? '{{ trans('storefront::product.unavailable') }}' : '{{ trans('storefront::product.order_now') }}'"
    >
        {{ trans('storefront::product.order_now') }}
    </button>
</div>

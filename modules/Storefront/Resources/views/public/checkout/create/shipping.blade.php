<template x-if="hasShippingMethod">
    <div class="shipping-method checkout-section">
        <h4 class="section-title">{{ trans('storefront::checkout.shipping_method') }}</h4>

        <div class="checkout-section-card">
            <template x-for="(shippingMethod, key) in cart.availableShippingMethods">
                <div
                    class="checkout-option-row shipping-option-row"
                    :class="{ 'is-selected': form.shipping_method === shippingMethod.name }"
                    x-show="isShippingMethodOffered(shippingMethod.name)"
                >
                    <label :for="shippingMethod.name" class="checkout-option-label shipping-label">
                        <input
                            type="radio"
                            name="shipping_method"
                            :value="shippingMethod.name"
                            :id="shippingMethod.name"
                            @change="updateShippingMethod(shippingMethod.name)"
                            x-model="form.shipping_method"
                        >
                        <span class="custom-radio-circle"></span>
                        <span class="checkout-option-name" x-text="shippingMethod.label"></span>
                        <span
                            class="shipping-cost"
                            :class="{ 'text-line-through': hasFreeShipping && shippingMethod.name !== 'free_shipping' }"
                            x-text="formatCurrency(shippingMethod.cost.inCurrentCurrency.amount)"
                        ></span>
                    </label>
                </div>
            </template>

            <template x-if="cart.availableShippingMethods['inside_dhaka'] || cart.availableShippingMethods['outside_dhaka']">
                <p class="checkout-help-note text-muted">{{ trans('storefront::checkout.delivery_charge_by_district') }}</p>
            </template>
        </div>
    </div>
</template>

<template x-if="hasShippingMethod">
    <div class="shipping-method checkout-section">
        <h4 class="section-title">{{ trans('storefront::checkout.shipping_method') }}</h4>

        <div class="checkout-section-card">
            <template x-for="(shippingMethod, key) in cart.availableShippingMethods">
                <div
                    class="checkout-option-row shipping-option-row"
                    :class="{ 'is-selected': form.shipping_method === shippingMethod.name }"
                    x-show="
                        (form.payment_method === 'bkash' && shippingMethod.name === 'free_shipping') || 
                        (form.payment_method === 'cod' && (
                            shippingMethod.name === 'inside_dhaka' || 
                            shippingMethod.name === 'outside_dhaka' || 
                            shippingMethod.name === 'shop_pickup'
                        ))
                    "
                >
                    <label :for="shippingMethod.name" class="checkout-option-label shipping-label">
                        <input
                            type="radio"
                            name="shipping_method"
                            :value="shippingMethod.name"
                            :id="shippingMethod.name"
                            @change="updateShippingMethod(shippingMethod.name)"
                            x-model="form.shipping_method"
                            :disabled="form.payment_method === 'bkash' && shippingMethod.name === 'free_shipping'"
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

            <template x-if="form.payment_method === 'bkash'">
                <p class="checkout-help-note text-success">Free shipping is applied automatically for Bkash payments.</p>
            </template>
            <template x-if="form.payment_method === 'cod'">
                <p class="checkout-help-note text-muted">Delivery charge is calculated based on your district.</p>
            </template>
        </div>
    </div>
</template>

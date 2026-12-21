<div class="payment-method checkout-section">
    <h4 class="section-title">Payment Method</h4>

    <div class="checkout-section-card">
        {{-- Iterate all gateways dynamically --}}
        <template x-for="(gateway, key) in gateways" :key="key">
            <div class="checkout-option-row" :class="{ 'is-selected': form.payment_method === key }">
                <label :for="'payment-' + key" class="checkout-option-label">
                    <input
                        type="radio"
                        name="payment_method"
                        :value="key"
                        :id="'payment-' + key"
                        x-model="form.payment_method"
                    >
                    <span class="custom-radio-circle"></span>
                    <span class="checkout-option-info">
                        <strong class="checkout-option-name" x-text="gateway.label"></strong>
                        <span class="checkout-option-desc" x-text="gateway.description"></span>
                    </span>
                </label>
            </div>
        </template>

        <template x-if="errors.has('payment_method')">
            <span class="error-message" x-text="errors.get('payment_method')"></span>
        </template>
    </div>
</div>

<div class="billing-details customer-information">
    <h4 class="section-title">Customer Information</h4>

    <div class="add-new-address-form">
        <div class="row">
            {{-- Phone Number --}}
            <div class="col-md-9">
                <div class="form-group">
                    <label for="customer-phone">
                        Phone Number <span>*</span>
                    </label>

                    <input
                        type="tel"
                        name="customer_phone"
                        id="customer-phone"
                        class="form-control"
                        placeholder="01XXXXXXXXX"
                        maxlength="11"
                        x-model="form.customer_phone"
                        @blur="validatePhone()"
                    >

                    <template x-if="phoneError">
                        <span class="error-message" x-text="phoneError"></span>
                    </template>

                    <template x-if="errors.has('customer_phone')">
                        <span class="error-message" x-text="errors.get('customer_phone')"></span>
                    </template>
                </div>
            </div>

            {{-- Customer Name --}}
            <div class="col-md-9">
                <div class="form-group">
                    <label for="customer-name">
                        Customer Name <span>*</span>
                    </label>

                    <input
                        type="text"
                        name="billing[first_name]"
                        id="customer-name"
                        class="form-control"
                        placeholder="Your full name"
                        x-model="form.billing.first_name"
                    >

                    <template x-if="errors.has('billing.first_name')">
                        <span class="error-message" x-text="errors.get('billing.first_name')"></span>
                    </template>
                </div>
            </div>

            {{-- District --}}
            <div class="col-md-9">
                <div class="form-group">
                    <label for="billing-district">
                        District <span>*</span>
                    </label>

                    <select
                        name="billing[district]"
                        id="billing-district"
                        class="form-control arrow-black"
                        x-model="selectedDistrictId"
                        @change="onDistrictChange()"
                    >
                        <option value="">-- Select District --</option>
                        <template x-for="district in bdDistricts" :key="district.id">
                            <option :value="district.id" x-text="district.name"></option>
                        </template>
                    </select>

                    <template x-if="errors.has('billing.city')">
                        <span class="error-message" x-text="errors.get('billing.city')"></span>
                    </template>
                </div>
            </div>

            {{-- Thana --}}
            <div class="col-md-9">
                <div class="form-group">
                    <label for="billing-thana">
                        Thana / Upazila <span>*</span>
                    </label>

                    <select
                        name="billing[thana]"
                        id="billing-thana"
                        class="form-control arrow-black"
                        x-model="selectedThanaId"
                        :disabled="!selectedDistrictId || loadingThanas"
                    >
                        <option value="">
                            <span x-text="loadingThanas ? 'Loading...' : '-- Select Thana --'"></span>
                        </option>
                        <template x-for="thana in bdThanas" :key="thana.id">
                            <option :value="thana.id" x-text="thana.name"></option>
                        </template>
                    </select>

                    <template x-if="errors.has('billing.state')">
                        <span class="error-message" x-text="errors.get('billing.state')"></span>
                    </template>
                </div>
            </div>

            {{-- Address --}}
            <div class="col-md-18">
                <div class="form-group">
                    <label for="billing-address">
                        Address <span>*</span>
                    </label>

                    <input
                        type="text"
                        name="billing[address_1]"
                        id="billing-address"
                        class="form-control"
                        placeholder="House, Road, Village, Area"
                        x-model="form.billing.address_1"
                    >

                    <template x-if="errors.has('billing.address_1')">
                        <span class="error-message" x-text="errors.get('billing.address_1')"></span>
                    </template>
                </div>
            </div>

            {{-- Order Note --}}
            <div class="col-md-18">
                <div class="form-group order-notes">
                    <label for="order-note">
                        Order Note (Optional)
                    </label>

                    <textarea
                        name="order_note"
                        cols="30"
                        rows="3"
                        id="order-note"
                        class="form-control"
                        placeholder="Special note for delivery"
                        x-model="form.order_note"
                    ></textarea>
                </div>
            </div>

            {{-- Bkash Transaction ID (shown only when Bkash selected) --}}
            <div class="col-md-18" x-show="form.payment_method === 'bkash'" x-cloak>
                <div class="bkash-info-box">
                    <template x-if="FleetCart.bkashMerchantNumber">
                        <p class="bkash-merchant-info">
                            <strong>Bkash Merchant Number:</strong>
                            <span x-text="FleetCart.bkashMerchantNumber" class="bkash-number"></span>
                        </p>
                    </template>

                    <template x-if="FleetCart.bkashQrImage">
                        <div class="bkash-qr-image" style="text-align: center; margin: 10px 0;">
                            <img :src="FleetCart.bkashQrImage" alt="Bkash QR Code" style="max-width: 250px; border: 1px solid #ddd; border-radius: 8px; padding: 5px;">
                        </div>
                    </template>

                    <div class="form-group">
                        <label for="bkash-txn-id">
                            Bkash Transaction ID <span>*</span>
                        </label>

                        <input
                            type="text"
                            name="bkash_transaction_id"
                            id="bkash-txn-id"
                            class="form-control"
                            placeholder="Enter your Bkash Transaction ID"
                            x-model="form.bkash_transaction_id"
                        >

                        <template x-if="errors.has('bkash_transaction_id')">
                            <span class="error-message" x-text="errors.get('bkash_transaction_id')"></span>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Hidden fields for backend compatibility --}}
    <input type="hidden" name="billing[last_name]" x-model="form.billing.last_name">
    <input type="hidden" name="billing[city]" x-model="form.billing.city">
    <input type="hidden" name="billing[state]" x-model="form.billing.state">
    <input type="hidden" name="billing[zip]" x-model="form.billing.zip">
    <input type="hidden" name="billing[country]" x-model="form.billing.country">
    <input type="hidden" name="customer_email" x-model="form.customer_email">
</div>

import Errors from "../../../components/Errors";
import "../../../components/CartItem";

Alpine.data(
    "Checkout",
    ({
        customerEmail,
        customerPhone,
        addresses,
        defaultAddress,
        gateways,
        countries,
    }) => ({
        addresses,
        defaultAddress,
        gateways,
        countries,
        form: {
            customer_email: customerEmail,
            customer_phone: customerPhone,
            billing: {
                first_name: '',
                last_name: '',
                address_1: '',
                address_2: null,
                city: '',
                state: '',
                zip: '',
                country: 'BD',
                district: '',
                thana: ''
            },
            shipping: {},
            billingAddressId: null,
            shippingAddressId: null,
            newBillingAddress: true,
            newShippingAddress: true,
            ship_to_a_different_address: false,
            payment_method: 'cod',
            shipping_method: '',
            order_note: '',
            bkash_transaction_id: ''
        },
        states: {
            billing: {},
            shipping: {},
        },
        
        // BD specific states
        bdDistricts: [],
        bdThanas: [],
        selectedDistrictId: '',
        selectedThanaId: '',
        loadingThanas: false,
        phoneError: null,
        
        controller: null,
        loadingOrderSummary: false,
        shippingMethodName: null,
        applyingCoupon: false,
        couponCode: null,
        couponError: null,
        placingOrder: false,
        stripe: null,
        stripeElements: null,
        authorizeNetToken: null,
        payFastFormFields: {},
        errors: new Errors(),

        get cart() {
            return this.$store.state.cart;
        },

        get cartIsEmpty() {
            return this.$store.state.cartIsEmpty;
        },

        get hasAddress() {
            return Object.keys(this.addresses).length !== 0;
        },

        get firstCountry() {
            return Object.keys(this.countries)[0];
        },

        get hasBillingStates() {
            return Object.keys(this.states.billing).length !== 0;
        },

        get hasShippingStates() {
            return Object.keys(this.states.shipping).length !== 0;
        },

        get hasNoPaymentMethod() {
            return Object.keys(this.gateways).length === 0;
        },

        get firstPaymentMethod() {
            return Object.keys(this.gateways)[0];
        },

        get shouldShowPaymentInstructions() {
            return ["bank_transfer", "check_payment"].includes(
                this.form.payment_method
            );
        },

        get paymentInstructions() {
            if (this.shouldShowPaymentInstructions) {
                return this.gateways[this.form.payment_method]?.instructions;
            }
        },

        get hasShippingMethod() {
            return Object.keys(this.cart.availableShippingMethods).length !== 0;
        },

        get hasFreeShipping() {
            return this.cart.coupon?.free_shipping ?? false;
        },

        get firstShippingMethod() {
            return Object.keys(this.cart.availableShippingMethods)[0];
        },

        init() {
            this.$watch("form.payment_method", (newPaymentMethod) => {
                if (newPaymentMethod === "paypal") {
                    this.$nextTick(this.renderPayPalButton());
                }
                
                // The delivery charge depends on the district, never on the payment method
                this.autoSelectShippingMethod();
            });

            this.$watch("form.terms_and_conditions", () => {
                this.errors.clear("terms_and_conditions");
            });

            // Load BD Districts
            this.fetchDistricts();

            this.$nextTick(() => {
                this.changePaymentMethod('cod');

                // A cart from earlier may hold a method that is no longer offered
                if (this.cart.availableShippingMethods[this.cart.shippingMethodName]) {
                    this.changeShippingMethod(this.cart.shippingMethodName);
                } else {
                    this.updateShippingMethod(this.firstShippingMethod);
                }

                if (
                    FleetCart.stripeEnabled &&
                    FleetCart.stripeIntegrationType === "embedded_form"
                ) {
                    this.renderStripeElements();
                }
            });
        },
        
        fetchDistricts() {
            axios.get(route('bd.districts.index'))
                .then(response => {
                    this.bdDistricts = response.data;
                });
        },
        
        onDistrictChange() {
            this.form.billing.district = '';
            this.form.billing.thana = '';
            this.selectedThanaId = '';
            this.bdThanas = [];
            
            if (!this.selectedDistrictId) {
                return;
            }
            
            const district = this.bdDistricts.find(d => d.id == this.selectedDistrictId);
            if (district) {
                this.form.billing.district = district.name;
                this.form.billing.city = district.name;
                
                // Fetch thanas
                this.loadingThanas = true;
                axios.get(route('bd.districts.thanas', { district: this.selectedDistrictId }))
                    .then(response => {
                        this.bdThanas = response.data;
                    })
                    .finally(() => {
                        this.loadingThanas = false;
                    });
                    
                // Auto-select shipping logic based on district
                this.autoSelectShippingMethod();
            }
        },
        
        autoSelectShippingMethod() {
            if (!this.selectedDistrictId) return;
            
            const district = this.bdDistricts.find(d => d.id == this.selectedDistrictId);
            if (!district) return;
            
            // If the user already selected shop pickup, don't override unless they change districts
            if (this.form.shipping_method === 'shop_pickup') return;
            
            if (district.is_dhaka) {
                if (this.cart.availableShippingMethods['inside_dhaka']) {
                    this.updateShippingMethod('inside_dhaka');
                }
            } else {
                if (this.cart.availableShippingMethods['outside_dhaka']) {
                    this.updateShippingMethod('outside_dhaka');
                }
            }
        },

        /** Once a district is chosen, only its own delivery charge is offered. */
        isShippingMethodOffered(name) {
            const district = this.bdDistricts.find(d => d.id == this.selectedDistrictId);

            if (!district || !['inside_dhaka', 'outside_dhaka'].includes(name)) {
                return true;
            }

            return district.is_dhaka === (name === 'inside_dhaka');
        },

        validatePhone() {
            // Accept +88 / 88 prefixes, spaces and dashes; store the canonical 01XXXXXXXXX form.
            const phone = String(this.form.customer_phone || "")
                .replace(/[\s\-()]+/g, "")
                .replace(/^\+?88(?=01)/, "");
            this.phoneError = null;

            // BD mobile format: 01[3-9] followed by 8 digits
            if (!/^01[3-9]\d{8}$/.test(phone)) {
                this.phoneError = trans("order::validation.bd_mobile");
                return false;
            }

            this.form.customer_phone = phone;
            
            return true;
        },

        changePaymentMethod(paymentMethod) {
            this.form.payment_method = paymentMethod;
        },

        changeShippingMethod(shippingMethodName) {
            this.form.shipping_method = shippingMethodName;
        },

        async updateShippingMethod(shippingMethodName) {
            if (!shippingMethodName) {
                return;
            }

            this.loadingOrderSummary = true;

            this.changeShippingMethod(shippingMethodName);

            try {
                const response = await axios.post(
                    route("cart.shipping_method.store"),
                    {
                        shipping_method: shippingMethodName,
                    }
                );

                this.$store.state.updateCart(response.data);
            } catch (error) {
                notify(error.response?.data?.message || 'Error updating shipping method');
            } finally {
                this.loadingOrderSummary = false;
            }
        },

        async addTaxes() {
            this.loadingOrderSummary = true;

            try {
                const response = await axios.post(
                    route("cart.taxes.store"),
                    this.form
                );

                this.$store.state.updateCart(response.data);
            } catch (error) {
                notify(error.response?.data?.message || 'Error updating taxes');
            } finally {
                this.loadingOrderSummary = false;
            }
        },

        applyCoupon() {
            if (!this.couponCode) {
                return;
            }

            this.loadingOrderSummary = true;
            this.applyingCoupon = true;

            axios
                .post(route("cart.coupon.store"), { coupon: this.couponCode })
                .then((response) => {
                    this.couponCode = null;
                    this.couponError = null;

                    this.$store.state.updateCart(response.data);
                })
                .catch((error) => {
                    this.couponError = error.response.data.message;
                })
                .finally(() => {
                    this.loadingOrderSummary = false;
                    this.applyingCoupon = false;
                });
        },

        removeCoupon() {
            this.loadingOrderSummary = true;

            axios
                .delete(route("cart.coupon.destroy"))
                .then((response) => {
                    this.$store.state.updateCart(response.data);
                })
                .catch((error) => {
                    notify(error.response.data.message);
                })
                .finally(() => {
                    this.loadingOrderSummary = false;
                });
        },

        placeOrder() {
            let validationErrors = [];

            // Validate BD specific required fields manually
            if (!this.validatePhone()) {
                validationErrors.push(this.phoneError || "Valid phone number is required");
            }
            
            if (!this.form.billing.first_name) {
                this.errors.record({'billing.first_name': ['Customer name is required']});
                validationErrors.push("Customer Name is required");
            }
            if (!this.selectedDistrictId) {
                this.errors.record({'billing.city': ['District is required']});
                validationErrors.push("District is required");
            }
            if (!this.selectedThanaId) {
                this.errors.record({'billing.state': ['Thana/Upazila is required']});
                validationErrors.push("Thana/Upazila is required");
            }
            if (!this.form.billing.address_1) {
                this.errors.record({'billing.address_1': ['Address is required']});
                validationErrors.push("Address is required");
            }
            
            // Bkash specific validation
            if (this.form.payment_method === 'bkash' && !this.form.bkash_transaction_id) {
                this.errors.record({'bkash_transaction_id': ['Bkash Transaction ID is required when paying with Bkash']});
                validationErrors.push("Bkash Transaction ID is required for bKash payment");
            }

            if (!this.form.terms_and_conditions) {
                this.errors.record({'terms_and_conditions': ['You must agree to the Terms & Conditions']});
                validationErrors.push("You must agree to the Terms & Conditions");
            }

            if (validationErrors.length > 0) {
                window.alert("Please complete the following required fields:\n\n• " + validationErrors.join("\n• "));
                return;
            }

            if (this.placingOrder) {
                return;
            }

            // Set thana name before submitting
            const thana = this.bdThanas.find(t => t.id == this.selectedThanaId);
            if (thana) {
                this.form.billing.thana = thana.name;
                this.form.billing.state = thana.name;
            }

            this.placingOrder = true;

            axios
                .post(route("checkout.store"), {
                    ...this.form,
                    ship_to_a_different_address:
                        +this.form.ship_to_a_different_address,
                })
                .then(({ data }) => {
                    if (data.redirectUrl) {
                        window.location.href = data.redirectUrl;
                    } else if (this.form.payment_method === "stripe") {
                        this.confirmStripePayment(data);
                    } else if (this.form.payment_method === "paytm") {
                        this.confirmPaytmPayment(data);
                    } else if (this.form.payment_method === "razorpay") {
                        this.confirmRazorpayPayment(data);
                    } else if (this.form.payment_method === "paystack") {
                        this.confirmPaystackPayment(data);
                    } else if (this.form.payment_method === "authorizenet") {
                        this.confirmAuthorizeNetPayment(data);
                    } else if (this.form.payment_method === "flutterwave") {
                        this.confirmFlutterWavePayment(data);
                    } else if (this.form.payment_method === "mercadopago") {
                        this.confirmMercadoPagoPayment(data);
                    } else if (this.form.payment_method === "payfast") {
                        this.confirmPayFastPayment(data);
                    } else {
                        this.confirmOrder(
                            data.orderId,
                            this.form.payment_method
                        );
                    }
                })
                .catch(({ response }) => {
                    this.placingOrder = false;

                    if (response.status === 422) {
                        this.errors.record(response.data.errors);
                    }

                    notify(response.data.message);
                });
        },

        confirmOrder(orderId, paymentMethod, params = {}) {
            axios
                .get(
                    route("checkout.complete.store", {
                        orderId,
                        paymentMethod,
                        ...params,
                    })
                )
                .then(() => {
                    window.location.href = route("checkout.complete.show");
                })
                .catch((error) => {
                    this.placingOrder = false;
                    this.loadingOrderSummary = false;

                    this.deleteOrder(orderId);

                    notify(error.response.data.message);
                });
        },

        async deleteOrder(orderId) {
            if (!orderId) {
                return;
            }

            const response = await axios.get(
                route("checkout.payment_canceled.store", { orderId })
            );

            notify(response.data.message);
        },

        renderPayPalButton() {
            let vm = this;
            let response;

            window.paypal
                .Buttons({
                    async createOrder() {
                        try {
                            response = await axios.post(
                                route("checkout.create"),
                                vm.form
                            );

                            return response.data.resourceId;
                        } catch ({ response }) {
                            if (response.status === 422) {
                                vm.errors.record(response.data.errors);

                                return;
                            }

                            notify(response.data.message);
                        }
                    },
                    onApprove() {
                        vm.loadingOrderSummary = true;

                        vm.confirmOrder(
                            response.data.orderId,
                            "paypal",
                            response.data
                        );
                    },
                    onError() {
                        vm.deleteOrder(response.data.orderId);
                    },
                    onCancel() {
                        vm.deleteOrder(response.data.orderId);
                    },
                })
                .render("#paypal-button-container");
        },

        async renderStripeElements() {
            this.stripe = Stripe(FleetCart.stripePublishableKey, {});

            this.stripeElements = this.stripe.elements({
                mode: "payment",
                amount: Math.round(this.$store.state.cartTotal * 100),
                currency: FleetCart.currency.toLowerCase(),
            });

            this.stripeElements.create("payment").mount("#stripe-element");
        },

        async confirmStripePayment({ client_secret, orderId, return_url }) {
            const elements = this.stripeElements;

            const { error: submitError } = await this.stripeElements.submit();

            if (submitError) {
                this.placingOrder = false;

                this.deleteOrder(orderId);

                notify(submitError.message);

                return;
            }

            const { error } = await this.stripe.confirmPayment({
                elements,
                clientSecret: client_secret,
                confirmParams: {
                    return_url,
                },
            });

            if (error) {
                this.placingOrder = false;

                this.deleteOrder(orderId);

                notify(error.message);
            }
        },

        confirmPaytmPayment({ orderId, amount, txnToken }) {
            let config = {
                root: "",
                flow: "DEFAULT",
                data: {
                    orderId: orderId,
                    token: txnToken,
                    tokenType: "TXN_TOKEN",
                    amount: amount,
                },
                merchant: {
                    name: FleetCart.storeName,
                    redirect: false,
                },
                handler: {
                    transactionStatus: (response) => {
                        if (response.STATUS === "TXN_SUCCESS") {
                            this.confirmOrder(orderId, "paytm", response);
                        } else if (response.STATUS === "TXN_FAILURE") {
                            this.placingOrder = false;

                            this.deleteOrder(orderId);
                        }

                        window.Paytm.CheckoutJS.close();
                    },
                    notifyMerchant: (eventName) => {
                        if (eventName === "APP_CLOSED") {
                            this.placingOrder = false;

                            this.deleteOrder(orderId);
                        }
                    },
                },
            };

            window.Paytm.CheckoutJS.init(config)
                .then(() => {
                    window.Paytm.CheckoutJS.invoke();
                })
                .catch(() => {
                    this.deleteOrder(orderId);
                });
        },

        confirmRazorpayPayment(razorpayOrder) {
            this.placingOrder = false;

            let vm = this;

            new window.Razorpay({
                key: razorpayOrder.razorpayKeyId,
                name: FleetCart.storeName,
                description: trans("storefront::checkout.payment_for_order", {
                    id: razorpayOrder.receipt,
                }),
                image: FleetCart.storeLogo,
                order_id: razorpayOrder.id,
                handler(response) {
                    vm.placingOrder = true;

                    vm.confirmOrder(
                        razorpayOrder.receipt,
                        "razorpay",
                        response
                    );
                },
                modal: {
                    ondismiss() {
                        vm.deleteOrder(razorpayOrder.receipt);
                    },
                },
                prefill: {
                    name: `${vm.form.billing.first_name} ${vm.form.billing.last_name}`,
                    email: vm.form.customer_email,
                    contact: vm.form.customer_phone,
                },
            }).open();
        },

        confirmPaystackPayment({
            key,
            email,
            amount,
            ref,
            currency,
            order_id,
        }) {
            let vm = this;

            PaystackPop.setup({
                key,
                email,
                amount,
                ref,
                currency,
                onClose() {
                    vm.placingOrder = false;

                    vm.deleteOrder(order_id);
                },
                callback(response) {
                    vm.placingOrder = false;

                    vm.confirmOrder(order_id, "paystack", response);
                },
                onBankTransferConfirmationPending(response) {
                    vm.placingOrder = false;

                    vm.confirmOrder(order_id, "paystack", response);
                },
            }).openIframe();
        },

        confirmAuthorizeNetPayment({ token }) {
            this.authorizeNetToken = token;

            this.$nextTick(() => {
                this.$refs.authorizeNetForm.submit();

                this.authorizeNetToken = null;
            });
        },

        confirmFlutterWavePayment({
            public_key,
            tx_ref,
            order_id,
            amount,
            currency,
            payment_options,
            redirect_url,
        }) {
            let vm = this;

            FlutterwaveCheckout({
                public_key,
                tx_ref,
                amount,
                currency,
                payment_options: payment_options.join(", "),
                redirect_url,
                customer: {
                    email: this.form.customer_email,
                    phone_number: this.form.customer_phone,
                    name: this.form.billing.full_name,
                },
                customizations: {
                    title: FleetCart.storeName,
                    logo: FleetCart.storeLogo,
                },
                onclose(incomplete) {
                    vm.placingOrder = false;

                    if (incomplete) {
                        vm.deleteOrder(order_id);
                    }
                },
            });
        },

        confirmMercadoPagoPayment(mercadoPagoOrder) {
            this.placingOrder = false;

            const SUPPORTED_LOCALES = {
                en_US: "en-US",
                es_AR: "es-AR",
                es_CL: "es-CL",
                es_CO: "es-CO",
                es_MX: "es-MX",
                es_VE: "es-VE",
                es_UY: "es-UY",
                es_PE: "es-PE",
                pt_BR: "pt-BR",
            };

            const mercadoPago = new MercadoPago(mercadoPagoOrder.publicKey, {
                locale:
                    SUPPORTED_LOCALES[mercadoPagoOrder.currentLocale] ||
                    "en-US",
            });

            mercadoPago.checkout({
                preference: {
                    id: mercadoPagoOrder.preferenceId,
                },
                autoOpen: true,
            });
        },

        confirmPayFastPayment(payFastOrder) {
            this.payFastFormFields = payFastOrder.formFields;

            this.$nextTick(() => {
                this.$refs.payFastForm.submit();
            });
        },
    })
);

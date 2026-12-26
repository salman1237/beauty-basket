import Vue from "vue";

const root = document.getElementById("pos-app");
const config = JSON.parse(root.dataset.config);

new Vue({
    el: root,

    data: {
        search: "",
        products: [],
        searching: true,
        openProductId: null,
        lines: [],
        districts: [],
        thanas: [],
        districtId: "",
        form: {
            source: "shop",
            payment_method: "cash",
            status: "completed",
            discount: "",
            shipping_method: "",
            shipping_cost: "",
            customer_name: "",
            customer_phone: "",
            district: "",
            thana: "",
            address: "",
            note: "",
        },
        errors: {},
        saving: false,
    },

    computed: {
        subtotal() {
            return this.lines.reduce((sum, line) => sum + line.price * line.qty, 0);
        },

        total() {
            const delivery = this.form.shipping_method ? Number(this.form.shipping_cost) || 0 : 0;

            return Math.max(0, this.subtotal - (Number(this.form.discount) || 0)) + delivery;
        },

        itemErrors() {
            return Object.keys(this.errors)
                .filter((key) => key.startsWith("items"))
                .map((key) => this.errors[key][0]);
        },
    },

    watch: {
        search() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(this.loadProducts, 250);
        },
    },

    created() {
        this.loadProducts();
        $.getJSON(config.urls.districts).then((districts) => (this.districts = districts));
    },

    methods: {
        loadProducts() {
            this.searching = true;
            this.request?.abort();

            const request = (this.request = $.getJSON(config.urls.products, { query: this.search }));

            request
                .done((products) => {
                    this.products = products;
                    this.openProductId = products.length === 1 ? products[0].id : null;
                })
                .fail((xhr, status) => status !== "abort" && window.error(config.failed))
                .always(() => {
                    if (this.request === request) this.searching = false;
                });
        },

        choose(product) {
            if (product.variants.length) {
                this.openProductId = this.openProductId === product.id ? null : product.id;
            } else {
                this.add(product, null);
            }
        },

        add(product, variant) {
            const item = variant || product;
            const key = `${product.id}-${variant ? variant.id : ""}`;
            const line = this.lines.find((line) => line.key === key);

            this.$delete(this.errors, "items");

            if (line) {
                this.setQty(line, line.qty + 1);
            } else if (item.stock !== 0) {
                this.lines.push({
                    key,
                    product_id: product.id,
                    variant_id: variant ? variant.id : null,
                    name: product.name,
                    variant: variant ? variant.name : "",
                    price: Number(item.price),
                    stock: item.stock,
                    qty: 1,
                });
            }
        },

        setQty(line, qty) {
            const most = line.stock === null ? 9999 : line.stock;

            line.qty = Math.min(most, Math.max(1, parseInt(qty) || 1));
            this.$forceUpdate(); // puts a corrected number back into the input
        },

        remove(line) {
            this.lines = this.lines.filter((other) => other !== line);
        },

        soldOut(product) {
            return product.variants.length
                ? product.variants.every((variant) => variant.stock === 0)
                : product.stock === 0;
        },

        money(amount) {
            const digits = Number(amount).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            return `${config.currency} ${digits}`;
        },

        changeDelivery() {
            this.form.shipping_cost = this.form.shipping_method
                ? config.shippingCosts[this.form.shipping_method]
                : "";
        },

        changeDistrict() {
            const district = this.districts.find((district) => district.id === this.districtId);

            this.form.district = district ? district.name : "";
            this.form.thana = "";
            this.thanas = [];

            if (!district) {
                return;
            }

            this.form.shipping_method = district.is_dhaka ? "inside_dhaka" : "outside_dhaka";
            this.changeDelivery();

            $.getJSON(config.urls.thanas.replace("__ID__", district.id)).then((thanas) => {
                if (this.districtId === district.id) this.thanas = thanas;
            });
        },

        clearError(event) {
            this.$delete(this.errors, event.target.id.replace("pos-", ""));
        },

        save() {
            if (this.saving) {
                return;
            }

            this.saving = true;
            this.errors = {};

            $.ajax({
                type: "POST",
                url: config.urls.store,
                contentType: "application/json",
                dataType: "json",
                data: JSON.stringify({
                    ...this.form,
                    items: this.lines.map(({ product_id, variant_id, qty }) => ({ product_id, variant_id, qty })),
                }),
            })
                .done(({ redirect }) => (window.location.href = redirect))
                .fail((xhr) => {
                    this.saving = false;
                    this.errors = xhr.responseJSON?.errors || {};

                    window.error(xhr.status === 422 ? xhr.responseJSON.message : config.failed);
                });
        },
    },
});

import Vue from "vue";

const root = document.getElementById("stock-app");
const config = JSON.parse(root.dataset.config);

new Vue({
    el: root,

    data: {
        canEdit: config.canEdit,
        search: "",
        filter: "",
        products: [],
        page: 1,
        pages: 1,
        loading: true,
        saving: false,
        edits: {}, // kept while the user searches or turns the page
        fills: {},
        errors: {},
    },

    computed: {
        changes() {
            return Object.values(this.edits).filter(({ received, cost, count }) => received !== "" || cost !== "" || count !== "");
        },
    },

    watch: {
        search() {
            clearTimeout(this.searchTimer);
            this.searchTimer = setTimeout(() => this.load(1), 300);
        },

        filter() {
            this.load(1);
        },
    },

    created() {
        this.load(1);

        window.addEventListener("beforeunload", (event) => {
            if (this.changes.length && !this.saving) {
                event.preventDefault();
                event.returnValue = config.messages.leave;
            }
        });
    },

    methods: {
        load(page) {
            this.loading = true;
            this.request?.abort();

            const request = (this.request = $.getJSON(config.urls.items, { query: this.search, filter: this.filter, page }));

            return request
                .done(({ products, page, pages }) => {
                    this.products = products;
                    this.page = page;
                    this.pages = pages;

                    // The last rows of a filtered page are gone once they are filled in.
                    if (!products.length && page > 1) this.load(pages);
                })
                .fail((xhr, status) => status !== "abort" && window.error(config.messages.failed))
                .always(() => {
                    if (this.request === request) this.loading = false;
                });
        },

        key(productId, variantId) {
            return `${productId}-${variantId || ""}`;
        },

        value(key, field) {
            return this.edits[key] ? this.edits[key][field] : "";
        },

        error(key, field) {
            return this.errors[`${key}.${field}`];
        },

        edit(productId, variantId, field, value) {
            const key = this.key(productId, variantId);
            const current = this.edits[key] || { product_id: productId, variant_id: variantId, received: "", cost: "", count: "" };

            this.$set(this.edits, key, { ...current, [field]: value });
            this.$delete(this.errors, `${key}.${field}`);
        },

        fill(product) {
            if (!this.fills[product.id]) this.$set(this.fills, product.id, { received: "", cost: "" });

            return this.fills[product.id];
        },

        fillAll(product) {
            const fill = this.fill(product);

            product.variants.forEach((variant) => {
                ["received", "cost"].filter((field) => fill[field] !== "").forEach((field) => {
                    this.edit(product.id, variant.id, field, fill[field]);
                    if (field === "received") this.edit(product.id, variant.id, "count", "");
                });
            });
        },

        historyUrl(productId, variantId) {
            return `${config.urls.history}?product=${productId}${variantId ? `&variant=${variantId}` : ""}`;
        },

        money(amount) {
            const digits = Number(amount).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            return `${config.currency} ${digits}`;
        },

        discard() {
            this.edits = {};
            this.fills = {};
            this.errors = {};
        },

        save() {
            const items = this.changes;

            this.saving = true;
            this.errors = {};

            $.ajax({
                type: "PUT",
                url: config.urls.update,
                contentType: "application/json",
                dataType: "json",
                data: JSON.stringify({
                    items: items.map((item) => Object.fromEntries(Object.entries(item).filter(([, value]) => value !== "" && value !== null))),
                }),
            })
                .done(({ message }) => {
                    this.discard();
                    this.load(this.page);
                    window.success(message);
                })
                .fail((xhr) => {
                    // "items.3.cost" belongs to the fourth changed row.
                    Object.entries(xhr.responseJSON?.errors || {}).forEach(([name, [message]]) => {
                        const [, index, field] = name.split(".");

                        if (field) this.$set(this.errors, `${this.key(items[index].product_id, items[index].variant_id)}.${field}`, message);
                    });

                    window.error(xhr.status === 422 ? xhr.responseJSON.message : config.messages.failed);
                })
                .always(() => (this.saving = false));
        },
    },
});

Alpine.data("QuickView", () => ({
    open: false,
    loading: false,
    adding: false,
    product: null,
    selected: {},

    init() {
        window.addEventListener("quick-view", (e) => this.show(e.detail.slug));
    },

    show(slug) {
        this.open = true;
        this.loading = true;
        this.product = null;
        this.selected = {};

        axios
            .get(route("products.quick_view", { slug }))
            .then(({ data }) => {
                this.product = data;
                const first =
                    data.variants.find((v) => !v.is_out_of_stock) ||
                    data.variants[0];

                if (first) {
                    data.variations.forEach((variation) => {
                        const match = variation.values.find((value) =>
                            first.uids.split(".").includes(value.uid)
                        );
                        if (match) this.selected[variation.id] = match.uid;
                    });
                }
            })
            .catch(() => {
                this.open = false;
                notify(window.FleetCart.langs["storefront::storefront.something_went_wrong"]);
            })
            .finally(() => (this.loading = false));
    },

    close() {
        this.open = false;
    },

    select(variationId, uid) {
        this.selected = { ...this.selected, [variationId]: uid };
    },

    get variant() {
        if (!this.product) return null;
        const uids = Object.values(this.selected).sort().join(".");

        return this.product.variants.find((v) => v.uids === uids) || null;
    },

    get image() {
        return this.variant?.image || this.product?.base_image;
    },

    get canAdd() {
        return !!this.variant && !this.variant.is_out_of_stock && !this.adding;
    },

    isUnavailable(variationId, uid) {
        const others = { ...this.selected, [variationId]: uid };
        const key = Object.values(others).sort().join(".");
        const variant = this.product.variants.find((v) => v.uids === key);

        return !variant || variant.is_out_of_stock;
    },

    addToBag() {
        if (!this.canAdd) return;
        this.adding = true;

        axios
            .post(
                route("cart.items.store", {
                    product_id: this.product.id,
                    qty: 1,
                    variant_id: this.variant.id,
                })
            )
            .then((response) => {
                this.$store.state.updateCart(response.data);
                this.close();
                this.$store.layout.openSidebarCart();
            })
            .catch((error) => notify(error.response.data.message))
            .finally(() => (this.adding = false));
    },
}));

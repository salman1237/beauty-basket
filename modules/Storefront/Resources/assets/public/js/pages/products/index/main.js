import { Navigation } from "swiper/modules";
import Swiper from "swiper";
import noUiSlider from "nouislider";
import "../../../components/ProductCard";
import "../../../components/Pagination";

Alpine.data(
    "ProductIndex",
    ({
        initialQuery,
        initialBrandName,
        initialBrandBanner,
        initialBrandSlug,
        initialCategoryName,
        initialCategoryBanner,
        initialCategorySlug,
        initialTagName,
        initialTagSlug,
        initialAttribute,
        minPrice,
        maxPrice,
        initialSort,
        initialPage,
        initialPerPage,
        initialViewMode,
    }) => ({
        fetchingProducts: false,
        products: { data: [] },
        facets: { categories: [], brands: [], ratings: [], shades: [], sizes: [] },
        selectedBrands: initialBrandSlug ? initialBrandSlug.split(",") : [],
        selectedShades: [],
        selectedSizes: [],
        selectedRating: null,
        contextBrandSlug: initialBrandSlug,
        contextCategorySlug: initialCategorySlug,
        attributeFilters: [],
        variationFilters: [],
        initialBrandName,
        initialTagName,
        brandBanner: initialBrandBanner,
        categoryName: initialCategoryName,
        categoryBanner: initialCategoryBanner,
        viewMode: initialViewMode,
        currentPage: initialPage,
        queryParams: {
            query: initialQuery,
            brand: initialBrandSlug,
            category: initialCategorySlug,
            tag: initialTagSlug,
            attribute: initialAttribute,
            variation: {},
            fromPrice: 0,
            toPrice: maxPrice,
            sort: initialSort,
            perPage: initialPerPage,
            page: initialPage,
        },

        // active filter chips: [{ key, label, remove() }]
        get activeFilters() {
            const chips = [];
            const isContextBrand = (slug) => this.contextBrandSlug === slug;

            if (
                this.queryParams.category &&
                this.queryParams.category !== this.contextCategorySlug
            ) {
                const category = this.facets.categories.find(
                    (c) => c.slug === this.queryParams.category
                );

                chips.push({
                    key: "category:" + this.queryParams.category,
                    label: category ? category.name : this.queryParams.category,
                    remove: () => this.selectCategory(this.contextCategorySlug, ""),
                });
            }

            this.selectedBrands
                .filter((slug) => !isContextBrand(slug))
                .forEach((slug) => {
                    const brand = this.facets.brands.find((b) => b.slug === slug);

                    chips.push({
                        key: "brand:" + slug,
                        label: brand ? brand.name : slug,
                        remove: () => this.toggleBrand(slug),
                    });
                });

            if (this.selectedRating) {
                chips.push({
                    key: "rating",
                    label: trans("storefront::products.rating_and_up", { rating: this.selectedRating }),
                    remove: () => this.setRating(null),
                });
            }

            this.selectedShades.forEach((label) =>
                chips.push({
                    key: "shade:" + label,
                    label,
                    remove: () => this.toggleShade(label),
                })
            );

            this.selectedSizes.forEach((label) =>
                chips.push({
                    key: "size:" + label,
                    label: trans("storefront::products.size_chip", { size: label }),
                    remove: () => this.toggleSize(label),
                })
            );

            Object.entries(this.queryParams.attribute || {}).forEach(([slug, values]) =>
                values.forEach((value) =>
                    chips.push({
                        key: "attr:" + slug + ":" + value,
                        label: value,
                        remove: () => this.toggleAttributeFilter(slug, value),
                    })
                )
            );

            if (this.queryParams.fromPrice > minPrice || this.queryParams.toPrice < maxPrice) {
                chips.push({
                    key: "price",
                    label: `${this.queryParams.fromPrice} - ${this.queryParams.toPrice}`,
                    remove: () => this.updatePriceRange(minPrice, maxPrice),
                });
            }

            return chips;
        },

        get hasActiveFilters() {
            return this.activeFilters.length > 0;
        },

        categoryCount(slug) {
            const category = this.facets.categories.find((c) => c.slug === slug);

            return category ? category.count : 0;
        },

        selectCategory(slug, name) {
            this.categoryName = name;
            this.queryParams.category = slug || null;
            this.queryParams.attribute = {};
            this.resetPage();
            this.fetchProducts();
        },

        toggleBrand(slug) {
            this.selectedBrands = this.selectedBrands.includes(slug)
                ? this.selectedBrands.filter((s) => s !== slug)
                : [...this.selectedBrands, slug];

            this.resetPage();
            this.fetchProducts({ updateAttributeFilters: false });
        },

        setRating(min) {
            this.selectedRating = this.selectedRating === min ? null : min;
            this.resetPage();
            this.fetchProducts({ updateAttributeFilters: false });
        },

        toggleShade(label) {
            this.selectedShades = this.selectedShades.includes(label)
                ? this.selectedShades.filter((s) => s !== label)
                : [...this.selectedShades, label];

            this.resetPage();
            this.fetchProducts({ updateAttributeFilters: false });
        },

        toggleSize(label) {
            this.selectedSizes = this.selectedSizes.includes(label)
                ? this.selectedSizes.filter((s) => s !== label)
                : [...this.selectedSizes, label];

            this.resetPage();
            this.fetchProducts({ updateAttributeFilters: false });
        },

        resetPage() {
            this.currentPage = 1;
            this.queryParams.page = 1;
        },

        clearFilters() {
            this.selectedBrands = this.contextBrandSlug ? [this.contextBrandSlug] : [];
            this.selectedShades = [];
            this.selectedSizes = [];
            this.selectedRating = null;
            this.queryParams.attribute = {};
            this.queryParams.variation = {};
            this.queryParams.category = this.contextCategorySlug || null;
            this.resetPage();
            this.$refs.priceRange.noUiSlider.set([minPrice, maxPrice]);
            this.fetchProducts();
        },

        get emptyProducts() {
            return this.products.data.length === 0;
        },

        get totalPage() {
            return Math.ceil(this.products.total / this.queryParams.perPage);
        },

        get showingResults() {
            if (this.emptyProducts) {
                return;
            }

            return trans("storefront::products.showing_results", {
                from: this.products.from,
                to: this.products.to,
                total: this.products.total,
            });
        },

        init() {
            this.initPriceFilter();
            this.fetchProducts();
            this.initLatestProductsSlider();
        },

        uid() {
            return Math.random().toString(36).slice(3);
        },

        changeSort(value) {
            this.queryParams.sort = value;

            this.fetchProducts();
        },

        changePerPage(value) {
            this.currentPage = 1;
            this.queryParams.perPage = value;
            this.queryParams.page = 1;

            this.fetchProducts();
        },

        initPriceFilter() {
            noUiSlider.create(this.$refs.priceRange, {
                connect: true,
                direction: window.FleetCart.rtl ? "rtl" : "ltr",
                start: [minPrice, maxPrice],
                range: {
                    min: [minPrice],
                    max: [maxPrice],
                },
            });

            this.$refs.priceRange.noUiSlider.on("update", (values, handle) => {
                let value = Math.round(values[handle]);

                if (handle === 0) {
                    this.queryParams.fromPrice = value;
                } else {
                    this.queryParams.toPrice = value;
                }
            });

            this.$refs.priceRange.noUiSlider.on("change", () => {
                this.fetchProducts();
            });
        },

        updatePriceRange(fromPrice, toPrice) {
            this.$refs.priceRange.noUiSlider.set([fromPrice, toPrice]);

            this.fetchProducts();
        },

        toggleAttributeFilter(slug, value) {
            if (!this.queryParams.attribute.hasOwnProperty(slug)) {
                this.queryParams.attribute[slug] = [];
            }

            if (this.queryParams.attribute[slug].includes(value)) {
                this.queryParams.attribute[slug].splice(
                    this.queryParams.attribute[slug].indexOf(value),
                    1
                );
            } else {
                this.queryParams.attribute[slug].push(value);
            }

            this.resetPage();
            this.fetchProducts({ updateAttributeFilters: false });
        },

        isFilteredByAttribute(slug, value) {
            if (!this.queryParams.attribute.hasOwnProperty(slug)) {
                return false;
            }

            return this.queryParams.attribute[slug].includes(value);
        },

        toggleVariationFilter(variationUid, valueUid) {
            if (!this.queryParams.variation.hasOwnProperty(variationUid)) {
                this.queryParams.variation[variationUid] = [];
            }

            if (this.queryParams.variation[variationUid].includes(valueUid)) {
                this.queryParams.variation[variationUid].splice(
                    this.queryParams.variation[variationUid].indexOf(valueUid),
                    1
                );
            } else {
                this.queryParams.variation[variationUid].push(valueUid);
            }

            this.fetchProducts({ updateAttributeFilters: false, updateVariationFilters: false });
        },

        isFilteredByVariation(variationUid, valueUid) {
            if (!this.queryParams.variation.hasOwnProperty(variationUid)) {
                return false;
            }

            return this.queryParams.variation[variationUid].includes(valueUid);
        },

        changeCategory(category) {
            this.categoryName = category.name;
            this.categoryBanner = category.banner.path;
            this.currentPage = 1;
            this.queryParams.query = null;
            this.queryParams.category = category.slug;
            this.queryParams.attribute = {};
            this.queryParams.variation = {};
            this.queryParams.page = 1;

            this.fetchProducts();
        },

        changePage(page) {
            this.currentPage = page;
            this.queryParams.page = page;

            this.fetchProducts();
        },

        async fetchProducts(options = { updateAttributeFilters: true }) {
            this.fetchingProducts = true;

            try {
                const response = await axios.get(
                    route("products.index", {
                        ...this.queryParams,
                        brand: this.selectedBrands.join(",") || null,
                        shade: this.selectedShades.join(",") || null,
                        size: this.selectedSizes.join(",") || null,
                        rating: this.selectedRating,
                    })
                );

                this.products = response.data.products;

                if (response.data.facets) {
                    this.facets = response.data.facets;
                }

                if (options.updateAttributeFilters !== false) {
                    this.attributeFilters = response.data.attributes;
                }

                if (options.updateVariationFilters !== false && response.data.variations) {
                    this.variationFilters = response.data.variations;
                }
            } catch (error) {
                notify(error.response.data.message);
            } finally {
                this.fetchingProducts = false;
            }
        },

        initLatestProductsSlider() {
            new Swiper(this.$refs.latestProducts, {
                modules: [Navigation],
                slidesPerView: 1,
                navigation: {
                    nextEl: ".swiper-button-next",
                    prevEl: ".swiper-button-prev",
                },
            });
        },
    })
);

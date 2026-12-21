<div
    class="filter-section-wrap"
    :class="{ active: $store.layout.isOpenSidebarFilter }"
>
    <div class="filter-section-header">
        <h4 class="section-title">
            {{ trans('storefront::products.filters') }}
        </h4>
        
        <svg @click="$store.layout.closeSidebarFilter()" xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 20 20" fill="none">
            <path d="M15.8338 4.16663L4.16705 15.8333M4.16705 4.16663L15.8338 15.8333" stroke="#0E1E3E" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"></path>
        </svg>
    </div>

    <div class="filter-section-inner custom-scrollbar">
        <div class="filter-section">
            <h6>{{ trans('storefront::products.price') }}</h6>

            <div class="filter-price">
                <form @submit.prevent="fetchProducts">
                    <div class="price-input">
                        <div class="form-group">
                            <input
                                type="number"
                                id="price-from"
                                class="form-control price-from"
                                :value="queryParams.fromPrice"
                                @change="updatePriceRange($event.target.value, null)"
                                x-ref="fromPrice"
                            >
                        </div>

                        <div class="form-group">
                            <input
                                type="number"
                                id="price-to"
                                class="form-control price-to"
                                :value="queryParams.toPrice"
                                @change="updatePriceRange(null, $event.target.value)"
                                x-ref="toPrice"
                            >
                        </div>
                    </div>

                    <div x-ref="priceRange" @change="fetchProducts"></div>
                </form>
            </div>
        </div>
        
        <template x-if="facets.categories.length">
            <div class="filter-section">
                <h6>{{ trans('storefront::products.categories') }}</h6>

                <ul class="list-inline facet-list custom-scrollbar">
                    <template x-for="category in facets.categories" :key="category.id">
                        <li :class="{ active: queryParams.category === category.slug }">
                            <a href="#" @click.prevent="selectCategory(queryParams.category === category.slug ? contextCategorySlug : category.slug, category.name)">
                                <span x-text="category.name"></span>
                                <small x-text="'(' + category.count + ')'"></small>
                            </a>
                        </li>
                    </template>
                </ul>
            </div>
        </template>

        <template x-if="facets.brands.length">
            <div class="filter-section">
                <h6>{{ trans('storefront::products.brand') }}</h6>

                <div class="filter-checkbox custom-scrollbar">
                    <template x-for="brand in facets.brands" :key="brand.id">
                        <div class="form-check">
                            <input type="checkbox" :id="'brand-' + brand.id" :checked="selectedBrands.includes(brand.slug)" @click="toggleBrand(brand.slug)">
                            <label :for="'brand-' + brand.id"><span x-text="brand.name"></span> <small x-text="'(' + brand.count + ')'"></small></label>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <div class="filter-section">
            <h6>{{ trans('storefront::products.rating') }}</h6>

            <ul class="list-inline facet-list">
                <template x-for="rating in facets.ratings" :key="rating.min">
                    <li :class="{ active: selectedRating === rating.min }">
                        <a href="#" @click.prevent="setRating(rating.min)">
                            <span class="facet-stars" x-text="'★'.repeat(rating.min) + '☆'.repeat(5 - rating.min)"></span>
                            <span>{{ trans('storefront::products.and_up') }}</span>
                            <small x-text="'(' + rating.count + ')'"></small>
                        </a>
                    </li>
                </template>
            </ul>
        </div>

        <template x-if="facets.shades.length">
            <div class="filter-section">
                <h6>{{ trans('storefront::products.shade') }}</h6>

                <div class="facet-shades">
                    <template x-for="shade in facets.shades" :key="shade.label">
                        <button
                            type="button"
                            class="facet-shade"
                            :class="{ active: selectedShades.includes(shade.label) }"
                            :style="`background:${shade.hex}`"
                            :title="shade.label + ' (' + shade.count + ')'"
                            @click="toggleShade(shade.label)"
                        ></button>
                    </template>
                </div>
            </div>
        </template>

        <template x-if="facets.sizes.length">
            <div class="filter-section">
                <h6>{{ trans('storefront::products.size') }}</h6>

                <div class="facet-sizes">
                    <template x-for="size in facets.sizes" :key="size.label">
                        <button
                            type="button"
                            class="facet-size"
                            :class="{ active: selectedSizes.includes(size.label) }"
                            :title="size.label + ' (' + size.count + ')'"
                            :aria-pressed="selectedSizes.includes(size.label)"
                            @click="toggleSize(size.label)"
                            x-text="size.label"
                        ></button>
                    </template>
                </div>
            </div>
        </template>

        <template x-for="attribute in attributeFilters" :key="attribute.id">
            <div class="filter-section">
                <h6 x-text="attribute.name"></h6>

                <div class="filter-checkbox custom-scrollbar">
                    <template x-for="value in attribute.values" :key="value.id">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                :name="attribute.slug"
                                :id="'attribute-' + value.id"
                                :checked="isFilteredByAttribute(attribute.slug, value.value)"
                                @click="toggleAttributeFilter(attribute.slug, value.value)"
                            >

                            <label :for="'attribute-' + value.id" x-text="value.value"></label>
                        </div>
                    </template>
                </div>
            </div>
        </template>

        <template x-for="variation in variationFilters" :key="variation.id">
            <div class="filter-section">
                <h6 x-text="variation.name"></h6>

                <div class="filter-checkbox custom-scrollbar">
                    <template x-for="value in variation.values" :key="value.id">
                        <div class="form-check">
                            <input
                                type="checkbox"
                                :name="variation.uid"
                                :id="'variation-' + value.id"
                                :checked="isFilteredByVariation(variation.uid, value.uid)"
                                @click="toggleVariationFilter(variation.uid, value.uid)"
                            >

                            <label :for="'variation-' + value.id" x-text="value.label"></label>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>
</div>

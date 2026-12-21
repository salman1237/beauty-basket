<div x-data="QuickView" x-cloak x-show="open" class="quick-view-wrap" @keydown.escape.window="close()">
    <div class="quick-view-backdrop" @click="close()"></div>

    <div class="quick-view" role="dialog" aria-modal="true">
        <button type="button" class="quick-view-close" @click="close()" aria-label="Close">&times;</button>

        <template x-if="loading">
            <div class="quick-view-loading">...</div>
        </template>

        <template x-if="product">
            <div class="quick-view-body">
                <div class="quick-view-image">
                    <img :src="image" :alt="product.name">
                </div>

                <div class="quick-view-info">
                    <h5 x-text="product.name"></h5>

                    <div class="quick-view-price" x-text="variant ? variant.price : ''"></div>

                    <template x-for="variation in product.variations" :key="variation.id">
                        <div class="quick-view-variation">
                            <strong>
                                <span x-text="variation.name"></span>:
                                <span x-text="(variation.values.find(v => v.uid === selected[variation.id]) || {}).label"></span>
                            </strong>

                            <div class="quick-view-values">
                                <template x-for="value in variation.values" :key="value.uid">
                                    <button
                                        type="button"
                                        class="quick-view-value"
                                        :class="{
                                            active: selected[variation.id] === value.uid,
                                            swatch: variation.type === 'color',
                                            unavailable: isUnavailable(variation.id, value.uid)
                                        }"
                                        :style="value.color ? `background:${value.color}` : ''"
                                        :title="value.label"
                                        @click="select(variation.id, value.uid)"
                                    >
                                        <span x-show="variation.type !== 'color'" x-text="value.label"></span>
                                    </button>
                                </template>
                            </div>
                        </div>
                    </template>

                    <p class="text-danger" x-show="variant && variant.is_out_of_stock">
                        {{ trans('storefront::product_card.out_of_stock') }}
                    </p>

                    <button
                        type="button"
                        class="btn btn-primary"
                        :class="{ 'btn-loading': adding }"
                        :disabled="!canAdd"
                        @click="addToBag()"
                    >
                        {{ trans('storefront::product_card.add_to_bag') }}
                    </button>

                    <a :href="product.url" class="quick-view-details">
                        {{ trans('storefront::product_card.view_details') }}
                    </a>
                </div>
            </div>
        </template>
    </div>
</div>

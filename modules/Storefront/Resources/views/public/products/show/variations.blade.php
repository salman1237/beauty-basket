@foreach ($product->variations as $variation)
    <div class="variant-custom-selection">
        <div class="row">
            <div class="col-lg-18">
                <label class="d-flex">
                    {{ $variation->name }}:
                    
                    <span class="d-flex variation-label" x-text="activeVariationValues['{{ $variation->uid }}']"></span>
                </label>
            </div>

            <div class="col-lg-18">
                @if ($variation->type === 'text' && in_array(mb_strtolower($variation->name), \Modules\Product\Filters\Facets::SIZE_NAMES, true))
                    <button type="button" class="size-chart-link" data-bs-toggle="modal" data-bs-target="#size-chart-modal">
                        <i class="las la-ruler"></i> {{ trans('storefront::beauty.size_chart') }}
                    </button>
                @endif

                <span class="all-variants">
                    {{ trans('storefront::product.all_variants') }}: ({{ $variation->values->count() }})
                </span>

                <ul class="list-inline form-custom-radio custom-selection">
                    @foreach ($variation->values as $value)
                        <li
                            @if ($variation->type === 'color')
                                data-shade-code="{{ $value->color }}"
                            @endif
                            :title="
                                !isVariationValueEnabled('{{ $variation->uid }}', {{ $loop->parent->index }}, '{{ $value->uid }}') ?
                                '{{ $value->label }} - {{ trans('storefront::product_card.out_of_stock_variant') }}' :
                                isVariationValueEnabled('{{ $variation->uid }}', {{ $loop->parent->index }}, '{{ $value->uid }}') &&
                                !isActiveVariationValue('{{ $variation->uid }}', '{{ $value->uid }}') ?
                                '{{ trans('storefront::product.click_to_select') }} {{ $value->label }}' :
                                ''
                            "
                            class="
                                {{ $variation->type === 'color' ? 'variation-color' : '' }}
                                {{ $variation->type === 'image' ? 'variation-image' : '' }}
                            "
                            :class="{
                                active: isActiveVariationValue('{{ $variation->uid }}', '{{ $value->uid }}'),
                                disabled: !isVariationValueEnabled('{{ $variation->uid }}', {{ $loop->parent->index }}, '{{ $value->uid }}')

                            }"
                            @mouseenter="setVariationValueLabel({{ $loop->parent->index }}, {{ $loop->index }})"
                            @mouseleave="setActiveVariationValueLabel({{ $loop->parent->index }})"
                            @click="syncVariationValue(
                                '{{ $variation->uid }}',
                                {{ $loop->parent->index }},
                                '{{ $value->uid }}',
                                {{ $loop->index }}
                            )"
                        >
                            @if ($variation->type === 'text')
                                {{ $value->label }}
                            @elseif ($variation->type === 'color')
                                <div style="background-color: {{ $value->color }};"></div>
                            @elseif ($variation->type === 'image')
                                <img src="{{ $value->image->path }}" alt="{{ $value->label }}">
                            @endif
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
    </div>
@endforeach

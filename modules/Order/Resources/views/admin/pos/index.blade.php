@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('order::pos.heading'))

    <li><a href="{{ route('admin.orders.index') }}">{{ trans('order::orders.orders') }}</a></li>
    <li class="active">{{ trans('order::pos.title') }}</li>
@endcomponent

@php($label = fn ($field) => trans("order::pos.attributes")[$field])

@section('content')
    <div id="pos-app" class="pos" data-config="{{ json_encode($config) }}" v-cloak>
        <div class="row">
            <div class="col-lg-7 col-md-6">
                <div class="box pos-box">
                    <input
                        type="search"
                        class="form-control pos-search"
                        v-model="search"
                        placeholder="{{ trans('order::pos.search') }}"
                        aria-label="{{ trans('order::pos.search') }}"
                        autofocus
                    >

                    <p v-if="!searching && !products.length" class="text-muted">{{ trans('order::pos.no_products') }}</p>

                    <ul class="list-unstyled pos-products" :class="{ 'is-loading': searching }">
                        <li v-for="product in products" :key="product.id" class="pos-product" :class="{ 'is-open': openProductId === product.id }">
                            <button type="button" class="pos-product-button" :disabled="soldOut(product)" @click="choose(product)">
                                <img v-if="product.image" :src="product.image" alt="" loading="lazy">
                                <span v-else class="pos-no-image"></span>

                                <span class="pos-product-name">
                                    <strong v-text="product.name"></strong>
                                    <small v-if="soldOut(product)" class="text-danger">{{ trans('order::pos.out_of_stock') }}</small>
                                    <small v-else-if="product.variants.length" class="text-muted">{{ trans('order::pos.choose_variant') }} (@{{ product.variants.length }})</small>
                                    <small v-else-if="product.stock === null" class="text-muted">{{ trans('order::pos.not_tracked') }}</small>
                                    <small v-else class="text-success">@{{ product.stock }} {{ trans('order::pos.in_stock') }}</small>
                                </span>

                                <span class="pos-price" v-text="money(product.variants.length ? product.variants[0].price : product.price)"></span>
                            </button>

                            <div v-if="openProductId === product.id" class="pos-variants">
                                <button
                                    v-for="variant in product.variants"
                                    :key="variant.id"
                                    type="button"
                                    class="btn btn-default"
                                    :disabled="variant.stock === 0"
                                    @click="add(product, variant)"
                                >
                                    @{{ variant.name }}
                                    <small v-if="variant.stock !== null" :class="variant.stock ? 'text-success' : 'text-danger'">(@{{ variant.stock }})</small>
                                    <small v-if="variant.price !== product.variants[0].price" v-text="money(variant.price)"></small>
                                </button>
                            </div>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="col-lg-5 col-md-6">
                <form class="box pos-box" @submit.prevent="save" @input="clearError" @change="clearError">
                    <h4>{{ trans('order::pos.order') }}</h4>

                    <p v-if="!lines.length" class="text-muted">{{ trans('order::pos.empty') }}</p>

                    <div v-for="line in lines" :key="line.key" class="pos-line">
                        <div class="pos-line-name">
                            <strong v-text="line.name"></strong>
                            <small class="text-muted"><span v-if="line.variant">@{{ line.variant }} &middot; </span>@{{ money(line.price) }}</small>
                        </div>

                        <div class="pos-qty">
                            <button type="button" class="btn btn-default" aria-label="{{ trans('order::pos.less') }}" :disabled="line.qty <= 1" @click="setQty(line, line.qty - 1)">&minus;</button>
                            <input type="text" inputmode="numeric" class="form-control" aria-label="{{ trans('order::orders.quantity') }}" :value="line.qty" @change="setQty(line, $event.target.value)">
                            <button type="button" class="btn btn-default" aria-label="{{ trans('order::pos.more') }}" :disabled="line.stock !== null && line.qty >= line.stock" @click="setQty(line, line.qty + 1)">+</button>
                        </div>

                        <span class="pos-line-total" v-text="money(line.price * line.qty)"></span>

                        <button type="button" class="btn btn-link pos-remove" title="{{ trans('order::pos.remove') }}" aria-label="{{ trans('order::pos.remove') }}" @click="remove(line)">&times;</button>
                    </div>

                    <p v-for="message in itemErrors" class="text-danger" v-text="message"></p>

                    <h4>{{ trans('order::pos.customer') }}</h4>

                    <div class="row">
                        @foreach (['customer_name' => 'text', 'customer_phone' => 'tel'] as $field => $type)
                            <div class="col-sm-6 form-group">
                                <label for="pos-{{ $field }}">{{ $label($field) }}</label>
                                <input type="{{ $type }}" id="pos-{{ $field }}" class="form-control" v-model.trim="form.{{ $field }}">
                                <span v-if="errors.{{ $field }}" class="help-block text-danger" v-text="errors.{{ $field }}[0]"></span>
                            </div>
                        @endforeach

                        <div class="col-sm-6 form-group">
                            <label for="pos-district">{{ $label('district') }}</label>
                            <select id="pos-district" class="form-control custom-select-black" v-model="districtId" @change="changeDistrict">
                                <option value="">{{ trans('order::pos.select') }}</option>
                                <option v-for="district in districts" :key="district.id" :value="district.id" v-text="district.name"></option>
                            </select>
                            <span v-if="errors.district" class="help-block text-danger" v-text="errors.district[0]"></span>
                        </div>

                        <div class="col-sm-6 form-group">
                            <label for="pos-thana">{{ $label('thana') }}</label>
                            <select id="pos-thana" class="form-control custom-select-black" v-model="form.thana" :disabled="!thanas.length">
                                <option value="">{{ trans('order::pos.select') }}</option>
                                <option v-for="thana in thanas" :key="thana.id" :value="thana.name" v-text="thana.name"></option>
                            </select>
                            <span v-if="errors.thana" class="help-block text-danger" v-text="errors.thana[0]"></span>
                        </div>

                        <div class="col-sm-12 form-group">
                            <label for="pos-address">{{ $label('address') }}</label>
                            <input type="text" id="pos-address" class="form-control" v-model.trim="form.address">
                            <span v-if="errors.address" class="help-block text-danger" v-text="errors.address[0]"></span>
                        </div>
                    </div>

                    <h4>{{ trans('order::orders.order_information') }}</h4>

                    <div class="row">
                        @foreach ([
                            'source' => trans('order::pos.sources'),
                            'payment_method' => trans('order::pos.payment_methods'),
                            'status' => \Illuminate\Support\Arr::only(trans('order::statuses'), \Modules\Order\Http\Requests\StorePosOrderRequest::STATUSES),
                        ] as $field => $options)
                            <div class="col-sm-6 form-group">
                                <label for="pos-{{ $field }}">{{ $label($field) }}</label>
                                <select id="pos-{{ $field }}" class="form-control custom-select-black" v-model="form.{{ $field }}">
                                    @foreach ($options as $value => $text)
                                        <option value="{{ $value }}">{{ $text }}</option>
                                    @endforeach
                                </select>
                                <span v-if="errors.{{ $field }}" class="help-block text-danger" v-text="errors.{{ $field }}[0]"></span>
                            </div>
                        @endforeach

                        <div class="col-sm-6 form-group">
                            <label for="pos-shipping_method">{{ $label('shipping_method') }}</label>
                            <select id="pos-shipping_method" class="form-control custom-select-black" v-model="form.shipping_method" @change="changeDelivery">
                                <option value="">{{ trans('order::pos.pickup') }}</option>
                                <option value="inside_dhaka">{{ trans('order::pos.inside_dhaka') }}</option>
                                <option value="outside_dhaka">{{ trans('order::pos.outside_dhaka') }}</option>
                            </select>
                        </div>

                        @foreach (['shipping_cost' => ':disabled="!form.shipping_method"', 'discount' => ''] as $field => $extra)
                            <div class="col-sm-6 form-group">
                                <label for="pos-{{ $field }}">{{ $label($field) }}</label>
                                <input type="number" min="0" step="0.01" id="pos-{{ $field }}" class="form-control" v-model="form.{{ $field }}" {!! $extra !!}>
                                <span v-if="errors.{{ $field }}" class="help-block text-danger" v-text="errors.{{ $field }}[0]"></span>
                            </div>
                        @endforeach

                        <div class="col-sm-12 form-group">
                            <label for="pos-note">{{ $label('note') }} <small class="text-muted">({{ trans('order::pos.optional') }})</small></label>
                            <textarea id="pos-note" rows="2" class="form-control" v-model.trim="form.note"></textarea>
                        </div>
                    </div>

                    <dl class="pos-totals">
                        <dt>{{ trans('order::pos.subtotal') }}</dt>
                        <dd v-text="money(subtotal)"></dd>
                        <template v-if="Number(form.discount)">
                            <dt>{{ $label('discount') }}</dt>
                            <dd>&minus;@{{ money(form.discount) }}</dd>
                        </template>
                        <template v-if="form.shipping_method">
                            <dt>{{ $label('shipping_cost') }}</dt>
                            <dd v-text="money(form.shipping_cost)"></dd>
                        </template>
                        <dt class="pos-total">{{ trans('order::pos.total') }}</dt>
                        <dd class="pos-total" v-text="money(total)"></dd>
                    </dl>

                    <button type="submit" class="btn btn-primary btn-lg btn-block" :class="{ 'btn-loading': saving }" :disabled="saving || !lines.length">
                        {{ trans('order::pos.place_order') }}
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('globals')
    @vite([
        'modules/Order/Resources/assets/admin/sass/pos/main.scss',
        'modules/Order/Resources/assets/admin/js/pos/main.js',
    ])
@endpush

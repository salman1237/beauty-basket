@extends('admin::layout')

@component('admin::components.page.header')
    @slot('title', trans('product::stock.title'))

    <li class="active">{{ trans('product::stock.title') }}</li>
@endcomponent

@section('content')
    <div id="stock-app" class="stock-page" data-config="{{ json_encode($config) }}" v-cloak>
        <div class="box">
            <div class="box-body">
                <p class="text-muted">{{ trans('product::stock.help') }}</p>

                <div class="stock-toolbar">
                    <input type="search" class="form-control" v-model="search" placeholder="{{ trans('product::stock.search') }}" aria-label="{{ trans('product::stock.search') }}">

                    <select class="form-control custom-select-black" v-model="filter" aria-label="{{ trans('product::stock.filter') }}">
                        <option value="">{{ trans('product::stock.filters.all') }}</option>
                        @foreach ($filters as $filter)
                            <option value="{{ $filter }}">{{ trans("product::stock.filters.{$filter}") }}</option>
                        @endforeach
                    </select>

                    <a href="{{ route('admin.stock.history') }}" class="btn btn-default">{{ trans('product::stock.history') }}</a>
                </div>

                <div class="table-responsive" :class="{ 'is-loading': loading }">
                    <table class="table stock-table">
                        <thead>
                            <tr>
                                <th>{{ trans('product::stock.product') }}</th>
                                <th>{{ trans('product::stock.in_stock') }}</th>
                                <th>{{ trans('product::stock.selling_price') }}</th>
                                <th>{{ trans('product::stock.received') }}</th>
                                <th>{{ trans('product::stock.cost') }}</th>
                                <th>{{ trans('product::stock.count') }}</th>
                                <th></th>
                            </tr>
                        </thead>

                        <tbody v-for="product in products" :key="product.id">
                            <tr class="stock-product">
                                <td>
                                    <div class="stock-name">
                                        <img v-if="product.image" :src="product.image" alt="" loading="lazy">
                                        <span><a :href="product.url" v-text="product.name"></a><small class="text-muted" v-text="product.sku"></small></span>
                                    </div>
                                </td>

                                <template v-if="product.variants.length">
                                    <td colspan="2" class="text-muted">@{{ product.variants.length }} {{ trans('product::stock.options') }}</td>
                                    <td><input type="number" min="1" class="form-control" v-model="fill(product).received" :disabled="!canEdit" :aria-label="product.name + ': {{ trans('product::stock.received') }}'"></td>
                                    <td><input type="number" min="0" step="0.01" class="form-control" v-model="fill(product).cost" :disabled="!canEdit" :aria-label="product.name + ': {{ trans('product::stock.cost') }}'"></td>
                                    <td colspan="2"><button type="button" class="btn btn-default" :disabled="!canEdit" @click="fillAll(product)">{{ trans('product::stock.fill_all') }}</button></td>
                                </template>

                                <template v-else>
                                    @include('product::admin.stock.fields', ['item' => 'product', 'productId' => 'product.id', 'variantId' => 'null', 'key' => 'key(product.id, null)', 'label' => 'product.name'])
                                </template>
                            </tr>

                            <tr v-for="variant in product.variants" :key="variant.id" class="stock-variant">
                                <td>@{{ variant.name }} <small class="text-muted" v-text="variant.sku"></small></td>
                                @include('product::admin.stock.fields', ['item' => 'variant', 'productId' => 'product.id', 'variantId' => 'variant.id', 'key' => 'key(product.id, variant.id)', 'label' => "product.name + ' ' + variant.name"])
                            </tr>
                        </tbody>
                    </table>
                </div>

                <p v-if="!loading && !products.length">{{ trans('product::stock.nothing_found') }}</p>

                <div v-if="pages > 1" class="stock-pages">
                    <button type="button" class="btn btn-default" :disabled="page <= 1" @click="load(page - 1)">{{ trans('product::stock.previous') }}</button>
                    <span>@{{ page }} / @{{ pages }}</span>
                    <button type="button" class="btn btn-default" :disabled="page >= pages" @click="load(page + 1)">{{ trans('product::stock.next') }}</button>
                </div>
            </div>
        </div>

        <div v-if="changes.length" class="stock-save">
            <span>@{{ changes.length }} {{ trans('product::stock.changed') }}</span>
            <button type="button" class="btn btn-default" :disabled="saving" @click="discard">{{ trans('product::stock.discard') }}</button>
            <button type="button" class="btn btn-primary" :disabled="saving" @click="save">{{ trans('product::stock.save') }}</button>
        </div>
    </div>
@endsection

@push('globals')
    @vite([
        'modules/Product/Resources/assets/admin/sass/stock/main.scss',
        'modules/Product/Resources/assets/admin/js/stock/main.js',
    ])
@endpush

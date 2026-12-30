<div class="accordion-box-content">
    <div class="tab-content clearfix">
        <div class="panel-wrap">
            @include('storefront::admin.storefront.tabs.partials.single_banner', [
                'label' => trans('storefront::storefront.form.product_page_banner'),
                'name' => 'storefront_product_page_banner',
                'banner' => $banner,
            ])
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-8">
        <div class="box-content clearfix">
            <h4 class="section-title">{{ trans('storefront::beauty.size_chart_title') }}</h4>

            <p class="help-block" style="margin-bottom: 15px">{{ trans('storefront::beauty.admin_size_chart_help') }}</p>

            <div class="table-responsive">
                <table class="table table-bordered" id="size-chart-editor">
                    <thead>
                        <tr>
                            @foreach (\Modules\Storefront\SizeChart::COLUMNS as $column)
                                <th>{{ trans("storefront::beauty.size_{$column}") }}</th>
                            @endforeach

                            <th></th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($sizeChart as $row)
                            <tr>
                                @foreach (\Modules\Storefront\SizeChart::COLUMNS as $column)
                                    <td>
                                        <input
                                            type="text"
                                            name="bb_size_chart[{{ $column }}][]"
                                            value="{{ $row[$column] }}"
                                            maxlength="20"
                                            class="form-control"
                                            aria-label="{{ trans("storefront::beauty.size_{$column}") }}"
                                        >
                                    </td>
                                @endforeach

                                <td class="text-center">
                                    <button type="button" class="btn btn-default size-chart-delete" aria-label="{{ trans('admin::admin.buttons.delete') }}">
                                        <i class="fa fa-trash"></i>
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <button type="button" class="btn btn-default" id="size-chart-add" style="margin-bottom: 20px">{{ trans('storefront::beauty.admin_size_chart_add') }}</button>
        </div>
    </div>
</div>

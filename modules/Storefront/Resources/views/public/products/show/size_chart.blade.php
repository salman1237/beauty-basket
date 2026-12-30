@if ($sizeChart)
    <div class="modal fade size-chart-modal" id="size-chart-modal" tabindex="-1" aria-labelledby="size-chart-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="size-chart-title">{{ trans('storefront::beauty.size_chart_title') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ trans('storefront::beauty.size_close') }}">
                        <i class="las la-times" aria-hidden="true"></i>
                    </button>
                </div>

                <div class="modal-body">
                    <p>{{ trans('storefront::beauty.size_chart_note') }}</p>

                    <table class="table table-sm size-chart-table">
                        <thead>
                            <tr>
                                <th>{{ trans('storefront::beauty.size_eu') }}</th>
                                <th>{{ trans('storefront::beauty.size_uk') }}</th>
                                <th>{{ trans('storefront::beauty.size_us') }}</th>
                                <th>{{ trans('storefront::beauty.size_cm') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($sizeChart as $row)
                                <tr>
                                    @foreach (\Modules\Storefront\SizeChart::COLUMNS as $column)
                                        <td>{{ $row[$column] !== '' ? $row[$column] : '-' }}</td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endif

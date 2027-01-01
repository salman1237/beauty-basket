<?php

namespace Modules\Report\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Modules\Product\Entities\Product;
use Modules\Report\ProfitReport;

class ProfitReportController
{
    public function index(Request $request)
    {
        $dates = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        $from = Carbon::parse($dates['from'] ?? now()->startOfMonth());
        $to = Carbon::parse($dates['to'] ?? max($from, now()));
        $products = ProfitReport::byProduct($from, $to);

        return view('report::admin.profit.index', [
            'from' => $from,
            'to' => $to,
            'totals' => ProfitReport::totals($from, $to),
            'open' => ProfitReport::open($from, $to),
            'months' => ProfitReport::byMonth(),
            'products' => $products,
            'names' => Product::withoutGlobalScope('active')->withTrashed()->whereIn('id', $products->pluck('product_id'))->get()->pluck('name', 'id'),
        ]);
    }
}

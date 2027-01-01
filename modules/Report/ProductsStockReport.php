<?php

namespace Modules\Report;

use Modules\Product\Entities\Product;

class ProductsStockReport extends Report
{
    protected function view()
    {
        return 'report::admin.reports.products_stock_report.index';
    }


    protected function query()
    {
        // One row per size or shade; a product without them is one row itself.
        $tracked = 'IF(pv.id IS NULL, products.manage_stock, pv.manage_stock)';
        $qty = 'IF(pv.id IS NULL, products.qty, pv.qty)';
        $inStock = "(IF(pv.id IS NULL, products.in_stock, pv.in_stock) = 1 AND ({$tracked} = 0 OR {$qty} > 0))";

        return Product::withoutGlobalScope('active') // its column name is ambiguous in the join
            ->where('products.is_active', true)
            ->leftJoin('product_variants as pv', function ($join) {
                $join->on('pv.product_id', '=', 'products.id')->whereNull('pv.deleted_at')->where('pv.is_active', true);
            })
            ->select('products.id', 'products.deleted_at', 'pv.name as variant_name')
            ->selectRaw("IF({$tracked} = 1, {$qty}, NULL) as stock, {$inStock} as available")
            ->when(request()->filled('quantity_above'), fn ($query) => $query->whereRaw("{$tracked} = 1 AND {$qty} > ?", [(int) request('quantity_above')]))
            ->when(request()->filled('quantity_below'), fn ($query) => $query->whereRaw("{$tracked} = 1 AND {$qty} < ?", [(int) request('quantity_below')]))
            ->when(request('stock_availability') === 'in_stock', fn ($query) => $query->whereRaw($inStock))
            ->when(request('stock_availability') === 'out_of_stock', fn ($query) => $query->whereRaw("NOT {$inStock}"))
            ->orderByDesc('stock')->orderBy('products.id')->orderBy('pv.position');
    }
}

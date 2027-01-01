<?php

namespace Modules\Report\Http\Controllers\Admin;

use Illuminate\Support\Facades\DB;
use Modules\Product\Entities\Product;

/** Admin stock health reports (F24): low stock and near expiry. */
class InventoryReportController
{
    public function lowStock()
    {
        $threshold = max(0, (int) request('threshold', setting('low_stock_threshold', 10)));

        return view('report::admin.inventory.low_stock', [
            'threshold' => $threshold,
            'rows' => self::lowStockRows($threshold),
        ]);
    }


    public function nearExpiry()
    {
        $days = max(1, (int) request('days', 60));

        return view('report::admin.inventory.near_expiry', [
            'days' => $days,
            'rows' => self::nearExpiryRows($days),
        ]);
    }


    /** Products (and their variants) that manage stock and are at or below the threshold; sold-out first. */
    public static function lowStockRows(int $threshold)
    {
        // A product with sizes or shades has its stock there, not on the product itself.
        $products = Product::query()->whereDoesntHave('variants')->where('manage_stock', true)->where('qty', '<=', $threshold)
            ->get()->map(fn ($p) => ['product' => $p->name, 'variant' => null, 'sku' => $p->sku, 'qty' => (int) $p->qty, 'id' => $p->id]);

        $variants = DB::table('product_variants as pv')
            ->join('products as p', 'p.id', '=', 'pv.product_id')
            ->where('pv.is_active', true)->whereNull('pv.deleted_at')->where('p.is_active', true)->whereNull('p.deleted_at')
            ->where('pv.manage_stock', true)->where('pv.qty', '<=', $threshold)
            ->get(['p.id as product_id', 'pv.name as variant', 'pv.sku', 'pv.qty'])
            ->map(fn ($v) => ['product' => Product::withoutGlobalScopes()->find($v->product_id)?->name, 'variant' => $v->variant, 'sku' => $v->sku, 'qty' => (int) $v->qty, 'id' => $v->product_id]);

        return $products->concat($variants)->sortBy('qty')->values();
    }


    /** Products whose expiry date is within the window, including already expired ones. */
    public static function nearExpiryRows(int $days)
    {
        return Product::withoutGlobalScope('active')->whereNotNull('expires_at')
            ->whereDate('expires_at', '<=', now()->addDays($days)->toDateString())
            ->orderBy('expires_at')->get()
            ->map(fn ($p) => [
                'id' => $p->id,
                'product' => $p->name,
                'sku' => $p->sku,
                'qty' => $p->manage_stock ? (int) $p->qty : null,
                'expires_at' => $p->expires_at->toDateString(),
                'days_left' => (int) now()->startOfDay()->diffInDays($p->expires_at->startOfDay(), false),
            ]);
    }
}

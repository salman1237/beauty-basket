<?php

namespace Modules\Storefront;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Modules\Brand\Entities\Brand;
use Modules\Category\Entities\Category;
use Modules\FlashSale\Entities\FlashSale;
use Modules\Product\Entities\Product;

/** Beauty Basket home page: section order, admin toggles and data. */
class BeautyHome
{
    /** Render order. Each key has an admin toggle `bb_home_{key}_enabled` (on unless switched off). */
    public const SECTIONS = [
        'hero', 'category_circles', 'brand_tiles', 'new_arrivals', 'best_sellers',
        'best_offer', 'popular_brands', 'dermatologist', 'promo_tiles',
    ];


    public static function enabled(string $section): bool
    {
        // Not setting($key, true): that turns a section the admin switched off back on.
        return (bool) (setting()->all()["bb_home_{$section}_enabled"] ?? true);
    }


    public static function newArrivals(int $limit = 8): Collection
    {
        return Product::forCard()->latest('products.id')->limit($limit)->get();
    }


    /** Top sellers by units sold over the last 90 days; falls back to oldest products when there are no orders yet. */
    public static function bestSellers(int $limit = 8): Collection
    {
        $ids = Cache::remember('bb.best_sellers', 600, function () use ($limit) {
            return DB::table('order_products')
                ->join('orders', 'orders.id', '=', 'order_products.order_id')
                ->whereNotIn('orders.status', ['canceled', 'refunded'])
                ->where('orders.created_at', '>=', now()->subDays(90))
                ->groupBy('order_products.product_id')
                ->orderByRaw('SUM(order_products.qty) DESC')
                ->limit($limit)
                ->pluck('order_products.product_id')
                ->all();
        });

        $products = $ids
            ? Product::forCard()->whereIn('products.id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values()
            : collect();

        return $products->isNotEmpty() ? $products : Product::forCard()->orderBy('products.id')->limit($limit)->get();
    }


    public static function categoryCircles(int $limit = 10): Collection
    {
        return Category::with('files')->whereNull('parent_id')->orderBy('position')->limit($limit)->get();
    }


    public static function brands(int $limit = 50): Collection
    {
        return Brand::with('files')->limit($limit)->get();
    }


    /** Live flash campaigns plus a few of their products ("Today's Best Offer"). */
    public static function bestOffer(): array
    {
        $campaigns = FlashSale::liveCampaigns();

        return [
            'campaigns' => $campaigns,
            'products' => $campaigns->isEmpty() ? collect() : $campaigns->first()->liveProducts()->take(4),
        ];
    }


    /** Three promo tiles pointing at the first root categories. */
    public static function promoTiles(): Collection
    {
        return Category::with('files')->whereNull('parent_id')->orderBy('position')->limit(3)->get();
    }
}

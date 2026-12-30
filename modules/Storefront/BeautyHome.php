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
        'hero', 'popular_brands', 'category_circles', 'brand_tiles', 'new_arrivals',
        'best_sellers', 'best_offer', 'dermatologist', 'promo_tiles',
    ];


    public static function enabled(string $section): bool
    {
        // Not setting($key, true): that turns a section the admin switched off back on.
        return (bool) (setting()->all()["bb_home_{$section}_enabled"] ?? true);
    }


    /** Products picked in the admin, or the newest ones, taken in turn from each main category. */
    public static function newArrivals(int $limit = 8): Collection
    {
        $picked = self::cards(self::pickedIds('bb_home_new_arrivals'));

        return $picked->isNotEmpty() ? $picked : self::cards(self::mixedIds($limit, 'desc'));
    }


    /**
     * Products picked in the admin, or the top sellers by units sold over the last 90 days (website and POS). With
     * fewer sellers than places, other products fill the row, so it never looks empty.
     */
    public static function bestSellers(int $limit = 8): Collection
    {
        $picked = self::cards(self::pickedIds('bb_home_best_sellers'));

        if ($picked->isNotEmpty()) {
            return $picked;
        }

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

        $sellers = self::cards($ids);

        return $sellers->count() >= $limit
            ? $sellers
            : $sellers->concat(self::cards(self::mixedIds($limit - $sellers->count(), 'asc', $ids)));
    }


    /** Active products as cards, in the order of the given ids. */
    private static function cards(array $ids): Collection
    {
        return $ids
            ? collect(Product::forCard()->whereIn('products.id', $ids)->get()->sortBy(fn ($p) => array_search($p->id, $ids))->values()->all())
            : collect();
    }


    /** Ids of the newest ("desc") or oldest ("asc") active products, one main category after the other. */
    private static function mixedIds(int $limit, string $direction, array $except = []): array
    {
        $ids = fn ($query) => $query->whereNotIn('products.id', $except)->orderBy('products.id', $direction)->limit($limit)->pluck('products.id');

        $lists = Category::whereNull('parent_id')->orderBy('position')->pluck('slug')
            ->map(fn ($slug) => $ids(Product::whereHas('categories', fn ($q) => $q->whereIn('categories.id', Category::idsWithin($slug)))));

        return collect(range(0, $limit - 1))
            ->flatMap(fn ($turn) => $lists->map(fn ($list) => $list->get($turn)))
            ->filter()
            ->concat($ids(Product::query())) // products without a category, or when one category runs out
            ->unique()->take($limit)->values()->all();
    }


    /** @return int[] ids saved by a select box in the admin, in the order they were added */
    public static function pickedIds(string $setting): array
    {
        return array_values(array_filter(array_map('intval', (array) setting($setting))));
    }


    /** Categories picked in the admin, in that order; the main categories when none are picked. */
    public static function shopCategories(int $limit = 10): Collection
    {
        $ids = self::pickedIds('bb_home_categories');

        if ($ids) {
            $picked = Category::with('files')->whereIn('id', $ids)->get()
                ->sortBy(fn ($category) => array_search($category->id, $ids))->values();

            if ($picked->isNotEmpty()) {
                return $picked;
            }
        }

        return Category::with('files')->whereNull('parent_id')->orderBy('position')->limit($limit)->get();
    }


    /** Admin list of all categories, the picked ones first and in their saved order (the select box keeps that order). */
    public static function categoryChoices(): array
    {
        $all = collect(Category::treeList())->all();
        $picked = array_intersect_key(array_replace(array_flip(self::pickedIds('bb_home_categories')), $all), $all, array_flip(self::pickedIds('bb_home_categories')));

        return $picked + $all;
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

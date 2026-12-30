<?php

namespace Modules\Product\Filters;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Attribute\Entities\Attribute;
use Modules\Brand\Entities\Brand;
use Modules\Category\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Variation\Entities\VariationValue;

/**
 * Sidebar facets for the product listing: category and brand counts, rating buckets, shades and attributes.
 * Each facet is counted over the result set with *its own* filter removed, so shoppers can switch values.
 */
class Facets
{
    private Collection $searchIds;


    /** @param Collection $searchIds ids matched by the text query, empty when not searching */
    public function __construct(Collection $searchIds)
    {
        $this->searchIds = $searchIds;
    }


    public function all(): array
    {
        return [
            'categories' => $this->categories(),
            'brands' => $this->brands(),
            'ratings' => $this->ratings(),
            'shades' => $this->shades(),
            'sizes' => $this->sizes(),
        ];
    }


    /** Product ids for the current request with the given query-string filters ignored. */
    public function idsExcept(array $except = []): Collection
    {
        $query = Arr::except(request()->query(), array_merge($except, ['page', 'perPage', 'sort', 'viewMode']));
        $filter = new ProductFilter(Request::create('/', 'GET', $query), new QueryStringFilter);

        $builder = (new Product)->filter($filter)->select('products.id')->resetOrders();

        if (request()->filled('query')) {
            $builder->whereIn('products.id', $this->searchIds);
        }

        return $builder->pluck('id');
    }


    public function categories(): array
    {
        $ids = $this->idsExcept(['category']);

        if ($ids->isEmpty()) {
            return [];
        }

        // A product counts for its own categories and for every category above them, once each.
        $ancestors = Category::ancestorIds();
        $counts = DB::table('product_categories')->whereIn('product_id', $ids)->get(['product_id', 'category_id'])
            ->flatMap(fn ($row) => array_map(
                fn ($id) => ['category' => $id, 'product' => $row->product_id],
                [$row->category_id, ...($ancestors[$row->category_id] ?? [])]
            ))
            ->groupBy('category')->map(fn ($rows) => $rows->pluck('product')->unique()->count());

        return Category::whereIn('id', $counts->keys())->get()
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name, 'slug' => $c->slug, 'parent_id' => $c->parent_id, 'count' => (int) $counts[$c->id]])
            ->sortBy('name')->values()->all();
    }


    public function brands(): array
    {
        $ids = $this->idsExcept(['brand']);

        if ($ids->isEmpty()) {
            return [];
        }

        $counts = DB::table('products')->whereIn('id', $ids)->whereNotNull('brand_id')
            ->select('brand_id', DB::raw('COUNT(*) as total'))->groupBy('brand_id')->pluck('total', 'brand_id');

        return Brand::whereIn('id', $counts->keys())->get()
            ->map(fn (Brand $b) => ['id' => $b->id, 'name' => $b->name, 'slug' => $b->slug, 'count' => (int) $counts[$b->id]])
            ->sortBy('name')->values()->all();
    }


    /** How many products have an average rating of at least 4, 3, 2 and 1. */
    public function ratings(): array
    {
        $ids = $this->idsExcept(['rating']);

        $averages = $ids->isEmpty() ? collect() : DB::table('reviews')->where('is_approved', 1)->whereIn('product_id', $ids)
            ->select('product_id', DB::raw('AVG(rating) as avg_rating'))->groupBy('product_id')->pluck('avg_rating');

        return collect([4, 3, 2, 1])
            ->map(fn ($min) => ['min' => $min, 'count' => $averages->filter(fn ($avg) => $avg >= $min)->count()])
            ->all();
    }


    /** Colour / shade values, merged by label across products. */
    public function shades(): array
    {
        $ids = $this->idsExcept(['shade']);

        if ($ids->isEmpty()) {
            return [];
        }

        $rows = DB::table('product_variations as pv')
            ->join('variations as v', 'v.id', '=', 'pv.variation_id')
            ->join('variation_values as vv', 'vv.variation_id', '=', 'v.id')
            ->where('v.type', 'color')->whereIn('pv.product_id', $ids)
            ->get(['pv.product_id', 'vv.id as value_id', 'vv.value as hex']);

        $labels = VariationValue::whereIn('id', $rows->pluck('value_id')->unique())->get()->keyBy('id');

        return $rows->groupBy(fn ($row) => $labels[$row->value_id]->label ?? '')
            ->reject(fn ($group, $label) => $label === '')
            ->map(fn ($group, $label) => ['label' => (string) $label, 'hex' => $group->first()->hex, 'count' => $group->pluck('product_id')->unique()->count()])
            ->sortBy('label')->values()->all();
    }


    /** Size-like variation names (text variations); sizes are merged by label across products. */
    public const SIZE_NAMES = ['size', 'সাইজ'];


    public function sizes(): array
    {
        $ids = $this->idsExcept(['size']);

        if ($ids->isEmpty()) {
            return [];
        }

        $rows = DB::table('product_variations as pv')
            ->join('variations as v', 'v.id', '=', 'pv.variation_id')
            ->join('variation_translations as vt', 'vt.variation_id', '=', 'v.id')
            ->join('variation_values as vv', 'vv.variation_id', '=', 'v.id')
            ->where('v.type', 'text')->whereIn(DB::raw('LOWER(vt.name)'), self::SIZE_NAMES)->whereIn('pv.product_id', $ids)
            ->get(['pv.product_id', 'vv.id as value_id']);

        $labels = VariationValue::whereIn('id', $rows->pluck('value_id')->unique())->get()->keyBy('id');

        return $rows->groupBy(fn ($row) => $labels[$row->value_id]->label ?? '')
            ->reject(fn ($group, $label) => $label === '')
            ->map(fn ($group, $label) => ['label' => (string) $label, 'count' => $group->pluck('product_id')->unique()->count()])
            ->sortBy('label', SORT_NATURAL)->values()->all();
    }


    /** Filterable attributes (skin type, skin concern, ...) that exist on the matching products. */
    public function attributes(Collection $productIds): Collection
    {
        if ($productIds->isEmpty()) {
            return collect();
        }

        $attributeIds = DB::table('product_attributes')->whereIn('product_id', $productIds)->pluck('attribute_id')->unique();

        return Attribute::with('values')->where('is_filterable', true)->whereIn('id', $attributeIds)->get();
    }
}

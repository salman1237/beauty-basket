<?php

namespace Modules\Product\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Product\Entities\Product;
use Modules\Category\Entities\Category;
use Modules\Attribute\Entities\Attribute;
use Modules\Variation\Entities\Variation;
use Modules\Product\Filters\Facets;
use Modules\Product\Filters\ProductFilter;
use Modules\Product\Events\ShowingProductList;

trait ProductSearch
{
    /**
     * Search products for the request.
     *
     * @param Product $model
     * @param ProductFilter $productFilter
     *
     * @return JsonResponse
     */
    public function searchProducts(Product $model, ProductFilter $productFilter)
    {
        $productIds = [];

        if (request()->filled('query')) {
            $model = $model->search(request('query'));
            $productIds = $model->keys();
        }

        $query = $model->filter($productFilter);

        if (request()->filled('category')) {
            $productIds = (clone $query)->select('products.id')->resetOrders()->pluck('id');
        }

        $products = $query->paginate(request('perPage', 30));

        event(new ShowingProductList($products));

        $facets = new Facets(collect($productIds));

        return response()->json([
            'products' => $products,
            'attributes' => $this->getAttributes($productIds, $facets),
            'variations' => $this->getVariations(),
            'facets' => $facets->all(),
        ]);
    }


    private function getAttributes($productIds, Facets $facets)
    {
        // Shop, brand, tag and parent-category listings: attributes that exist on the matching products.
        if (!request()->filled('category') || $this->filteringViaParentCategory()) {
            return $facets->attributes($facets->idsExcept(['attribute']));
        }

        return Attribute::with('values')
            ->where('is_filterable', true)
            ->whereHas('categories', function ($query) use ($productIds) {
                $query->whereIn('id', $this->getProductsCategoryIds($productIds));
            })
            ->get();
    }


    private function getVariations()
    {
        return Variation::with(['values' => function ($query) {
            $query->orderBy('position');
        }])->globals()->get();
    }


    private function filteringViaParentCategory()
    {
        $category = Category::where('slug', request('category'))->firstOrNew([]);

        return $category->isRoot() || ($category->exists && Category::where('parent_id', $category->id)->exists());
    }


    private function getProductsCategoryIds($productIds)
    {
        return DB::table('product_categories')
            ->whereIn('product_id', $productIds)
            ->distinct()
            ->pluck('category_id');
    }
}

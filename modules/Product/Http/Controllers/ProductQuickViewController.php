<?php

namespace Modules\Product\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Modules\Product\Entities\ProductVariant;
use Modules\Product\Entities\Product;

class ProductQuickViewController
{
    /**
     * Variations and variants of a product for the storefront quick-view modal.
     */
    public function show(string $slug): JsonResponse
    {
        $product = Product::withoutGlobalScopes()
            ->where('slug', $slug)
            ->where('is_active', 1)
            ->with(['variations.values', 'variants'])
            ->firstOrFail();

        return response()->json([
            'id' => $product->id,
            'name' => $product->name,
            'slug' => $product->slug,
            'url' => route('products.show', $product->slug),
            'base_image' => $product->base_image->path,
            'options_count' => $product->options()->count(),
            'variations' => $product->variations->map(fn ($variation) => [
                'id' => $variation->id,
                'name' => $variation->name,
                'type' => $variation->type,
                'values' => $variation->values->map(fn ($value) => [
                    'uid' => $value->uid,
                    'label' => $value->label,
                    'color' => $variation->type === 'color' ? $value->value : null,
                ])->values(),
            ])->values(),
            'variants' => $product->variants->map(fn (ProductVariant $variant) => [
                'id' => $variant->id,
                'uid' => $variant->uid,
                'uids' => $variant->uids,
                'name' => $variant->name,
                'price' => $variant->formatted_price,
                'is_out_of_stock' => $variant->is_out_of_stock,
                'image' => $variant->base_image->path ?: $product->base_image->path,
            ])->values(),
        ]);
    }
}

<?php

namespace Modules\Product\Entities\Concerns;

trait QueryScopes
{
    public function scopeForCard($query): void
    {
        $query
            ->withName()
            ->withMedia()
            ->withPrice()
            ->withCount([
                'options',
                'variants as variants_count',
                'variations as color_variations_count' => fn ($q) => $q->where('type', 'color'),
                'variations as variations_count',
            ])
            ->addSelect(['colour_values_count' => \Illuminate\Support\Facades\DB::table('variation_values')
                ->join('product_variations', 'product_variations.variation_id', '=', 'variation_values.variation_id')
                ->join('variations', 'variations.id', '=', 'variation_values.variation_id')
                ->whereColumn('product_variations.product_id', 'products.id')->where('variations.type', 'color')
                ->selectRaw('count(*)')])
            ->with('reviews')
            ->withStock()
            ->withNew()
            ->addSelect(
                [
                    'products.id',
                    'products.slug',
                    'products.unit_label',
                ]
            );
    }


    public function scopeWithName($query): void
    {
        $query->with('translations:id,product_id,locale,name');
    }


    public function scopeWithStock($query): void
    {
        $query->addSelect(
            [
                'products.in_stock',
                'products.manage_stock',
                'products.qty',
            ]
        );
    }


    public function scopeWithNew($query): void
    {
        $query->addSelect(
            [
                'products.new_from',
                'products.new_to',
            ]
        );
    }


    public function scopeWithPrice($query): void
    {
        $query->addSelect(
            [
                'products.price',
                'products.special_price',
                'products.special_price_type',
                'products.selling_price',
                'products.special_price_start',
                'products.special_price_end',
            ]
        );
    }


    public function scopeWithBaseImage($query): void
    {
        $query->with([
            'files' => function ($q) {
                $q->wherePivot('zone', 'base_image');
            },
        ]);
    }


    public function scopeWithAdditionalImages($query): void
    {
        $query->with([
            'files' => function ($q) {
                $q->wherePivot('zone', 'addtional_iamges');
            },
        ]);
    }

    
    public function scopeWithMedia($query): void
    {
        $query->with([
            'files' => function ($q) {
                $q->wherePivotIn('zone', ['base_image', 'additional_images']);
            },
        ]);
    }
}

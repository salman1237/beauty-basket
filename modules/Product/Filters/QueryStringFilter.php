<?php

namespace Modules\Product\Filters;

use Modules\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Query\JoinClause;
use Modules\Category\Entities\Category;
use Modules\Attribute\Entities\Attribute;
use Modules\Attribute\Entities\AttributeValue;
use Modules\Variation\Entities\VariationValue;

class QueryStringFilter
{
    private $sorts = [
        'relevance',
        'alphabetic',
        'toprated',
        'latest',
        'pricelowtohigh',
        'pricehightolow',
    ];

    private $groupColumns = [
        'products.id',
        'slug',
        'price',
        'selling_price',
        'special_price',
        'special_price_type',
        'special_price_start',
        'special_price_end',
        'in_stock',
        'manage_stock',
        'qty',
        'new_from',
        'new_to',
    ];


    public function sort($query, $sortType)
    {
        if ($this->sortTypeExists($sortType)) {
            return $this->{$sortType}($query);
        }
    }


    public function relevance()
    {
        // Products are searched by relevant order by default.
    }


    public function alphabetic($query)
    {
        $query->join('product_translations', function (JoinClause $join) {
            $join->on('products.id', '=', 'product_translations.product_id');
        })
            ->groupBy(array_merge($this->groupColumns, ['product_translations.name']))
            ->orderBy('product_translations.name');
    }


    public function topRated($query)
    {
        $query->selectRaw('AVG(reviews.rating) as avg_rating')
            ->leftJoin('reviews', function (JoinClause $join) {
                $join->on('products.id', '=', 'reviews.product_id');
                $join->on('reviews.is_approved', '=', DB::raw('1'));
            })
            ->groupBy($this->groupColumns)
            ->orderByDesc('avg_rating');
    }


    public function latest($query)
    {
        $query->latest();
    }


    public function priceLowToHigh($query)
    {
        $query->orderBy('selling_price');
    }


    public function priceHighToLow($query)
    {
        $query->orderByDesc('selling_price');
    }


    public function fromPrice($query, $price)
    {
        $convertedPrice = $this->convertPrice($price);

        $query->where(function ($productQuery) use ($convertedPrice) {
            $productQuery->where('selling_price', '>=', $convertedPrice);
            $productQuery->orWhereHas('variants', function ($variantQuery) use ($convertedPrice) {
                $variantQuery->where('selling_price', '>=', $convertedPrice);
            });
        });
    }


    public function toPrice($query, $price)
    {
        $convertedPrice = $this->convertPrice($price);

        $query->where(function ($productQuery) use ($convertedPrice) {
            $productQuery->where('selling_price', '<=', $convertedPrice);
            $productQuery->orWhereHas('variants', function ($variantQuery) use ($convertedPrice) {
                $variantQuery->where('selling_price', '<=', $convertedPrice);
            });
        });
    }


    /** One slug, or several separated by commas. */
    public function brand($query, $slug)
    {
        $slugs = array_filter(is_array($slug) ? $slug : explode(',', $slug));

        $query->whereHas('brand', function ($brandQuery) use ($slugs) {
            $brandQuery->whereIn('slug', $slugs);
        });
    }


    /** Minimum average rating (1 to 5) over approved reviews. */
    public function rating($query, $minimum)
    {
        $minimum = max(1, min(5, (int) $minimum));

        $query->whereIn('products.id', function ($sub) use ($minimum) {
            $sub->select('product_id')->from('reviews')->where('is_approved', 1)
                ->groupBy('product_id')->havingRaw('AVG(rating) >= ?', [$minimum]);
        });
    }


    /** Shade / colour labels (comma separated): products with a variant that uses any of them. */
    public function shade($query, $labels)
    {
        $labels = array_filter(is_array($labels) ? $labels : explode(',', $labels));

        $uids = VariationValue::whereHas('variation', fn ($q) => $q->where('type', 'color'))
            ->whereHas('translations', fn ($q) => $q->whereIn('label', $labels))
            ->pluck('uid');

        $query->whereHas('variants', function ($variantQuery) use ($uids) {
            $variantQuery->where(function ($q) use ($uids) {
                foreach ($uids as $uid) {
                    $q->orWhere('uids', 'LIKE', "%{$uid}%");
                }

                if ($uids->isEmpty()) {
                    $q->whereRaw('1 = 0');
                }
            });
        });
    }


    /** Size labels (comma separated): products with an in-stock variant in any of those sizes. */
    public function size($query, $labels)
    {
        $labels = array_filter(is_array($labels) ? $labels : explode(',', $labels));

        $uids = VariationValue::whereHas('variation', fn ($q) => $q->where('type', 'text')->whereHas('translations', fn ($t) => $t->whereIn(\Illuminate\Support\Facades\DB::raw('LOWER(name)'), \Modules\Product\Filters\Facets::SIZE_NAMES)))
            ->whereHas('translations', fn ($q) => $q->whereIn('label', $labels))
            ->pluck('uid');

        $query->whereHas('variants', function ($variantQuery) use ($uids) {
            $variantQuery->where('is_active', true)->where('in_stock', true)->where(function ($q) use ($uids) {
                foreach ($uids as $uid) {
                    $q->orWhere('uids', 'LIKE', "%{$uid}%");
                }

                if ($uids->isEmpty()) {
                    $q->whereRaw('1 = 0');
                }
            });
        });
    }


    public function category($query, $slug)
    {
        $query->whereHas('categories', function ($categoryQuery) use ($slug) {
            $categoryQuery->whereIn('categories.id', Category::idsWithin($slug));
        });
    }


    public function tag($query, $slug)
    {
        $query->whereHas('tags', function ($tagQuery) use ($slug) {
            $tagQuery->where('slug', $slug);
        });
    }


    public function attribute($query, $attributeFilters)
    {
        foreach ($this->getAttributeIds($attributeFilters) as $index => $attributeId) {
            $query->join("product_attributes as pa_{$index}", 'products.id', '=', "pa_{$index}.product_id")
                ->whereRaw("pa_{$index}.attribute_id = {$attributeId} AND EXISTS (
                    SELECT *
                    FROM `product_attribute_values`
                    WHERE `pa_{$index}`.`id` = `product_attribute_values`.`product_attribute_id`
                    AND `attribute_value_id` in ({$this->getAttributeValueIds($attributeFilters)})
                )");
        }
    }


    public function variation($query, $variationFilters)
    {
        foreach ($variationFilters as $variationUid => $valueUids) {
            $valueUidsArray = is_array($valueUids) ? $valueUids : explode(',', $valueUids);
            $allMatchingValueUids = [];

            foreach ($valueUidsArray as $valueUid) {
                $label = \Modules\Variation\Entities\VariationValueTranslation::where('variation_value_id', function($q) use ($valueUid) {
                    $q->select('id')->from('variation_values')->where('uid', $valueUid)->limit(1);
                })->value('label');

                if ($label) {
                    $matchingUids = \Modules\Variation\Entities\VariationValue::whereHas('translations', function($q) use ($label) {
                        $q->where('label', $label);
                    })->pluck('uid')->toArray();
                    $allMatchingValueUids = array_merge($allMatchingValueUids, $matchingUids);
                } else {
                    $allMatchingValueUids[] = $valueUid;
                }
            }

            $allMatchingValueUids = array_unique($allMatchingValueUids);

            $query->whereHas('variants', function ($variantQuery) use ($allMatchingValueUids) {
                // Ensure variant has the selected variation value
                $variantQuery->where(function($q) use ($allMatchingValueUids) {
                    foreach ($allMatchingValueUids as $valueUid) {
                        $q->orWhere('uids', 'LIKE', "%{$valueUid}%");
                    }
                });

                // Ensure variant is in stock
                $variantQuery->where('in_stock', 1)
                    ->where(function($q) {
                        $q->where('manage_stock', 0)
                          ->orWhere(function($sq) {
                              $sq->where('manage_stock', 1)->where('qty', '>', 0);
                          });
                    });
            });
        }
    }


    private function sortTypeExists($sortType)
    {
        return in_array(strtolower($sortType), $this->sorts);
    }


    private function convertPrice($price)
    {
        return Money::inCurrentCurrency($price)->convertToDefaultCurrency()->amount();
    }


    private function getAttributeIds($attributeFilters)
    {
        return Attribute::whereIn('slug', array_keys($attributeFilters))->pluck('id');
    }


    private function getAttributeValueIds($attributeFilters)
    {
        return once(function () use ($attributeFilters) {
            return AttributeValue::whereTranslationIn('value', array_flatten($attributeFilters))
                ->pluck('id')
                ->implode(',') ?: 'null';
        });
    }
}

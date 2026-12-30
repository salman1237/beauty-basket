<?php

namespace Modules\Storefront;

use Illuminate\Support\Str;
use Modules\Category\Entities\Category;
use Modules\Product\Entities\Product;
use Modules\Product\Filters\Facets;

/** Shoe size chart next to the Size variation. Only products in Footwear (or a category below it) have it. */
class SizeChart
{
    public const COLUMNS = ['eu', 'uk', 'us', 'cm'];

    private const CATEGORY = 'footwear';


    /** @return array<int, array{eu: string, uk: string, us: string, cm: string}> the owner's chart, or the standard one */
    public static function rows(): array
    {
        $saved = setting('bb_size_chart');

        if (is_array($saved) && $saved) {
            return $saved;
        }

        return collect(config('size_chart.shoes'))
            ->map(fn ($row, $eu) => array_combine(self::COLUMNS, [(string) $eu, ...$row]))->values()->all();
    }


    /** @return int[] */
    public static function categoryIds(): array
    {
        return Category::idsWithin(self::CATEGORY);
    }


    public static function isShownFor(Product $product): bool
    {
        return $product->show_size_chart
            && $product->variations->contains(fn ($variation) => self::isSize($variation))
            && array_intersect($product->categories->modelKeys(), self::categoryIds()) !== [];
    }


    public static function isSize($variation): bool
    {
        return $variation->type === 'text' && in_array(mb_strtolower($variation->name), Facets::SIZE_NAMES, true);
    }


    /** The settings form sends one list per column; rows without an EU size are left out. */
    public static function fromForm($columns): ?array
    {
        $rows = [];

        foreach ((array) ($columns['eu'] ?? []) as $index => $eu) {
            $row = [];

            foreach (self::COLUMNS as $column) {
                $value = $columns[$column][$index] ?? '';
                $row[$column] = is_scalar($value) ? Str::limit(trim((string) $value), 20, '') : '';
            }

            if ($row['eu'] !== '') {
                $rows[] = $row;
            }
        }

        return array_slice($rows, 0, 40) ?: null;
    }
}

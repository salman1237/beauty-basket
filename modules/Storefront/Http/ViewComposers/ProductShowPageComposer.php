<?php

namespace Modules\Storefront\Http\ViewComposers;

use Illuminate\View\View;
use Spatie\SchemaOrg\Schema;
use Modules\Storefront\Banner;
use Modules\Storefront\Feature;
use Modules\Storefront\SizeChart;
use Illuminate\Support\Collection;
use Modules\Product\Entities\Product;
use Modules\Category\Entities\Category;
use Spatie\SchemaOrg\ItemAvailability;

class ProductShowPageComposer
{
    /**
     * Bind data to the view.
     *
     * @param View $view
     *
     * @return void
     */
    public function compose(View $view)
    {
        $product = $view->getData()['product'];

        $view->with([
            'features' => Feature::all(),
            'sizeChart' => SizeChart::isShownFor($product) ? SizeChart::rows() : [],
            'banner' => Banner::getProductPageBanner(),
            'productSchemaMarkup' => $this->schemaMarkup($product),
            'faqSchemaMarkup' => $this->faqSchemaMarkup($product),
            'categoryBreadcrumb' => $this->getCategoryBreadCrumb($this->withParents($product->categories)->nest()),
        ]);
    }


    private function schemaMarkup(Product $product)
    {
        return Schema::product()
            ->name($product->name)
            ->sku($product->sku)
            ->url($product->url())
            ->image($product->base_image->path)
            ->brand($this->brandSchema($product))
            ->description($product->short_description)
            ->aggregateRating($this->aggregateRatingSchema($product))
            ->offers($this->offersSchema($product));
    }


    private function faqSchemaMarkup(Product $product)
    {
        if ($product->faqs->isEmpty()) {
            return null;
        }

        return Schema::fAQPage()->mainEntity(
            $product->faqs->map(
                fn ($faq) => Schema::question()
                    ->name($faq->question)
                    ->acceptedAnswer(Schema::answer()->text($faq->answer))
            )->all()
        );
    }


    private function brandSchema(Product $product)
    {
        return Schema::brand()->name($product->brand->name);
    }


    private function aggregateRatingSchema(Product $product)
    {
        return Schema::aggregateRating()
            ->ratingValue($product->reviews()->avg('rating'))
            ->ratingCount($product->reviews()->count());
    }


    private function offersSchema(Product $product)
    {
        return Schema::offer()
            ->price(($product->variant ?? $product)->selling_price->convertToCurrentCurrency()->amount())
            ->priceCurrency(currency())
            ->availability($product->isInStock() ? ItemAvailability::InStock : ItemAvailability::OutOfStock)
            ->url($product->url());
    }


    /** Products are linked to their own category only; the breadcrumb starts at the main category. */
    private function withParents(Collection $categories): Collection
    {
        $ancestors = Category::ancestorIds();
        $ids = collect($categories->modelKeys())->flatMap(fn ($id) => [$id, ...($ancestors[$id] ?? [])])->unique();

        return Category::whereIn('id', $ids)->orderBy('position')->get();
    }


    private function getCategoryBreadCrumb(Collection $categories)
    {
        $breadcrumb = '';

        foreach ($categories as $category) {
            $breadcrumb .= "<li><a href='{$category->url()}'>{$category->name}</a></li>";

            if ($category->items->isNotEmpty()) {
                $breadcrumb .= $this->getCategoryBreadCrumb($category->items);
            }
        }

        return $breadcrumb;
    }
}

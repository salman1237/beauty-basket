<?php

namespace Modules\Product\Listeners;

use Modules\Product\Entities\Product;

class SaveProductFaqs
{
    /**
     * Sync the product's FAQ items from the admin form (current locale only).
     * Does nothing unless the request carries a `faqs` key.
     */
    public function handle(Product $product): void
    {
        if (! request()->has('faqs')) {
            return;
        }

        $items = collect(request('faqs'))
            ->filter(fn ($item) => filled($item['question'] ?? null) && filled($item['answer'] ?? null))
            ->values();

        $product->faqs()->whereNotIn('id', $items->pluck('id')->filter()->all())->delete();

        foreach ($items as $position => $item) {
            $faq = $product->faqs()->updateOrCreate(
                ['id' => $item['id'] ?? null],
                ['position' => $position]
            );

            $faq->fill(['question' => $item['question'], 'answer' => $item['answer']])->save();
        }
    }
}

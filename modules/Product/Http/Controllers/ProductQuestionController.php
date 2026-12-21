<?php

namespace Modules\Product\Http\Controllers;

use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductQuestion;

class ProductQuestionController
{
    public function store(int $id)
    {
        $product = Product::findOrFail($id);

        $data = request()->validate(['question' => ['required', 'string', 'min:5', 'max:500']]);

        ProductQuestion::create([
            'product_id' => $product->id,
            'user_id' => auth()->id(),
            'question' => $data['question'],
        ]);

        return redirect()->to(route('products.show', $product->slug) . '#qa')
            ->with('success', trans('storefront::product_qa.submitted'));
    }
}

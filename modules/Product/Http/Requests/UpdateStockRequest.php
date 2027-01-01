<?php

namespace Modules\Product\Http\Requests;

use Modules\Core\Http\Requests\Request;

class UpdateStockRequest extends Request
{
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'max:1000'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.received' => ['nullable', 'integer', 'between:1,100000', 'prohibits:items.*.count'],
            'items.*.count' => ['nullable', 'integer', 'between:0,1000000'],
            'items.*.cost' => ['nullable', 'numeric', 'decimal:0,2', 'between:0,10000000'],
        ];
    }


    public function messages(): array
    {
        return ['items.*.cost.decimal' => trans('product::stock.cost_decimals')] + parent::messages();
    }


    public function attributes(): array
    {
        return [
            'items.*.received' => trans('product::stock.received'),
            'items.*.count' => trans('product::stock.count'),
            'items.*.cost' => trans('product::stock.cost'),
        ];
    }
}

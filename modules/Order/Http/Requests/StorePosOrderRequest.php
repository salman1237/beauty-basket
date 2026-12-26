<?php

namespace Modules\Order\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Modules\Order\Entities\Order;
use Modules\Order\Rules\BangladeshMobile;

class StorePosOrderRequest extends FormRequest
{
    public const SOURCES = ['shop', 'facebook', 'whatsapp', 'phone', 'other'];
    public const PAYMENT_METHODS = ['cash', 'cod', 'bkash', 'nagad', 'card', 'bank_transfer'];
    public const STATUSES = [Order::COMPLETED, Order::PROCESSING, Order::PENDING];
    public const SHIPPING_METHODS = ['inside_dhaka', 'outside_dhaka'];


    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.variant_id' => ['nullable', 'integer'],
            'items.*.qty' => ['required', 'integer', 'min:1', 'max:9999'],
            'source' => ['required', Rule::in(self::SOURCES)],
            'payment_method' => ['required', Rule::in(self::PAYMENT_METHODS)],
            'status' => ['required', Rule::in(self::STATUSES)],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'shipping_method' => ['nullable', Rule::in(self::SHIPPING_METHODS)],
            'shipping_cost' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'customer_name' => ['nullable', 'required_with:shipping_method', 'string', 'max:150'],
            'customer_phone' => ['nullable', 'required_with:shipping_method', new BangladeshMobile],
            'district' => ['nullable', 'required_with:shipping_method', 'string', 'max:100'],
            'thana' => ['nullable', 'required_with:shipping_method', 'string', 'max:100'],
            'address' => ['nullable', 'required_with:shipping_method', 'string', 'max:190'],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }


    public function attributes(): array
    {
        return trans('order::pos.attributes');
    }


    public function messages(): array
    {
        return [
            'items.required' => trans('order::pos.errors.no_items'),
            'required_with' => trans('order::pos.errors.needed_for_delivery'),
        ];
    }
}

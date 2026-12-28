<?php

namespace Modules\Order\Http\Requests;

use Modules\Core\Http\Requests\Request;
use Modules\Order\Rules\BangladeshMobile;

class BookSteadfastRequest extends Request
{
    /**
     * Available attributes.
     *
     * @var string
     */
    protected $availableAttributes = 'order::steadfast.attributes';


    public function rules()
    {
        return [
            'recipient_name' => ['required', 'string', 'max:100'],
            'recipient_phone' => ['required', 'string', new BangladeshMobile],
            'recipient_address' => ['required', 'string', 'max:490'],
            // Never more than the order: a typing mistake would be collected from the customer.
            'cod_amount' => ['required', 'integer', 'min:0', 'max:' . (int) ceil($this->route('order')->total->amount())],
            'note' => ['nullable', 'string', 'max:480'],
        ];
    }
}

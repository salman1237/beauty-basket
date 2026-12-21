<?php

namespace Modules\Product\Entities;

use Modules\Support\Eloquent\Model;
use Modules\Support\Eloquent\Translatable;

class ProductFaq extends Model
{
    use Translatable;

    protected $fillable = ['product_id', 'position'];

    protected array $translatedAttributes = ['question', 'answer'];

    protected $with = ['translations'];


    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}

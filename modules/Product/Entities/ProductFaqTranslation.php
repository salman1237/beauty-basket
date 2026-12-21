<?php

namespace Modules\Product\Entities;

use Modules\Support\Eloquent\TranslationModel;

class ProductFaqTranslation extends TranslationModel
{
    public $timestamps = false;

    protected $fillable = ['question', 'answer'];
}

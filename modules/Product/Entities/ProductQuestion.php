<?php

namespace Modules\Product\Entities;

use Modules\User\Entities\User;
use Modules\Support\Eloquent\Model;

class ProductQuestion extends Model
{
    protected $fillable = ['product_id', 'user_id', 'question', 'answer', 'answered_at'];

    protected $casts = ['answered_at' => 'datetime'];


    public function product()
    {
        return $this->belongsTo(Product::class);
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }


    /** Only answered questions are public. */
    public function scopeAnswered($query)
    {
        return $query->whereNotNull('answered_at')->where('answer', '!=', '');
    }


    public function answerWith(string $answer): void
    {
        $this->update(['answer' => $answer, 'answered_at' => now()]);
    }
}

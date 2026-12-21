<?php

namespace Modules\Review\Entities;

use Illuminate\Http\Request;
use Modules\User\Entities\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Modules\Support\Eloquent\Model;
use Modules\Product\Entities\Product;
use Modules\Review\Admin\ReviewTable;

class Review extends Model
{
    /**
     * The attributes that aren't mass assignable.
     *
     * @var array
     */
    protected $guarded = [];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'is_approved' => 'boolean',
        'is_verified' => 'boolean',
        'photos' => 'array',
    ];

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
    protected $appends = ['rating_percent', 'status', 'created_at_formatted', 'photo_urls'];


    /** Count of approved reviews per star, always 5..1 (zeros included). */
    public static function histogram(Product $product): array
    {
        $counts = self::where('product_id', $product->id)
            ->select('rating', DB::raw('count(*) as c'))
            ->groupBy('rating')
            ->pluck('c', 'rating');

        return collect([5, 4, 3, 2, 1])->mapWithKeys(fn ($star) => [$star => (int) ($counts[$star] ?? 0)])->all();
    }


    /** A verified purchase: the logged-in reviewer has a paid-for order containing the product. */
    public static function isVerifiedBuyer(?int $userId, int $productId): bool
    {
        if (! $userId) {
            return false;
        }

        return DB::table('order_products')
            ->join('orders', 'orders.id', '=', 'order_products.order_id')
            ->where('orders.customer_id', $userId)
            ->where('order_products.product_id', $productId)
            ->whereNotIn('orders.status', ['canceled', 'refunded', 'pending_payment'])
            ->exists();
    }


    public function getPhotoUrlsAttribute(): array
    {
        return collect($this->photos ?? [])->map(fn ($p) => asset('storage/' . $p))->all();
    }


    public static function countAndAvgRating(Product $product)
    {
        return self::select(DB::raw('count(*) as count, avg(rating) as avg_rating'))
            ->where('product_id', $product->id)
            ->first();
    }


    /**
     * Perform any actions required after the model boots.
     *
     * @return void
     */
    protected static function booted()
    {
        static::addGlobalScope('approved', function ($query) {
            $query->where('is_approved', true);
        });
    }


    public function getAvgRatingAttribute($avgRating)
    {
        return $avgRating ?: 0;
    }


    public function getRatingPercentAttribute()
    {
        return ($this->rating / 5) * 100;
    }


    public function getStatusAttribute()
    {
        return $this->status();
    }


    public function status()
    {
        if ($this->is_approved) {
            return trans('review::statuses.approved');
        }

        return trans('review::statuses.unapproved');
    }


    public function getCreatedAtFormattedAttribute()
    {
        return $this->created_at->toFormattedDateString();
    }


    public function product()
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }


    public function reviewer()
    {
        return $this->belongsTo(User::class, 'reviewer_id');
    }


    /**
     * Get table data for the resource
     *
     * @param Request $request
     *
     * @return JsonResponse
     */
    public function table(Request $request)
    {
        $query = static::withoutGlobalScope('approved')
            ->with(['product' => function ($query) {
                $query->withoutGlobalScope('active');
            }])
            ->when($request->productId, function ($query) use ($request) {
                return $query->where('product_id', $request->productId);
            });

        return new ReviewTable($query);
    }
}

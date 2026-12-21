<?php

namespace Modules\FlashSale\Entities;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Str;
use Modules\Support\Money;
use Modules\Admin\Ui\AdminTable;
use Modules\Support\Eloquent\Model;
use Modules\Product\Entities\Product;
use Modules\Support\Eloquent\Translatable;

class FlashSale extends Model
{
    use Translatable;

    /**
     * Active flash sale.
     *
     * @var self
     */
    private static $active;

    private static ?Collection $live = null;

    private static ?array $slugs = null;
    /**
     * The attributes that are translatable.
     *
     * @var array
     */
    public $translatedAttributes = ['campaign_name'];
    /**
     * The relations to eager load on every query.
     *
     * @var array
     */
    protected $with = ['translations'];
    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = ['id'];


    /**
     * Set an active flash sale campaign.
     *
     * @param int $id
     *
     * @return void
     */
    public static function activeCampaign($id)
    {
        self::$active = function () use ($id) {
            return once(function () use ($id) {
                return self::withEligibleProducts()->where('id', $id)->firstOrNew([]);
            });
        };
    }


    /**
     * Live deal rows (pivots) across every campaign: end date today or later.
     * Cheapest first, so a product that is in two campaigns gets the better price.
     */
    public static function liveDeals(): Collection
    {
        return self::$live ??= FlashSaleProduct::query()
            ->whereDate('end_date', '>=', today())
            ->orderBy('price')
            ->get();
    }


    public static function flushLive(): void
    {
        self::$live = null;
        self::$slugs = null;
    }


    /**
     * Campaigns that currently have at least one live deal.
     */
    public static function liveCampaigns(): Collection
    {
        $ids = self::liveDeals()->pluck('flash_sale_id')->unique()->all();

        return $ids ? self::query()->whereIn('id', $ids)->orderBy('id')->get() : new Collection;
    }


    public static function findLiveBySlug(string $slug): ?self
    {
        return self::liveCampaigns()->first(fn (self $campaign) => $campaign->slug === $slug);
    }


    public function getSlugAttribute(): string
    {
        self::$slugs ??= self::query()->orderBy('id')->get()->reduce(function (array $slugs, self $campaign) {
            $base = Str::slug((string) $campaign->campaign_name) ?: 'deal';

            $slugs[$campaign->id] = in_array($base, $slugs, true) || $base === 'deal' ? "{$base}-{$campaign->id}" : $base;

            return $slugs;
        }, []);

        return self::$slugs[$this->id] ?? "deal-{$this->id}";
    }


    public function url(): string
    {
        return route('flash_deals.show', $this->slug);
    }


    /** Latest end date among this campaign's live deals. */
    public function getEndsAtAttribute(): ?Carbon
    {
        $max = self::liveDeals()->where('flash_sale_id', $this->id)->max('end_date');

        return $max ? Carbon::parse($max)->endOfDay() : null;
    }


    public function liveProducts(): \Illuminate\Database\Eloquent\Collection
    {
        return $this->products()
            ->forCard()
            ->whereDate('flash_sale_products.end_date', '>=', today())
            ->get();
    }


    public static function contains(Product $product)
    {
        return self::liveDeals()->contains('product_id', $product->id);
    }


    /**
     * Get the active flash sale.
     *
     * @param int $id
     *
     * @return self
     */
    public static function active()
    {
        if (is_callable(self::$active)) {
            return call_user_func(self::$active);
        }

        return new self;
    }


    public static function remainingQty(Product $product)
    {
        $flashSaleProduct = self::pivot($product);

        return $flashSaleProduct->qty - $flashSaleProduct->sold;
    }


    public static function pivot(Product $product)
    {
        return self::liveDeals()->firstWhere('product_id', $product->id);
    }


    /**
     * Perform any actions required after the model boots.
     *
     * @return void
     */
    protected static function booted()
    {
        static::saved(function ($flashSale) {
            self::flushLive();

            if (!empty(request()->has('products'))) {
                $flashSale->saveProducts(request('products'));
            }
        });
    }


    public function saveProducts($products)
    {
        $this->products()->sync(
            $this->buildProductPivots($products)
        );

        self::flushLive();
    }


    public function products()
    {
        return $this->belongsToMany(Product::class, 'flash_sale_products')
            ->using(FlashSaleProduct::class)
            ->withPivot(['id', 'end_date', 'price', 'qty'])
            ->orderBy('position');
    }


    public function scopeWithEligibleProducts($query)
    {
        $query->with(['products' => function ($query) {
            $query->forCard()->wherePivot('end_date', '<>', null);
        }]);
    }


    public function getPriceAttribute($price)
    {
        return Money::inDefaultCurrency($price);
    }


    public function table()
    {
        return new AdminTable($this->query());
    }


    private function buildProductPivots($products)
    {
        return collect($products)->values()->mapWithKeys(function ($attributes, $index) {
            return [$attributes['product_id'] => [
                'end_date' => $attributes['end_date'],
                'price' => $attributes['price'],
                'qty' => $attributes['qty'],
                'position' => $index,
            ]];
        });
    }
}

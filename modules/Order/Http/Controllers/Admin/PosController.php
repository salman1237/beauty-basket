<?php

namespace Modules\Order\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Order\Http\Requests\StorePosOrderRequest;
use Modules\Order\Services\PosOrderService;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductVariant;

class PosController
{
    public function index()
    {
        return view('order::admin.pos.index', [
            'config' => [
                'urls' => [
                    'products' => route('admin.pos.products'),
                    'store' => route('admin.pos.store'),
                    'districts' => route('bd.districts.index'),
                    'thanas' => route('bd.districts.thanas', ['district' => '__ID__']),
                ],
                'shippingCosts' => [
                    'inside_dhaka' => (float) (setting('inside_dhaka_cost') ?? 0),
                    'outside_dhaka' => (float) (setting('outside_dhaka_cost') ?? 0),
                ],
                'currency' => currency_symbol(setting('default_currency')),
                'failed' => trans('order::pos.errors.failed'),
            ],
        ]);
    }


    /** Products for the picker: the newest ones, or those whose name or SKU matches the search. */
    public function products(Request $request): JsonResponse
    {
        $search = mb_substr(trim((string) $request->query('query')), 0, 100);
        $like = '%' . addcslashes($search, '%_\\') . '%';

        $products = Product::with(['files', 'variants.files'])
            ->when($search !== '', function ($query) use ($like) {
                $query->where(function ($query) use ($like) {
                    $query->where('sku', 'like', $like)
                        ->orWhereHas('translations', fn ($q) => $q->withoutGlobalScope('locale')->where('name', 'like', $like))
                        ->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', $like));
                });
            })
            ->latest('id')
            ->limit(24)
            ->get();

        return response()->json($products->map(fn (Product $product) => $this->item($product) + [
            'name' => $product->name,
            'variants' => $product->variants
                ->sortBy('position')
                ->map(fn (ProductVariant $variant) => $this->item($variant, $product) + ['name' => $variant->name])
                ->values(),
        ]));
    }


    public function store(StorePosOrderRequest $request, PosOrderService $orders): JsonResponse
    {
        $order = $orders->create($request->validated());

        session()->flash('success', trans('order::pos.created', ['id' => $order->id]));

        return response()->json(['redirect' => route('admin.orders.show', $order)]);
    }


    /** `stock` is null when the quantity of the item is not tracked. */
    private function item(Product|ProductVariant $item, ?Product $parent = null): array
    {
        return [
            'id' => $item->id,
            'sku' => $item->sku,
            'price' => $item->selling_price->amount(),
            'image' => $item->base_image->path ?: $parent?->base_image->path,
            'stock' => $item->isInStock() ? ($item->manage_stock ? (int) $item->qty : null) : 0,
        ];
    }
}

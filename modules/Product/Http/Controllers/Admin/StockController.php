<?php

namespace Modules\Product\Http\Controllers\Admin;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductVariant;
use Modules\Product\Http\Requests\UpdateStockRequest;
use Modules\Product\Services\Stock;

/** One page to enter the stock and the buying price of every product, size and shade. */
class StockController
{
    private const FILTERS = ['untracked', 'no_cost', 'low', 'out'];


    public function index()
    {
        return view('product::admin.stock.index', [
            'filters' => self::FILTERS,
            'config' => [
                'urls' => [
                    'items' => route('admin.stock.items'),
                    'update' => route('admin.stock.update'),
                    'history' => route('admin.stock.history'),
                ],
                'canEdit' => auth()->user()->hasAccess('admin.stock.edit'),
                'currency' => currency_symbol(setting('default_currency')),
                'messages' => trans('product::stock.messages'),
            ],
        ]);
    }


    public function items(Request $request): JsonResponse
    {
        $words = array_slice(preg_split('/\s+/u', trim((string) $request->query('query')), -1, PREG_SPLIT_NO_EMPTY), 0, 8);
        $filter = in_array($request->query('filter'), self::FILTERS, true) ? $request->query('filter') : null;

        $products = Product::withoutGlobalScope('active')
            ->with(['files', 'variants' => fn ($query) => $query->orderBy('position')])
            // Every word has to be found, in any order.
            ->where(function ($query) use ($words) {
                foreach ($words as $word) {
                    $like = '%' . addcslashes($word, '%_\\') . '%';

                    $query->where(fn ($query) => $query->where('sku', 'like', $like)
                        ->orWhereHas('translations', fn ($q) => $q->withoutGlobalScope('locale')->where('name', 'like', $like))
                        ->orWhereHas('variants', fn ($q) => $q->where('sku', 'like', $like)));
                }
            })
            ->when($filter, function ($query) use ($filter) {
                $query->where(function ($query) use ($filter) {
                    $query->whereHas('variants', fn ($q) => $this->filter($q, $filter))
                        ->orWhere(fn ($q) => $this->filter($q->whereDoesntHave('variants'), $filter));
                });
            })
            ->latest('id')
            ->paginate(15);

        return response()->json([
            'products' => collect($products->items())->map(fn (Product $product) => $this->item($product) + [
                'name' => $product->name,
                'image' => $product->base_image->path,
                'url' => route('admin.products.edit', $product->id),
                'variants' => $product->variants->map(fn (ProductVariant $variant) => $this->item($variant) + ['name' => $variant->name])->values(),
            ]),
            'page' => $products->currentPage(),
            'pages' => $products->lastPage(),
            'total' => $products->total(),
        ]);
    }


    public function update(UpdateStockRequest $request, Stock $stock): JsonResponse
    {
        DB::transaction(function () use ($request, $stock) {
            foreach ($request->validated()['items'] as $item) {
                $stock->update(
                    $item['product_id'],
                    $item['variant_id'] ?? null,
                    isset($item['received']) ? (int) $item['received'] : null,
                    isset($item['count']) ? (int) $item['count'] : null,
                    isset($item['cost']) ? (string) $item['cost'] : null,
                );
            }
        });

        return response()->json(['message' => trans('product::stock.messages.saved')]);
    }


    public function history(Request $request)
    {
        $reason = in_array($request->query('reason'), Stock::REASONS, true) ? $request->query('reason') : null;

        $movements = DB::table('stock_movements as m')
            ->leftJoin('product_variants as v', 'v.id', '=', 'm.product_variant_id')
            ->leftJoin('users as u', 'u.id', '=', 'm.user_id')
            ->when((int) $request->query('product'), fn ($query, $id) => $query->where('m.product_id', $id))
            ->when((int) $request->query('variant'), fn ($query, $id) => $query->where('m.product_variant_id', $id))
            ->when($reason, fn ($query) => $query->where('m.reason', $reason))
            ->orderByDesc('m.id')
            ->select('m.*', 'v.name as variant', 'u.first_name', 'u.last_name')
            ->paginate(30)->withQueryString();

        return view('product::admin.stock.history', [
            'movements' => $movements,
            'products' => Product::withoutGlobalScope('active')->withTrashed()->whereIn('id', $movements->pluck('product_id'))->get()->keyBy('id'),
            'reason' => $reason,
            'product' => Product::withoutGlobalScope('active')->withTrashed()->find((int) $request->query('product')),
        ]);
    }


    /** `stock` and `cost` are null when they were never entered. */
    private function item(Product|ProductVariant $item): array
    {
        return [
            'id' => $item->id,
            'sku' => $item->sku,
            'stock' => $item->manage_stock ? (int) $item->qty : null,
            'cost' => $item->cost_price === null ? null : (float) $item->cost_price,
            'price' => $item->selling_price?->amount(),
        ];
    }


    private function filter($query, string $filter)
    {
        return match ($filter) {
            'untracked' => $query->where('manage_stock', false),
            'no_cost' => $query->whereNull('cost_price'),
            'low' => $query->where('manage_stock', true)->where('qty', '<=', (int) setting('low_stock_threshold', 10)),
            'out' => $query->where('manage_stock', true)->where('qty', '<=', 0),
        };
    }
}

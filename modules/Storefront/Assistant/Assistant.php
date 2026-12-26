<?php

namespace Modules\Storefront\Assistant;

use Illuminate\Support\Facades\Http;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductFaq;

/**
 * Shopping assistant. It only ever sees catalogue + FAQ text and the visitor's question: no account, order or
 * contact data is read or sent. With no API key it answers from catalogue search alone (no external call).
 */
class Assistant
{
    public static function enabled(): bool
    {
        return (bool) config('services.assistant.enabled');
    }


    /** @return array{answer: string, products: array<int, array{name: string, url: string, price: string}>, source: string} */
    public static function ask(string $question): array
    {
        $question = trim(mb_substr($question, 0, 300));
        $products = self::findProducts($question);
        $faqs = self::findFaqs($question);

        $answer = null;

        if (config('services.assistant.key')) {
            $answer = self::askClaude($question, $products, $faqs);
        }

        return [
            'answer' => $answer ?? self::fallbackAnswer($products, $faqs),
            'products' => $products,
            'source' => $answer ? 'ai' : 'catalogue',
        ];
    }


    public static function tokens(string $question): array
    {
        $words = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($question), -1, PREG_SPLIT_NO_EMPTY);

        $stop = ['the', 'for', 'and', 'with', 'you', 'are', 'what', 'which', 'how', 'can', 'this', 'that', 'have', 'does', 'any', 'your', 'about', 'there', 'tell'];

        return array_values(array_unique(array_filter($words, fn ($w) => mb_strlen($w) >= 3 && ! in_array($w, $stop, true))));
    }


    public static function findProducts(string $question, int $limit = 5): array
    {
        $tokens = self::tokens($question);

        if (! $tokens) {
            return [];
        }

        $query = Product::query()->where('is_active', true);

        $query->where(function ($q) use ($tokens) {
            foreach ($tokens as $token) {
                $like = '%' . addcslashes($token, '%_\\') . '%';
                $q->orWhereHas('translations', fn ($t) => $t->where('name', 'like', $like)->orWhere('short_description', 'like', $like))
                    ->orWhereHas('brand.translations', fn ($t) => $t->where('name', 'like', $like))
                    ->orWhereHas('categories.translations', fn ($t) => $t->where('name', 'like', $like));
            }
        });

        return $query->limit($limit)->get()->map(fn (Product $p) => [
            'name' => $p->name,
            'url' => \Illuminate\Support\Facades\Route::has('products.show') ? route('products.show', $p->slug) : url('products/' . $p->slug),
            'price' => $p->selling_price->format(),
        ])->all();
    }


    public static function findFaqs(string $question, int $limit = 3): array
    {
        $tokens = self::tokens($question);

        if (! $tokens) {
            return [];
        }

        return ProductFaq::query()
            ->whereHas('translations', function ($t) use ($tokens) {
                foreach ($tokens as $token) {
                    $like = '%' . addcslashes($token, '%_\\') . '%';
                    $t->orWhere('question', 'like', $like)->orWhere('answer', 'like', $like);
                }
            })
            ->limit($limit)
            ->get()
            ->map(fn ($f) => ['q' => $f->question, 'a' => $f->answer])
            ->all();
    }


    /** Static store facts the assistant may quote (delivery and returns). */
    public static function storeFacts(): string
    {
        return trans('storefront::assistant.facts', [
            'free_over' => number_format((float) setting('free_shipping_min_amount', 2000)),
        ]);
    }


    private static function fallbackAnswer(array $products, array $faqs): string
    {
        if ($faqs) {
            return $faqs[0]['q'] . ' ' . $faqs[0]['a'];
        }

        if ($products) {
            return trans('storefront::assistant.found_products');
        }

        return trans('storefront::assistant.no_match') . ' ' . self::handoff();
    }


    public static function handoff(): string
    {
        $phone = setting('store_phone');

        return $phone ? trans('storefront::assistant.handoff', ['phone' => $phone]) : '';
    }


    private static function askClaude(string $question, array $products, array $faqs): ?string
    {
        $context = "STORE FACTS:\n" . self::storeFacts() . "\n\nPRODUCTS:\n"
            . collect($products)->map(fn ($p) => "- {$p['name']} ({$p['price']})")->implode("\n")
            . "\n\nFAQS:\n"
            . collect($faqs)->map(fn ($f) => "Q: {$f['q']}\nA: {$f['a']}")->implode("\n");

        $system = "You are the shopping assistant of " . setting('store_name') . ", a Bangladesh store for cosmetics, skincare and shoes. "
            . "Answer in the language of the question (English or Bangla), in at most 3 short sentences, using ONLY the context below. "
            . "If the context does not contain the answer, say you are not sure and suggest contacting the store. "
            . "Never invent prices, ingredients or medical claims.\n\n" . $context;

        try {
            $response = Http::timeout(15)->withHeaders([
                'x-api-key' => config('services.assistant.key'),
                'anthropic-version' => '2023-06-01',
            ])->post('https://api.anthropic.com/v1/messages', [
                'model' => config('services.assistant.model'),
                'max_tokens' => 300,
                'system' => $system,
                'messages' => [['role' => 'user', 'content' => $question]],
            ]);

            $text = $response->json('content.0.text');

            return $response->successful() && is_string($text) && $text !== '' ? $text : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}

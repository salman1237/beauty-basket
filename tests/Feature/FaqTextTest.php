<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Brand\Entities\Brand;
use Modules\Storefront\FaqText;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('parses admin FAQ text into question/answer pairs', function () {
    $items = FaqText::parse("Q: First?\nA: One.\n\nQ: Second?\nA: Two\nstill two.\n\nQ: Orphan question without answer\n");

    expect($items)->toHaveCount(2)
        ->and($items[0])->toBe(['question' => 'First?', 'answer' => 'One.'])
        ->and($items[1]['answer'])->toBe("Two\nstill two.")
        ->and(FaqText::parse(null))->toBe([])
        ->and(FaqText::parse('no markers here'))->toBe([]);
});

it('saves SEO text and FAQ text per locale on a brand', function () {
    $brand = Brand::create([
        'slug' => 'seo-test-' . uniqid(), 'is_active' => 1,
        'en' => ['name' => 'SEO Brand', 'seo_text' => 'English text', 'faq_text' => "Q: a?\nA: b"],
        'bn' => ['name' => 'এসইও', 'seo_text' => 'বাংলা টেক্সট', 'faq_text' => "Q: ক?\nA: খ"],
    ]);

    expect(DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'bn'])->value('seo_text'))->toBe('বাংলা টেক্সট')
        ->and(FaqText::parse(DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'en'])->value('faq_text')))->toHaveCount(1);
});

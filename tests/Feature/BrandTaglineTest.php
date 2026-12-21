<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Brand\Entities\Brand;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('stores a translatable tagline on a brand', function () {
    $brand = Brand::create([
        'slug' => 'tagline-test-' . uniqid(), 'is_active' => 1,
        'en' => ['name' => 'Tag Brand', 'tagline' => 'Glow all day'],
        'bn' => ['name' => 'ট্যাগ ব্র্যান্ড', 'tagline' => 'সারাদিন উজ্জ্বল'],
    ]);

    expect(DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'en'])->value('tagline'))->toBe('Glow all day')
        ->and(DB::table('brand_translations')->where(['brand_id' => $brand->id, 'locale' => 'bn'])->value('tagline'))->toBe('সারাদিন উজ্জ্বল');
});

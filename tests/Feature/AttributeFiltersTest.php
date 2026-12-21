<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Category\Entities\Category;
use Modules\Attribute\Entities\Attribute;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('seeds the beauty attribute sets idempotently', function () {
    expect(Artisan::call('beauty-basket:attributes'))->toBe(0);
    expect(Artisan::call('beauty-basket:attributes'))->toBe(0);

    foreach (['skin-type', 'skin-concern', 'finish', 'gender', 'origin'] as $slug) {
        expect(DB::table('attributes')->where('slug', $slug)->where('is_filterable', 1)->count())->toBe(1);
    }

    expect(DB::table('attribute_values')->count())->toBeGreaterThanOrEqual(30);
});

it('links the attributes to categories so the listing filter query finds them', function () {
    $root = Category::create(['position' => 1, 'is_active' => 1, 'is_searchable' => 1, 'en' => ['name' => 'Skin Root']]);
    $child = Category::create(['parent_id' => $root->id, 'position' => 1, 'is_active' => 1, 'is_searchable' => 1, 'en' => ['name' => 'Serums Test']]);

    expect(Artisan::call('beauty-basket:attributes'))->toBe(0);

    // the same query ProductSearch::getAttributes() runs for a category listing
    $slugs = Attribute::with('values')
        ->where('is_filterable', true)
        ->whereHas('categories', fn ($q) => $q->whereIn('id', [$child->id]))
        ->pluck('slug');

    expect($slugs)->toContain('skin-type', 'skin-concern', 'finish', 'gender', 'origin');
});

<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Modules\Product\Entities\Product;
use Modules\Product\Entities\ProductQuestion;

uses(Tests\TestCase::class, DatabaseTransactions::class);

it('only exposes answered questions publicly', function () {
    $product = Product::query()->firstOrFail();
    $userId = \DB::table('users')->value('id');

    $open = ProductQuestion::create(['product_id' => $product->id, 'user_id' => $userId, 'question' => 'Is it vegan?']);
    $done = ProductQuestion::create(['product_id' => $product->id, 'user_id' => $userId, 'question' => 'Is it SPF 50?']);
    $done->answerWith('Yes, SPF 50.');

    $public = $product->answeredQuestions()->pluck('id')->all();

    expect($public)->toContain($done->id)->not->toContain($open->id);
    expect($done->fresh()->answered_at)->not->toBeNull();
});

it('registers admin permissions for questions', function () {
    $perms = require base_path('modules/Product/Config/permissions.php');
    expect($perms['admin.product_questions'])->toHaveKeys(['index', 'edit', 'destroy']);
});

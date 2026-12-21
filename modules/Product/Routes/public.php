<?php

use Illuminate\Support\Facades\Route;

Route::get('products', 'ProductController@index')->name('products.index');

Route::get('products/{slug}', 'ProductController@show')->name('products.show');

Route::get('products/{slug}/quick-view', 'ProductQuickViewController@show')->name('products.quick_view');

Route::post('products/{id}/price', 'ProductPriceController@show')->name('products.price.show');

Route::get('suggestions', 'SuggestionController@index')->name('suggestions.index');

Route::post('products/{id}/questions', 'ProductQuestionController@store')
    ->name('products.questions.store')
    ->middleware(['auth', 'throttle:5,1', \Spatie\Honeypot\ProtectAgainstSpam::class]);

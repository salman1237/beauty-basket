<?php

use Illuminate\Support\Facades\Route;

Route::get('products', [
    'as' => 'admin.products.index',
    'uses' => 'ProductController@index',
    'middleware' => 'can:admin.products.index',
]);

Route::get(
    'products/create',
    [
        'as' => 'admin.products.create',
        'uses' => 'ProductController@create',
        'middleware' => 'can:admin.products.create',
    ]
);

Route::post('products', [
    'as' => 'admin.products.store',
    'uses' => 'ProductController@store',
    'middleware' => 'can:admin.products.create',
]);

Route::get('products/{id}/edit', [
    'as' => 'admin.products.edit',
    'uses' => 'ProductController@edit',
    'middleware' => 'can:admin.products.edit',
]);

Route::put('products/{id}', [
    'as' => 'admin.products.update',
    'uses' => 'ProductController@update',
    'middleware' => 'can:admin.products.edit',
]);

Route::delete('products/{ids}', [
    'as' => 'admin.products.destroy',
    'uses' => 'ProductController@destroy',
    'middleware' => 'can:admin.products.destroy',
]);

Route::get('products/index/table', [
    'as' => 'admin.products.table',
    'uses' => 'ProductController@table',
    'middleware' => 'can:admin.products.index',
]);

Route::get('product-questions', [
    'as' => 'admin.product_questions.index',
    'uses' => 'ProductQuestionController@index',
    'middleware' => 'can:admin.product_questions.index',
]);

Route::put('product-questions/{id}', [
    'as' => 'admin.product_questions.update',
    'uses' => 'ProductQuestionController@update',
    'middleware' => 'can:admin.product_questions.edit',
]);

Route::delete('product-questions/{id}', [
    'as' => 'admin.product_questions.destroy',
    'uses' => 'ProductQuestionController@destroy',
    'middleware' => 'can:admin.product_questions.destroy',
]);

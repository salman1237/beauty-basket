<?php

use Illuminate\Support\Facades\Route;

Route::get('orders', [
    'as' => 'admin.orders.index',
    'uses' => 'OrderController@index',
    'middleware' => 'can:admin.orders.index',
]);

Route::get('orders/{id}', [
    'as' => 'admin.orders.show',
    'uses' => 'OrderController@show',
    'middleware' => 'can:admin.orders.show',
]);

Route::get('orders/index/table', [
    'as' => 'admin.orders.table',
    'uses' => 'OrderController@table',
    'middleware' => 'can:admin.orders.index',
]);

Route::put('orders/{order}/status', [
    'as' => 'admin.orders.status.update',
    'uses' => 'OrderStatusController@update',
    'middleware' => 'can:admin.orders.edit',
]);

Route::put('orders/{order}/tracking', [
    'as' => 'admin.orders.tracking.update',
    'uses' => 'OrderTrackingController@update',
    'middleware' => 'can:admin.orders.edit',
]);

Route::post('orders/{order}/steadfast', [
    'as' => 'admin.orders.steadfast.store',
    'uses' => 'SteadfastController@store',
    'middleware' => 'can:admin.orders.edit',
]);

Route::post('orders/{order}/steadfast/refresh', [
    'as' => 'admin.orders.steadfast.refresh',
    'uses' => 'SteadfastController@refresh',
    'middleware' => 'can:admin.orders.edit',
]);

// Ten wrong keys in five minutes lock the merchant out of Steadfast for an hour.
Route::post('steadfast/test', [
    'as' => 'admin.steadfast.test',
    'uses' => 'SteadfastController@test',
    'middleware' => ['can:admin.settings.edit', 'throttle:6,5'],
]);

Route::post('orders/{order}/email', [
    'as' => 'admin.orders.email.store',
    'uses' => 'OrderEmailController@store',
    'middleware' => 'can:admin.orders.show',
]);

Route::get('orders/{order}/print', [
    'as' => 'admin.orders.print.show',
    'uses' => 'OrderPrintController@show',
    'middleware' => 'can:admin.orders.show',
]);

Route::get('pos', [
    'as' => 'admin.pos.index',
    'uses' => 'PosController@index',
    'middleware' => 'can:admin.orders.create',
]);

Route::get('pos/products', [
    'as' => 'admin.pos.products',
    'uses' => 'PosController@products',
    'middleware' => 'can:admin.orders.create',
]);

Route::post('pos', [
    'as' => 'admin.pos.store',
    'uses' => 'PosController@store',
    'middleware' => 'can:admin.orders.create',
]);

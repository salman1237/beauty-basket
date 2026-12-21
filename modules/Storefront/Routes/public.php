<?php

use Illuminate\Support\Facades\Route;

Route::get('storefront/featured-categories/{categoryNumber}/products', 'FeaturedCategoryProductController@index')->name('storefront.featured_category_products.index');
Route::get('storefront/tab-products/sections/{sectionNumber}/tabs/{tabNumber}', 'TabProductController@index')->name('storefront.tab_products.index');
Route::get('storefront/product-grid/tabs/{tabNumber}', 'ProductGridController@index')->name('storefront.product_grid.index');
Route::get('storefront/flash-sale-products', 'FlashSaleProductController@index')->name('storefront.flash_sale_products.index');
Route::get('storefront/vertical-products/{columnNumber}', 'VerticalProductController@index')->name('storefront.vertical_products.index');

Route::delete('storefront/newsletter-popup', 'NewsletterPopup@destroy')->name('storefront.newsletter_popup.destroy');

Route::delete('storefront/cookie-bar', 'CookieBarController@destroy')->name('storefront.cookie_bar.destroy');

// BD Location API routes for checkout
Route::get('bd-districts', 'BdLocationController@districts')->name('bd.districts.index');
Route::get('bd-districts/{district}/thanas', 'BdLocationController@thanas')->name('bd.districts.thanas');

// Flash-deal campaigns (F09)
Route::get('offers', 'FlashDealController@index')->name('offers.index');
Route::get('flash-deals/{slug}', 'FlashDealController@show')->name('flash_deals.show');

// Order tracking (F14): look up by order number + phone, rate limited, generic not-found
Route::get('track-order', 'OrderTrackingController@create')->name('track_order.create');
Route::post('track-order', 'OrderTrackingController@show')->name('track_order.show')->middleware(['throttle:10,1', \Spatie\Honeypot\ProtectAgainstSpam::class]);

// Shopping assistant (F21): disabled by default, rate limited, reads catalogue/FAQ text only
Route::post('assistant/ask', 'AssistantController@ask')->name('assistant.ask')->middleware('throttle:15,1');

<?php

use Illuminate\Support\Facades\Route;

Route::get('reports', [
    'as' => 'admin.reports.index',
    'uses' => 'ReportController@index',
    'middleware' => 'can:admin.reports.index',
]);

Route::get('reports/low-stock', [
    'as' => 'admin.reports.low_stock',
    'uses' => 'InventoryReportController@lowStock',
    'middleware' => 'can:admin.reports.index',
]);

Route::get('reports/near-expiry', [
    'as' => 'admin.reports.near_expiry',
    'uses' => 'InventoryReportController@nearExpiry',
    'middleware' => 'can:admin.reports.index',
]);

Route::get('reports/profit', [
    'as' => 'admin.reports.profit',
    'uses' => 'ProfitReportController@index',
    'middleware' => 'can:admin.reports.profit',
]);

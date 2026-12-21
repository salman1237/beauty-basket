<?php

use Illuminate\Support\Facades\Route;

Route::get('appointments', [
    'as' => 'admin.appointments.index',
    'uses' => 'AppointmentController@index',
    'middleware' => 'can:admin.appointments.index',
]);

Route::put('appointments/{id}', [
    'as' => 'admin.appointments.update',
    'uses' => 'AppointmentController@update',
    'middleware' => 'can:admin.appointments.edit',
]);

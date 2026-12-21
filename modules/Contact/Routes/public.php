<?php

use Illuminate\Support\Facades\Route;
use Spatie\Honeypot\ProtectAgainstSpam;

Route::get('contact', 'ContactController@create')->name('contact.create');
Route::post('contact', 'ContactController@store')
    ->name('contact.store')
    ->middleware(ProtectAgainstSpam::class);

Route::get('appointments/new', 'AppointmentController@create')->name('appointments.create');
Route::post('appointments', 'AppointmentController@store')
    ->name('appointments.store')
    ->middleware(['throttle:5,1', ProtectAgainstSpam::class]);

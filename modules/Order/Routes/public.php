<?php

use Illuminate\Support\Facades\Route;

// Called by Steadfast's servers with a bearer token, so there is no session or CSRF token.
Route::post('webhooks/steadfast', 'SteadfastWebhookController@store')
    ->name('webhooks.steadfast')
    ->middleware('throttle:600,1')
    ->withoutMiddleware(\FleetCart\Http\Middleware\VerifyCsrfToken::class);

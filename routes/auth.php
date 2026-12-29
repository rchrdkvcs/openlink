<?php

use App\Http\Controllers\Auth\OAuthController;
use Illuminate\Support\Facades\Route;

Route::get('auth/{provider}/redirect', [OAuthController::class, 'redirect'])
    ->middleware('throttle:oauth')
    ->whereIn('provider', ['google', 'discord'])
    ->name('oauth.redirect');

Route::match(['get', 'post'], 'auth/{provider}/callback', [OAuthController::class, 'callback'])
    ->middleware('throttle:oauth')
    ->whereIn('provider', ['google', 'discord'])
    ->name('oauth.callback');

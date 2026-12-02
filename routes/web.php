<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Track an order (reference + phone).
Route::get('/track', [TrackController::class, 'show'])->name('track');
Route::post('/track', [TrackController::class, 'lookup'])->middleware('throttle:10,1')->name('track.lookup');

// Customer sign-in: Google only.
Route::get('/auth', [SessionController::class, 'create'])->name('login');
Route::get('/auth/google', [GoogleController::class, 'redirect'])->name('google.redirect');
Route::get('/auth/google/callback', [GoogleController::class, 'callback'])->name('google.callback');
Route::post('/logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

// My account.
Route::middleware('auth')->group(function () {
    Route::get('/account', [AccountController::class, 'show'])->name('account');
    Route::post('/account/profile', [AccountController::class, 'updateProfile'])->name('account.profile');
});

// Pages still to be built (see the build plan). Each phase replaces its line.
Route::view('/order', 'coming-soon', ['page' => 'Order a box'])->name('order');   // Phase 2
Route::view('/blog', 'coming-soon', ['page' => 'Messy Look'])->name('blog');       // Phase 6

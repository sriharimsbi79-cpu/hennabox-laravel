<?php

use App\Http\Controllers\HomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Pages still to be built (see the build plan). Each phase replaces its line.
Route::view('/order', 'coming-soon', ['page' => 'Order a box'])->name('order');   // Phase 2
Route::view('/track', 'coming-soon', ['page' => 'Track your order'])->name('track'); // Phase 3
Route::view('/auth', 'coming-soon', ['page' => 'Sign in'])->name('auth');          // Phase 3
Route::view('/blog', 'coming-soon', ['page' => 'Messy Look'])->name('blog');       // Phase 6

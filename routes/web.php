<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\GoogleController;
use App\Http\Controllers\Auth\SessionController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\SeoController;
use App\Http\Controllers\TrackController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');

// Messy Look blog (Markdown files in resources/blog).
Route::get('/blog', [BlogController::class, 'index'])->name('blog');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('blog.show');

// For search engines.
Route::get('/robots.txt', [SeoController::class, 'robots'])->name('robots');
Route::get('/sitemap.xml', [SeoController::class, 'sitemap'])->name('sitemap');

// Order a box. Placing the order needs Google sign-in (guests' choices are kept).
Route::get('/order', [OrderController::class, 'create'])->name('order');
Route::post('/order', [OrderController::class, 'store'])->middleware('throttle:10,1')->name('order.store');
Route::post('/order/coupon', [OrderController::class, 'coupon'])->middleware('throttle:20,1')->name('order.coupon');
Route::get('/order/{ref}', [OrderController::class, 'ticket'])->middleware('auth')->name('order.ticket');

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

/*
|--------------------------------------------------------------------------
| Admin panel (/admin)
|--------------------------------------------------------------------------
| Owner = admin with no store (sees everything). Store admin = one store's
| orders and stock only. Owner-only pages use the 'owner' middleware.
*/
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [Admin\LoginController::class, 'create'])->name('login');
    Route::post('/login', [Admin\LoginController::class, 'store'])->name('login.store');
    Route::post('/logout', [Admin\LoginController::class, 'destroy'])->name('logout');

    Route::get('/forgot-password', [Admin\PasswordController::class, 'request'])->name('password.request');
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/forgot-password', [Admin\PasswordController::class, 'email'])->name('password.email');
        Route::post('/reset-password', [Admin\PasswordController::class, 'update'])->name('password.update');
    });

    Route::middleware('admin')->group(function () {
        Route::get('/', Admin\DashboardController::class)->name('dashboard');
        Route::post('/store-filter', [Admin\StaffController::class, 'pickStore'])->name('store-filter');

        Route::get('/orders', [Admin\OrderController::class, 'index'])->name('orders');
        Route::post('/orders/{order}/advance', [Admin\OrderController::class, 'advance'])->name('orders.advance');
        Route::post('/orders/{order}/cancel', [Admin\OrderController::class, 'cancel'])->name('orders.cancel');
        Route::post('/orders/{order}/paid', [Admin\OrderController::class, 'markPaid'])->name('orders.paid');
        Route::post('/orders/{order}/refunded', [Admin\OrderController::class, 'markRefunded'])->name('orders.refunded');

        Route::get('/soak', [Admin\SoakController::class, 'index'])->name('soak');
        Route::post('/soak/start', [Admin\SoakController::class, 'startGroup'])->name('soak.start');

        Route::get('/payments', [Admin\PaymentController::class, 'index'])->name('payments');
        Route::get('/payments/export', [Admin\PaymentController::class, 'export'])->name('payments.export');

        Route::get('/stock', [Admin\StockController::class, 'index'])->name('stock');

        Route::middleware('owner')->group(function () {
            Route::post('/stock/add', [Admin\StockController::class, 'add'])->name('stock.add');
            Route::post('/stock/send', [Admin\StockController::class, 'send'])->name('stock.send');
            Route::post('/stock/correct', [Admin\StockController::class, 'correct'])->name('stock.correct');

            Route::get('/stores', [Admin\StoreController::class, 'index'])->name('stores');
            Route::post('/stores', [Admin\StoreController::class, 'store'])->name('stores.store');
            Route::put('/stores/{store}', [Admin\StoreController::class, 'update'])->name('stores.update');
            Route::delete('/stores/{store}', [Admin\StoreController::class, 'destroy'])->name('stores.destroy');

            Route::get('/shades', [Admin\ShadeController::class, 'index'])->name('shades');
            Route::post('/shades', [Admin\ShadeController::class, 'store'])->name('shades.store');
            Route::put('/shades/{shade}', [Admin\ShadeController::class, 'update'])->name('shades.update');

            Route::get('/sizes', [Admin\SizeController::class, 'index'])->name('sizes');
            Route::post('/sizes', [Admin\SizeController::class, 'store'])->name('sizes.store');
            Route::put('/sizes/{size}', [Admin\SizeController::class, 'update'])->name('sizes.update');

            Route::get('/staff', [Admin\StaffController::class, 'index'])->name('staff');
            Route::post('/staff', [Admin\StaffController::class, 'store'])->name('staff.store');
            Route::delete('/staff/{admin}', [Admin\StaffController::class, 'destroy'])->name('staff.destroy');
        });
    });
});

// Laravel's reset-password e-mail links to the route named "password.reset".
Route::get('/admin/reset-password/{token}', [Admin\PasswordController::class, 'edit'])->name('password.reset');

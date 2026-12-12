<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuOrderController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Api\MenuController as PublicMenu;
use Illuminate\Support\Facades\Route;

// Public booking page (can also be embedded in narcissussanaa.net with an iframe or linked to).
Route::view('/', 'book')->name('book');
Route::view('/book', 'book');

// What the guest QR code opens: the hotel's links page, and from it the restaurant menu.
Route::view('/links', 'links')->name('links');
Route::get('/menu', fn () => view('menu', ['menu' => PublicMenu::menu()]))->name('menu');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', fn () => redirect()->route(
            auth()->user()->hasPermission('bookings.manage') || auth()->user()->hasPermission('payments.review')
                ? 'admin.bookings' : 'admin.orders'));

        Route::middleware('permission:orders.manage')->group(function () {
            Route::get('orders', [MenuOrderController::class, 'index'])->name('orders');
            Route::get('orders/feed', [MenuOrderController::class, 'feed'])->name('orders.feed');
            Route::post('orders/{order}', [MenuOrderController::class, 'update'])->name('orders.update');
        });
        Route::middleware('permission:menu.manage')->group(function () {
            Route::get('menu', [MenuController::class, 'index'])->name('menu');
            Route::post('menu/items', [MenuController::class, 'saveItem'])->name('menu.items.store');
            Route::post('menu/items/{item}', [MenuController::class, 'saveItem'])->name('menu.items.update');
            Route::post('menu/items/{item}/toggle', [MenuController::class, 'toggle'])->name('menu.items.toggle');
            Route::post('menu/categories', [MenuController::class, 'saveCategory'])->name('menu.categories.store');
            Route::post('menu/categories/{category}', [MenuController::class, 'saveCategory'])->name('menu.categories.update');
        });

        Route::get('bookings', [BookingController::class, 'index'])->name('bookings');
        Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
        Route::middleware('permission:bookings.manage')->group(function () {
            Route::post('bookings/{booking}/ezee', [BookingController::class, 'linkEzee'])->name('bookings.ezee');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        });

        Route::middleware('permission:payments.review')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])->name('payments');
            Route::post('payments/{payment}/approve', [PaymentController::class, 'approve'])->name('payments.approve');
            Route::post('payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        });

        Route::middleware('permission:settings.manage')->group(function () {
            Route::get('facilities', [SettingsController::class, 'facilities'])->name('facilities');
            Route::post('facilities', [SettingsController::class, 'saveFacility'])->name('facilities.store');
            Route::post('facilities/{facility}', [SettingsController::class, 'saveFacility'])->name('facilities.update');
            Route::get('wallets', [SettingsController::class, 'wallets'])->name('wallets');
            Route::post('wallets', [SettingsController::class, 'saveWallet'])->name('wallets.store');
            Route::post('wallets/{wallet}', [SettingsController::class, 'saveWallet'])->name('wallets.update');
            Route::get('users', [SettingsController::class, 'users'])->name('users');
            Route::post('users', [SettingsController::class, 'storeUser'])->name('users.store');
            Route::post('users/{user}', [SettingsController::class, 'updateUser'])->name('users.update');
            Route::get('sms', [SettingsController::class, 'sms'])->name('sms');
        });
    });
});

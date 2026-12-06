<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SettingsController;
use Illuminate\Support\Facades\Route;

// Public booking page (can also be embedded in narcissussanaa.net with an iframe or linked to).
Route::view('/', 'book')->name('book');
Route::view('/book', 'book');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/bookings');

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

<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\WebsiteController;
use Illuminate\Support\Facades\Route;

// The hotel website itself is static HTML in public/ (served directly by Apache/LiteSpeed on Hostinger).
// The home page is routed here only so `php artisan serve` (Codespaces) shows it too.
Route::get('/', fn () => response(file_get_contents(public_path('index.html')))->header('Content-Type', 'text/html; charset=UTF-8'));

// Direct booking with wallet payment, in the website's own design.
Route::view('/booking', 'book')->name('book');
Route::permanentRedirect('/book', '/booking');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.submit');

    Route::middleware('auth')->group(function () {
        Route::post('logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('calendar', [DashboardController::class, 'calendar'])->name('calendar');

        Route::get('bookings', [BookingController::class, 'index'])->name('bookings');
        Route::middleware('permission:bookings.manage')->group(function () {
            Route::get('bookings/new', [BookingController::class, 'create'])->name('bookings.create');
            Route::post('bookings/new', [BookingController::class, 'store'])->name('bookings.store');
            Route::post('bookings/{booking}/cash', [BookingController::class, 'cash'])->name('bookings.cash');
            Route::post('bookings/{booking}/ezee', [BookingController::class, 'linkEzee'])->name('bookings.ezee');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        });
        Route::get('bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');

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
            Route::get('website', [WebsiteController::class, 'edit'])->name('website');
            Route::post('website', [WebsiteController::class, 'update'])->name('website.update');
            Route::get('sms', [SettingsController::class, 'sms'])->name('sms');
            Route::post('sms/test', [SettingsController::class, 'testSms'])->middleware('throttle:5,1')->name('sms.test');
        });
    });
});

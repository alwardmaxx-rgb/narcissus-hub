<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OccasionController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\StaffController;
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

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    Route::middleware(['auth', 'permission:admin.panel'])->group(function () {
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('calendar', [DashboardController::class, 'calendar'])->name('calendar');

        Route::get('bookings', [BookingController::class, 'index'])->name('bookings');
        Route::middleware('permission:bookings.manage')->group(function () {
            Route::get('bookings/new', [BookingController::class, 'create'])->name('bookings.create');
            Route::post('bookings/new', [BookingController::class, 'store'])->name('bookings.store');
            Route::post('bookings/{booking}/cash', [BookingController::class, 'cash'])->name('bookings.cash');
            Route::get('occasions', [OccasionController::class, 'index'])->name('occasions');
            Route::post('occasions', [OccasionController::class, 'store'])->name('occasions.store');
            Route::post('occasions/{occasion}', [OccasionController::class, 'update'])->name('occasions.update');
            Route::post('bookings/{booking}/ezee', [BookingController::class, 'linkEzee'])->name('bookings.ezee');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('bookings/{booking}/rooms', [BookingController::class, 'rooms'])->name('bookings.rooms');
            Route::post('bookings/{booking}/checkout', [BookingController::class, 'checkOut'])->name('bookings.checkout');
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
            Route::get('rooms', [SettingsController::class, 'rooms'])->name('rooms');
            Route::post('rooms', [SettingsController::class, 'storeRooms'])->name('rooms.store');
            Route::post('rooms/{room}', [SettingsController::class, 'updateRoom'])->name('rooms.update');
            Route::get('website', [WebsiteController::class, 'edit'])->name('website');
            Route::post('website', [WebsiteController::class, 'update'])->name('website.update');
            Route::get('website/page', [WebsiteController::class, 'page'])->name('website.page');
            Route::post('website/page', [WebsiteController::class, 'savePage'])->name('website.page.save');
            Route::post('website/page/undo', [WebsiteController::class, 'undoPage'])->name('website.page.undo');
            Route::get('sms', [SettingsController::class, 'sms'])->name('sms');
            Route::post('sms/test', [SettingsController::class, 'testSms'])->middleware('throttle:5,1')->name('sms.test');
        });
    });
});

// Staff app (installable on the phone's home screen): housekeeping tasks and room board.
Route::prefix('staff')->name('staff.')->middleware(['auth', 'permission:staff.app'])->group(function () {
    Route::get('/', [StaffController::class, 'tasks'])->name('tasks');
    Route::get('rooms', [StaffController::class, 'rooms'])->name('rooms');
    Route::get('feed', [StaffController::class, 'feed'])->name('feed');
    Route::post('tasks', [StaffController::class, 'store'])->name('tasks.store');
    Route::post('tasks/{task}/start', [StaffController::class, 'start'])->name('tasks.start');
    Route::post('tasks/{task}/done', [StaffController::class, 'done'])->name('tasks.done');
    Route::post('tasks/{task}/assign', [StaffController::class, 'assign'])->name('tasks.assign');
    Route::post('rooms/{room}/status', [StaffController::class, 'roomStatus'])->name('rooms.status');
});

<?php

use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PublicBookingController;
use Illuminate\Support\Facades\Route;

// Public endpoints used by the booking page on narcissussanaa.net
Route::middleware('throttle:public-booking')->group(function () {
    Route::get('/site', [PublicBookingController::class, 'site']);
    Route::get('/facilities', [PublicBookingController::class, 'facilities']);
    Route::get('/quote', [PublicBookingController::class, 'quote']);
    Route::post('/bookings', [PublicBookingController::class, 'store']);
    Route::get('/bookings/{booking}', [PublicBookingController::class, 'show']);
    Route::post('/bookings/{booking}/payments', [PublicBookingController::class, 'pay']);
});

// Restaurant menu opened from the guest QR code
Route::middleware('throttle:menu-read')->group(function () {
    Route::get('/menu', [MenuController::class, 'index']);
    Route::get('/menu/orders/{order}', [MenuController::class, 'show']);
});
Route::post('/menu/orders', [MenuController::class, 'store'])->middleware('throttle:menu-order');

// Staff app notifications: the phone checks every 30 seconds with its own key.
Route::prefix('staff-app')->middleware(['app.token', 'throttle:20,1'])->group(function () {
    Route::get('/feed', [\App\Http\Controllers\StaffAppController::class, 'feed']);
    Route::post('/logout', [\App\Http\Controllers\StaffAppController::class, 'revoke']);
});

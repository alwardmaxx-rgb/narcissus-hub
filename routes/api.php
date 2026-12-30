<?php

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

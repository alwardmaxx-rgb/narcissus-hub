<?php

use App\Http\Controllers\Api\MenuController;
use App\Http\Controllers\Api\PublicBookingController;
use App\Http\Controllers\Api\Staff;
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

// The Flutter staff app (apps/staff_app). Same permissions as the web pages, as JSON.
Route::post('/staff-app/v1/login', [Staff\SessionController::class, 'login'])->middleware('throttle:staff-login');
Route::prefix('staff-app/v1')->middleware(['app.token', 'throttle:staff-api'])->group(function () {
    Route::get('/home', [Staff\SessionController::class, 'home']);

    Route::middleware('permission:admin.panel')->group(function () {
        Route::get('/bookings', [Staff\BookingController::class, 'index']);
        Route::middleware('permission:bookings.manage')->group(function () {
            Route::get('/bookings/options', [Staff\BookingController::class, 'options']);
            Route::get('/quote', [PublicBookingController::class, 'quote']);
            Route::post('/bookings', [Staff\BookingController::class, 'store']);
            Route::post('/bookings/{booking}/checkin', [Staff\BookingController::class, 'checkIn']);
            Route::post('/bookings/{booking}/checkout', [Staff\BookingController::class, 'checkOut']);
            Route::post('/bookings/{booking}/ezee', [Staff\BookingController::class, 'linkEzee']);
            Route::post('/bookings/{booking}/cash', [Staff\BookingController::class, 'cash']);
            Route::post('/bookings/{booking}/charge', [Staff\BookingController::class, 'charge']);
            Route::post('/bookings/{booking}/rooms', [Staff\BookingController::class, 'rooms']);
            Route::post('/bookings/{booking}/confirm', [Staff\BookingController::class, 'confirm']);
            Route::post('/bookings/{booking}/cancel', [Staff\BookingController::class, 'cancel']);
        });
        Route::get('/bookings/{booking}', [Staff\BookingController::class, 'show']);
    });
    Route::middleware('permission:payments.review')->group(function () {
        Route::get('/payments', [Staff\PaymentController::class, 'index']);
        Route::post('/payments/{payment}/approve', [Staff\PaymentController::class, 'approve']);
        Route::post('/payments/{payment}/reject', [Staff\PaymentController::class, 'reject']);
    });
    Route::middleware('permission:orders.manage')->group(function () {
        Route::get('/orders', [Staff\RestaurantController::class, 'orders']);
        Route::post('/orders/{order}', [Staff\RestaurantController::class, 'moveOrder']);
    });
    Route::middleware('permission:menu.manage')->group(function () {
        Route::get('/menu', [Staff\RestaurantController::class, 'menu']);
        Route::post('/menu/{item}', [Staff\RestaurantController::class, 'updateItem']);
    });
    Route::middleware('permission:requests.handle')->group(function () {
        Route::get('/requests', [Staff\RoomsController::class, 'requests']);
        Route::post('/requests/{serviceRequest}', [Staff\RoomsController::class, 'updateRequest']);
    });
    Route::middleware('permission:staff.app')->group(function () {
        Route::get('/tasks', [Staff\RoomsController::class, 'tasks']);
        Route::post('/tasks', [Staff\RoomsController::class, 'storeTask'])->middleware('permission:tasks.assign');
        Route::post('/tasks/{task}/start', [Staff\RoomsController::class, 'startTask']);
        Route::post('/tasks/{task}/done', [Staff\RoomsController::class, 'finishTask']);
        Route::post('/tasks/{task}/assign', [Staff\RoomsController::class, 'assignTask'])->middleware('permission:tasks.assign');
        Route::get('/rooms', [Staff\RoomsController::class, 'rooms']);
        Route::post('/rooms/{room}/status', [Staff\RoomsController::class, 'roomStatus']);
    });
});

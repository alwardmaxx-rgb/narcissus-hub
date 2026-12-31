<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\BookingController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\GuestsController;
use App\Http\Controllers\Admin\IntegrationController;
use App\Http\Controllers\Admin\MenuController;
use App\Http\Controllers\Admin\MenuOrderController;
use App\Http\Controllers\Admin\OccasionController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SettingsController;
use App\Http\Controllers\Admin\WebsiteController;
use App\Http\Controllers\Api\MenuController as PublicMenu;
use App\Http\Controllers\GuestController;
use App\Http\Controllers\StaffAppController;
use App\Http\Controllers\StaffController;
use Illuminate\Support\Facades\Route;

// The hotel website itself is static HTML in public/ (served directly by Apache/LiteSpeed on Hostinger).
// The home page is routed here only so `php artisan serve` (Codespaces) shows it too.
Route::get('/', fn () => response(file_get_contents(public_path('index.html')))->header('Content-Type', 'text/html; charset=UTF-8'));

// Direct booking with wallet payment, in the website's own design.
Route::view('/booking', 'book')->name('book');
Route::permanentRedirect('/book', '/booking');

// The guest's own pages (links in the SMS, QR code in the room). The {token} is a secret per booking.
Route::get('/r/{token}', [GuestController::class, 'room'])->middleware('throttle:30,1')->name('guest.room');
Route::prefix('stay/{booking}/{token}')->name('guest.')->middleware('throttle:60,1')->group(function () {
    Route::get('/', [GuestController::class, 'stay'])->name('stay');
    Route::get('status', [GuestController::class, 'status'])->name('status');
    Route::post('order', [GuestController::class, 'order'])->middleware('throttle:10,1')->name('order');
    Route::post('extend', [GuestController::class, 'extend'])->middleware('throttle:5,1')->name('extend');
    Route::get('checkin', [GuestController::class, 'precheckin'])->name('precheckin');
    Route::post('checkin', [GuestController::class, 'savePrecheckin'])->middleware('throttle:10,1')->name('precheckin.save');
    Route::get('review', [GuestController::class, 'review'])->name('review');
    Route::post('review', [GuestController::class, 'saveReview'])->middleware('throttle:10,1')->name('review.save');
    Route::get('google', [GuestController::class, 'googleClicked'])->name('review.google');
});

// What the guest QR code opens: the hotel's links page, and from it the restaurant menu.
Route::view('/links', 'links')->name('links');
Route::get('/menu', fn () => view('menu', ['menu' => PublicMenu::menu()]))->name('menu');

Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('login', [AuthController::class, 'show'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:login')->name('login.submit');

    Route::post('logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

    // Restaurant staff: guest food orders and the menu (no access to the office panel needed).
    Route::middleware('auth')->group(function () {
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
    });

    // Everyone signed in lands here; staff without the office panel are sent to their own page.
    Route::get('/', [DashboardController::class, 'index'])->middleware('auth')->name('dashboard');

    Route::middleware(['auth', 'permission:admin.panel'])->group(function () {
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
            Route::post('bookings/{booking}/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
            Route::post('bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
            Route::post('bookings/{booking}/rooms', [BookingController::class, 'rooms'])->name('bookings.rooms');
            Route::post('bookings/{booking}/checkout', [BookingController::class, 'checkOut'])->name('bookings.checkout');
            Route::post('bookings/{booking}/checkin', [BookingController::class, 'checkIn'])->name('bookings.checkin');
            Route::post('bookings/{booking}/charge', [BookingController::class, 'charge'])->name('bookings.charge');
            Route::get('bookings/{booking}/id', [BookingController::class, 'idFile'])->name('bookings.id');
            Route::get('guests', [GuestsController::class, 'index'])->name('guests');
            Route::get('guests/{guest}', [GuestsController::class, 'show'])->name('guests.show');
            Route::post('guests/{guest}/redeem', [GuestsController::class, 'redeem'])->name('guests.redeem');
            Route::post('guests/{guest}/points', [GuestsController::class, 'points'])->name('guests.points');
            Route::post('guests/{guest}/opt-out', [GuestsController::class, 'optOut'])->name('guests.optout');
            Route::get('reviews', [GuestsController::class, 'reviews'])->name('reviews');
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
            Route::get('rooms/qr', [GuestsController::class, 'qr'])->name('rooms.qr');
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
            Route::get('integrations', [IntegrationController::class, 'edit'])->name('integrations');
            Route::post('integrations', [IntegrationController::class, 'update'])->name('integrations.update');
            Route::post('integrations/test-sms', [IntegrationController::class, 'testSms'])->middleware('throttle:5,1')->name('integrations.test');
            Route::post('integrations/test-ezee', [IntegrationController::class, 'testEzee'])->middleware('throttle:5,1')->name('integrations.ezee');
            Route::get('templates', [IntegrationController::class, 'templates'])->name('templates');
            Route::post('templates', [IntegrationController::class, 'saveTemplates'])->name('templates.update');
            Route::get('services', [GuestsController::class, 'services'])->name('services');
            Route::post('services', [GuestsController::class, 'saveService'])->name('services.store');
            Route::post('services/{item}', [GuestsController::class, 'saveService'])->name('services.update');
            Route::get('campaigns', [GuestsController::class, 'campaigns'])->name('campaigns');
            Route::post('campaigns', [GuestsController::class, 'sendCampaign'])->name('campaigns.store');
            Route::post('campaigns/{campaign}/stop', [GuestsController::class, 'stopCampaign'])->name('campaigns.stop');
        });
    });
});

// Staff app (installable on the phone's home screen): housekeeping tasks and room board.
Route::prefix('staff')->name('staff.')->middleware(['auth', 'permission:requests.handle'])->group(function () {
    // Guests' room-service requests: also the room-service staff, who see nothing else.
    Route::get('requests', [StaffController::class, 'requests'])->name('requests');
    Route::post('requests/{serviceRequest}', [StaffController::class, 'updateRequest'])->name('requests.update');
});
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

// The Android staff app «طاقم نارسس»: same pages in a mobile design, plus the sign-in key for notifications.
Route::prefix('app')->name('app.')->middleware('auth')->group(function () {
    Route::get('/', [StaffAppController::class, 'home'])->name('home');
    Route::get('account', [StaffAppController::class, 'account'])->name('account');
    Route::post('token', [StaffAppController::class, 'token'])->middleware('throttle:10,1')->name('token');
});

<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DestinationController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PromotionController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\TransportationController;
use App\Http\Controllers\TripController;
use App\Http\Controllers\TripDayController;
use App\Http\Controllers\WalletController;
use App\Http\Controllers\WishlistController;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user()->load('wallet');
    });

    Route::post('/logout', [AuthController::class, 'logout']);

    Route::apiResource('bookings', BookingController::class);
    Route::get('/my-bookings', [BookingController::class, 'myBookings']);
    Route::post('/bookings/{booking}/confirm', [BookingController::class, 'confirm']);
    Route::apiResource('destinations', DestinationController::class);
    Route::apiResource('transportations', TransportationController::class);
    Route::apiResource('trips', TripController::class);

    Route::get('/trips/{trip}/dates', [TripController::class, 'availableDates']);
    Route::get('/trips/{trip}/reviews', [ReviewController::class, 'byTrip']);

    Route::apiResource('trip-days', TripDayController::class);
    Route::get('/trips/{trip}/days', [TripDayController::class, 'byTrip']);
    Route::post('/trips/{trip}/days/reorder', [TripDayController::class, 'reorder']);

    Route::apiResource('payments', PaymentController::class);
    Route::post('/payments/{gateway}/callback', [PaymentController::class, 'callback']);
    Route::post('/payments/{payment}/refund', [PaymentController::class, 'refund']);

    Route::apiResource('reviews', ReviewController::class);
    Route::post('/reviews/{review}/approve', [ReviewController::class, 'approve']);
    Route::post('/reviews/{review}/reject', [ReviewController::class, 'reject']);

    Route::apiResource('wishlists', WishlistController::class);
    Route::get('/trips/{trip}/wishlist/check', [WishlistController::class, 'check']);
    Route::post('/trips/{trip}/wishlist/toggle', [WishlistController::class, 'toggle']);

    Route::apiResource('categories', CategoryController::class);
    Route::get('/categories-all', [CategoryController::class, 'all']);
    Route::get('/categories/{category}/trips', [CategoryController::class, 'trips']);

    Route::apiResource('promotions', PromotionController::class);
    Route::post('/promotions/validate', [PromotionController::class, 'validateCode']);
    Route::post('/promotions/apply', [PromotionController::class, 'apply']);

    Route::get('/wallet', [WalletController::class, 'show']);
    Route::get('/wallet/transactions', [WalletController::class, 'transactions']);
    Route::post('/wallet/add-funds', [WalletController::class, 'addFunds']);
    Route::post('/wallet/transfer', [WalletController::class, 'transfer']);

    Route::apiResource('notifications', NotificationController::class);
    Route::post('/notifications/mark-all-read', [NotificationController::class, 'markAllAsRead']);
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
});

Route::get('/public/trips', [TripController::class, 'index']);
Route::get('/public/trips/{trip}', [TripController::class, 'show']);
Route::get('/public/destinations', [DestinationController::class, 'index']);
Route::get('/public/destinations/{destination}', [DestinationController::class, 'show']);
Route::get('/public/categories', [CategoryController::class, 'index']);

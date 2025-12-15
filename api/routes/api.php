<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\NotificationController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

// Public Auth Routes
Route::post('/auth/register', [AuthController::class, 'register'])->name('auth.register');
Route::post('/auth/login', [AuthController::class, 'login'])->name('auth.login');
Route::post('/auth/password-reset', [PasswordResetController::class, 'requestReset'])->name('password.request');
Route::post('/auth/password-reset/confirm', [PasswordResetController::class, 'confirmReset'])->name('password.confirm');

// Protected Routes
Route::middleware('auth:sanctum')->group(function () {
    // Auth Routes
    Route::post('/auth/logout', [AuthController::class, 'logout'])->name('auth.logout');
    Route::get('/auth/me', [AuthController::class, 'me'])->name('auth.me');
    
    // User Management
    Route::apiResource('users', UserController::class)->middleware('can:manage-users');
    Route::get('/users/{user}/notifications', [NotificationController::class, 'getUserNotifications']);
    
    // Rooms CRUD
    Route::apiResource('rooms', RoomController::class);
    Route::get('/rooms/{room}/availability', [RoomController::class, 'checkAvailability']);
    
    // Services CRUD
    Route::apiResource('services', ServiceController::class);
    
    // Bookings Workflow
    Route::prefix('bookings')->group(function () {
        Route::post('/', [BookingController::class, 'initiate'])->name('bookings.initiate');
        Route::post('/{booking}/confirm', [BookingController::class, 'confirm'])->name('bookings.confirm');
        Route::post('/{booking}/complete', [BookingController::class, 'complete'])->name('bookings.complete');
        Route::post('/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
        Route::get('/', [BookingController::class, 'index'])->name('bookings.index');
        Route::get('/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    });
    
    // Payments
    Route::prefix('payments')->group(function () {
        Route::post('/', [PaymentController::class, 'create'])->name('payments.create');
        Route::get('/', [PaymentController::class, 'index'])->name('payments.index');
        Route::get('/{payment}', [PaymentController::class, 'show'])->name('payments.show');
        Route::post('/{payment}/verify', [PaymentController::class, 'verify'])->name('payments.verify');
    });
    
    // Notifications
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::get('/notifications/{notification}', [NotificationController::class, 'show'])->name('notifications.show');
});

// Webhook Routes (No Auth Required)
Route::prefix('webhooks')->group(function () {
    Route::post('/payment/sbp-callback', [PaymentController::class, 'handleSbpCallback'])->name('webhooks.sbp');
});

// Health Check
Route::get('/health', function () {
    return response()->json(['status' => 'ok']);
});

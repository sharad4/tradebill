<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TicketController;
use App\Http\Middleware\PreventDoubleBooking;
use Illuminate\Support\Facades\Route;


/**
 * Public Routes
 */

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);


//Public event listing (cached)
Route::get('/events', [EventController::class, 'index']);
Route::get('/events/{id}', [EventController::class, 'show']);


/********************
 * Protected Routes
 ********************/
Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/me', [AuthController::class, 'me']);

    // Event management (organizers & admins)
    Route::post('/events', [EventController::class, 'store']);
    Route::put('/events/{id}', [EventController::class, 'update']);
    Route::delete('/events/{id}', [EventController::class, 'destroy']);

    // Ticket management (organizers & admins)
    Route::post('/events/{event_id}/tickets', [TicketController::class, 'store']);
    Route::put('/tickets/{id}', [TicketController::class, 'update']);
    Route::delete('/tickets/{id}', [TicketController::class, 'destroy']);

    // Booking management (customers)
    Route::post('/tickets/{id}/bookings', [BookingController::class, 'store'])
        ->middleware(PreventDoubleBooking::class);
    Route::get('/bookings', [BookingController::class, 'index']);
    Route::put('/bookings/{id}/cancel', [BookingController::class, 'cancel']);

    // Payment processing (customers)
    Route::post('/bookings/{id}/payment', [PaymentController::class, 'pay']);
    Route::get('/payments/{id}', [PaymentController::class, 'show']);
});
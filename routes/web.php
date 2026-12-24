<?php

use App\Http\Controllers\BookingController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\VenueController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');
Route::get('/dashboard', DashboardController::class)->name('dashboard');

Route::resource('venues', VenueController::class)->only(['index', 'show']);
Route::resource('courts', CourtController::class)->only('index');
Route::resource('schedules', ScheduleController::class)->only('index');
Route::resource('bookings', BookingController::class)->only(['index', 'show']);
Route::resource('payments', PaymentController::class)->only('index');
Route::resource('reviews', ReviewController::class)->only('index');

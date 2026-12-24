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

Route::resource('venues', VenueController::class);
Route::resource('courts', CourtController::class)->except('show');
Route::resource('schedules', ScheduleController::class)->except('show');

Route::resource('bookings', BookingController::class)->only(['index', 'create', 'store', 'show']);
Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
Route::patch('/bookings/{booking}/complete', [BookingController::class, 'complete'])->name('bookings.complete');

Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
Route::post('/payments/{payment}/proof', [PaymentController::class, 'uploadProof'])->name('payments.upload');
Route::patch('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
Route::patch('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');

Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
Route::post('/bookings/{booking}/review', [ReviewController::class, 'store'])->name('reviews.store');
Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');

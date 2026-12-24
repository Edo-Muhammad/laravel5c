<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\CourtController;
use App\Http\Controllers\CustomerListController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExploreController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\FacilityController;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PricingRuleController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VenueController;
use App\Http\Controllers\VenuePhotoController;
use Illuminate\Support\Facades\Route;

// Publik
Route::get('/', [ExploreController::class, 'index'])->name('explore.index');
Route::get('/explore/{venue}', [ExploreController::class, 'show'])->name('explore.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
});

// Siapa pun yang sudah login. Data dibatasi lewat scope visibleTo() dan policy.
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [ProfileController::class, 'password'])->name('profile.password');

    // Pengelola venue
    Route::middleware('role:admin,owner')->group(function () {
        Route::resource('venues', VenueController::class)->except(['index', 'show']);
        Route::post('/venues/{venue}/photos', [VenuePhotoController::class, 'store'])->name('photos.store');
        Route::patch('/photos/{photo}/cover', [VenuePhotoController::class, 'cover'])->name('photos.cover');
        Route::delete('/photos/{photo}', [VenuePhotoController::class, 'destroy'])->name('photos.destroy');
        Route::get('/venues/{venue}/pricing', [PricingRuleController::class, 'index'])->name('pricing.index');
        Route::post('/venues/{venue}/pricing', [PricingRuleController::class, 'store'])->name('pricing.store');
        Route::post('/venues/{venue}/pricing/apply', [PricingRuleController::class, 'apply'])->name('pricing.apply');
        Route::delete('/pricing/{pricingRule}', [PricingRuleController::class, 'destroy'])->name('pricing.destroy');
        Route::resource('courts', CourtController::class)->except('show');
        Route::resource('schedules', ScheduleController::class)->except('show');
        Route::patch('/bookings/{booking}/complete', [BookingController::class, 'complete'])->name('bookings.complete');
        Route::patch('/payments/{payment}/confirm', [PaymentController::class, 'confirm'])->name('payments.confirm');
        Route::patch('/payments/{payment}/reject', [PaymentController::class, 'reject'])->name('payments.reject');
        Route::get('/checkin', [CheckInController::class, 'index'])->name('checkin.index');
        Route::patch('/bookings/{booking}/check-in', [CheckInController::class, 'store'])->name('checkin.store');
        Route::get('/finance', [FinanceController::class, 'index'])->name('finance.index');
        Route::post('/finance/payouts', [FinanceController::class, 'store'])->name('finance.store');
        Route::patch('/finance/payouts/{payout}', [FinanceController::class, 'update'])->name('finance.update');
        Route::get('/exports/bookings', [ExportController::class, 'bookings'])->name('exports.bookings');
        Route::get('/exports/payouts', [ExportController::class, 'payouts'])->name('exports.payouts');
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/bookings', [ReportController::class, 'bookings'])->name('reports.bookings');
        Route::get('/reports/revenue', [ReportController::class, 'revenue'])->name('reports.revenue');
    });

    // Pemesan
    Route::middleware('role:admin,customer')->group(function () {
        Route::resource('bookings', BookingController::class)->only(['create', 'store']);
        Route::post('/bookings/{booking}/review', [ReviewController::class, 'store'])->name('reviews.store');
    });

    Route::middleware('role:customer')->group(function () {
        Route::post('/venues/{venue}/favorite', [CustomerListController::class, 'favorite'])->name('favorites.toggle');
        Route::post('/schedules/{schedule}/waitlist', [CustomerListController::class, 'waitlist'])->name('waitlist.toggle');
        Route::post('/bookings/{booking}/match', [MatchController::class, 'store'])->name('matches.store');
        Route::post('/matches/{match}/join', [MatchController::class, 'join'])->name('matches.join');
        Route::delete('/matches/{match}/leave', [MatchController::class, 'leave'])->name('matches.leave');
        Route::patch('/matches/{match}/toggle', [MatchController::class, 'toggle'])->name('matches.toggle');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('facilities', FacilityController::class)->only(['index', 'store', 'update', 'destroy']);
        Route::resource('users', UserController::class)->except('show');
    });

    Route::get('/matches', [MatchController::class, 'index'])->name('matches.index');
    Route::get('/matches/{match}', [MatchController::class, 'show'])->name('matches.show');
    Route::get('/notifications', [NotificationController::class, 'index'])->name('notifications.index');
    Route::patch('/notifications', [NotificationController::class, 'readAll'])->name('notifications.readAll');
    Route::get('/notifications/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::resource('venues', VenueController::class)->only(['index', 'show']);
    Route::resource('bookings', BookingController::class)->only(['index', 'show']);
    Route::patch('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::get('/bookings/{booking}/ticket', [BookingController::class, 'ticket'])->name('bookings.ticket');
    Route::get('/bookings/{booking}/reschedule', [BookingController::class, 'editSchedule'])->name('bookings.reschedule');
    Route::post('/bookings/{booking}/reschedule', [BookingController::class, 'reschedule'])->name('bookings.reschedule.store');
    Route::get('/bookings/{booking}/invoice', [ReportController::class, 'invoice'])->name('bookings.invoice');
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::get('/payments/{payment}/proof', [PaymentController::class, 'proof'])->name('payments.proof');
    Route::post('/payments/{payment}/proof', [PaymentController::class, 'uploadProof'])->name('payments.upload');
    Route::get('/reviews', [ReviewController::class, 'index'])->name('reviews.index');
    Route::delete('/reviews/{review}', [ReviewController::class, 'destroy'])->name('reviews.destroy');
});

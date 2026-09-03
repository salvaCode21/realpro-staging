<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\VoteController;
use Inertia\Inertia;

// Public routes
Route::get('/', function () {
    return Inertia::render('Register');
})->name('home');

Route::get('/register', function () {
    return Inertia::render('Register');
})->name('register');

Route::post('/register', [RegisterController::class, 'store'])->name('register.store');

Route::get('/verify-otp', function () {
    return Inertia::render('VerifyOtp', [
        'phone' => session('pending_phone', '')
    ]);
})->name('verify.otp');

Route::post('/verify-otp', [OtpController::class, 'verify'])->name('verify.otp.store');
Route::post('/resend-otp', [OtpController::class, 'resend'])->name('resend.otp');

// Protected routes
Route::middleware('auth')->group(function () {

    Route::get('/profile-setup', function () {
        return Inertia::render('ProfileSetup');
    })->name('profile.setup');

    Route::post('/profile-setup', [ProfileController::class, 'store'])->name('profile.setup.store');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::get('/discover', function () {
        return Inertia::render('Discover');
    })->name('discover');

    // Group routes
    Route::get('/groups/{id}', [GroupController::class, 'show'])->name('groups.show');

    // Vote routes
    Route::get('/groups/{groupId}/vote', [VoteController::class, 'show'])->name('vote.show');
    Route::post('/groups/{groupId}/votes', [VoteController::class, 'store'])->name('vote.store');
});

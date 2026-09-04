<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Auth\OtpController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\VoteController;
use App\Http\Controllers\PolisController;
use App\Http\Controllers\WindowController;
use Inertia\Inertia;

Route::get('/', fn() => Inertia::render('Register'))->name('home');
Route::get('/login', fn() => Inertia::render('Register'))->name('login');
Route::get('/register', fn() => Inertia::render('Register'))->name('register');
Route::post('/register', [RegisterController::class, 'store'])->name('register.store');
Route::get('/verify-otp', fn() => Inertia::render('VerifyOtp', ['phone' => session('pending_phone', '')]))->name('verify.otp');
Route::post('/verify-otp', [OtpController::class, 'verify'])->name('verify.otp.store');
Route::post('/resend-otp', [OtpController::class, 'resend'])->name('resend.otp');

Route::middleware('auth')->group(function () {
    Route::get('/profile-setup', fn() => Inertia::render('ProfileSetup'))->name('profile.setup');
    Route::post('/profile-setup', [ProfileController::class, 'store'])->name('profile.setup.store');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/discover', fn() => Inertia::render('Discover'))->name('discover');

    // Group
    Route::get('/groups/{id}', [GroupController::class, 'show'])->name('groups.show');

    // Vote
    Route::get('/groups/{groupId}/vote', [VoteController::class, 'show'])->name('vote.show');
    Route::post('/groups/{groupId}/votes', [VoteController::class, 'store'])->name('vote.store');

    // Pol.is
    Route::get('/groups/{groupId}/polis', [PolisController::class, 'show'])->name('polis.show');
    Route::post('/groups/{groupId}/polis-seen', [PolisController::class, 'markSeen'])->name('polis.seen');

    // Position Map
    Route::get('/groups/{groupId}/position-map', [PolisController::class, 'showPositionMap'])->name('position.map');
    Route::post('/groups/{groupId}/position-map-seen', [PolisController::class, 'markPositionMapSeen'])->name('position.map.seen');

    // 48hr Window
    Route::get('/groups/{groupId}/window', [WindowController::class, 'show'])->name('window.show');
    Route::post('/groups/{groupId}/window-submit', [WindowController::class, 'submit'])->name('window.submit');
});

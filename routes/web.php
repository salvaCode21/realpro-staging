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

// Admin routes
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminController::class, 'groups'])->name('admin.groups');
    Route::get('/groups', [\App\Http\Controllers\Admin\AdminController::class, 'groups'])->name('admin.groups.list');
    Route::get('/groups/create', [\App\Http\Controllers\Admin\AdminController::class, 'createGroup'])->name('admin.group.create');
    Route::post('/groups/create', [\App\Http\Controllers\Admin\AdminController::class, 'storeGroup'])->name('admin.group.store');
    Route::get('/groups/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'groupDetail'])->name('admin.group.detail');
    Route::post('/groups/{id}/permit', [\App\Http\Controllers\Admin\AdminController::class, 'permitGroup'])->name('admin.group.permit');
    Route::get('/users', [\App\Http\Controllers\Admin\AdminController::class, 'users'])->name('admin.users');
    Route::get('/property-links', [\App\Http\Controllers\Admin\AdminController::class, 'propertyLinks'])->name('admin.property.links');
    Route::post('/property-links', [\App\Http\Controllers\Admin\AdminController::class, 'storePropertyLink'])->name('admin.property.store');
});

// ── ADMIN ROUTES ──────────────────────────────────────────
Route::middleware('auth')->prefix('admin')->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\AdminController::class, 'dashboard'])->name('admin.dashboard');
    Route::get('/groups', [\App\Http\Controllers\Admin\AdminController::class, 'dashboard'])->name('admin.groups');
    Route::get('/groups/create', [\App\Http\Controllers\Admin\AdminController::class, 'createGroup'])->name('admin.group.create');
    Route::post('/groups/create', [\App\Http\Controllers\Admin\AdminController::class, 'storeGroup'])->name('admin.group.store');
    Route::get('/groups/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'groupDetail'])->name('admin.group.detail');
    Route::post('/groups/{id}/permit', [\App\Http\Controllers\Admin\AdminController::class, 'permitGroup'])->name('admin.group.permit');
    Route::post('/groups/{id}/trigger-polis', [\App\Http\Controllers\Admin\AdminController::class, 'triggerPolis'])->name('admin.trigger.polis');
    Route::post('/groups/{id}/trigger-doodle', [\App\Http\Controllers\Admin\AdminController::class, 'triggerDoodle'])->name('admin.trigger.doodle');
    Route::post('/groups/{id}/trigger-window', [\App\Http\Controllers\Admin\AdminController::class, 'triggerWindow'])->name('admin.trigger.window');
    Route::post('/groups/{id}/close-window', [\App\Http\Controllers\Admin\AdminController::class, 'closeWindow'])->name('admin.close.window');
    Route::post('/groups/{id}/send-kr', [\App\Http\Controllers\Admin\AdminController::class, 'sendKr'])->name('admin.send.kr');
    Route::post('/groups/{id}/trigger-kr2', [\App\Http\Controllers\Admin\AdminController::class, 'triggerKr2'])->name('admin.trigger.kr2');
    Route::post('/groups/{id}/trigger-batna', [\App\Http\Controllers\Admin\AdminController::class, 'triggerBatna'])->name('admin.trigger.batna');
    Route::post('/groups/{id}/send-maq', [\App\Http\Controllers\Admin\AdminController::class, 'sendMaq'])->name('admin.send.maq');
    Route::post('/groups/{id}/maq-response', [\App\Http\Controllers\Admin\AdminController::class, 'recordMaqResponse'])->name('admin.maq.response');
    Route::post('/groups/{id}/trigger-valuation', [\App\Http\Controllers\Admin\AdminController::class, 'triggerValuation'])->name('admin.trigger.valuation');
    Route::post('/groups/{id}/trigger-purchase', [\App\Http\Controllers\Admin\AdminController::class, 'triggerPurchaseVote'])->name('admin.trigger.purchase');
    Route::post('/groups/{id}/record-go', [\App\Http\Controllers\Admin\AdminController::class, 'recordGo'])->name('admin.record.go');
    Route::post('/groups/{id}/trigger-llp', [\App\Http\Controllers\Admin\AdminController::class, 'triggerLlp'])->name('admin.trigger.llp');
    Route::post('/groups/{id}/activate-payment', [\App\Http\Controllers\Admin\AdminController::class, 'activatePayment'])->name('admin.activate.payment');
    Route::post('/groups/{id}/complete', [\App\Http\Controllers\Admin\AdminController::class, 'markComplete'])->name('admin.mark.complete');
    Route::get('/users', [\App\Http\Controllers\Admin\AdminController::class, 'users'])->name('admin.users');
    Route::post('/users/{id}/make-admin', [\App\Http\Controllers\Admin\AdminController::class, 'makeAdmin'])->name('admin.make.admin');
    Route::get('/property-links', [\App\Http\Controllers\Admin\AdminController::class, 'propertyLinks'])->name('admin.property.links');
    Route::post('/property-links', [\App\Http\Controllers\Admin\AdminController::class, 'storePropertyLink'])->name('admin.property.store');
    Route::delete('/property-links/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'deletePropertyLink'])->name('admin.property.delete');
    Route::get('/kr-texts', [\App\Http\Controllers\Admin\AdminController::class, 'krTexts'])->name('admin.kr.texts');
    Route::post('/kr-texts/{id}', [\App\Http\Controllers\Admin\AdminController::class, 'updateKrText'])->name('admin.kr.update');
    Route::get('/analytics', [\App\Http\Controllers\Admin\AdminController::class, 'analytics'])->name('admin.analytics');
});

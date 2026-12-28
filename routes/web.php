<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ConfirmPasswordController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FirewallEventController;
use App\Http\Controllers\FirewallRuleController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\SystemLogController;
use App\Http\Controllers\TwoFactorController;
use App\Http\Controllers\TwoFactorLoginController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\WafRuleController;
use App\Http\Middleware\RequireTwoFactor;
use Illuminate\Support\Facades\Route;
use Inertia\Middleware\EncryptHistory;

Route::inertia('/', 'Welcome')->name('home');
Route::inertia('/kontak', 'Contact')->name('contact');
Route::post('/contact-messages', [ContactMessageController::class, 'store'])->middleware('throttle:contact')->name('contact-messages.store');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
    Route::get('/login/two-factor', [TwoFactorLoginController::class, 'create'])->name('login.two-factor');
    Route::post('/login/two-factor', [TwoFactorLoginController::class, 'store'])->name('login.two-factor.store');
    Route::get('/register', [RegisterController::class, 'create'])->name('register');
    Route::post('/register', [RegisterController::class, 'store'])->middleware('throttle:contact')->name('register.store');
    Route::get('/forgot-password', [PasswordResetController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'store'])->middleware('throttle:contact')->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'edit'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'update'])->name('password.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/verify-email', [EmailVerificationController::class, 'create'])->name('verification.notice');
    Route::post('/verify-email', [EmailVerificationController::class, 'store'])->middleware('throttle:password')->name('verification.send');
    Route::get('/verify-email/{id}/{hash}', [EmailVerificationController::class, 'update'])->middleware('signed')->name('verification.verify');
    Route::get('/confirm-password', [ConfirmPasswordController::class, 'create'])->name('password.confirm');
    Route::post('/confirm-password', [ConfirmPasswordController::class, 'store'])->middleware('throttle:password')->name('password.confirm.store');
});

Route::middleware(['auth', 'verified', EncryptHistory::class, RequireTwoFactor::class])->prefix('app')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('search', SearchController::class)->name('search');
    Route::crud('contact-messages', ContactMessageController::class, ['view', 'delete', 'restore', 'purge']);
    Route::crud('users', UserController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge']);
    Route::crud('products', ProductController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']);
    Route::crud('categories', CategoryController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']);
    Route::crud('orders', OrderController::class, ['view', 'update', 'delete', 'restore', 'purge', 'export']);
    Route::crud('firewall-rules', FirewallRuleController::class, ['view', 'create', 'update', 'delete']);
    Route::crud('waf-rules', WafRuleController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge']);
    Route::crud('firewall-events', FirewallEventController::class, ['view', 'export']);
    Route::get('system-logs', SystemLogController::class)->middleware('can:system-log.view')->name('system-logs.index');
    Route::get('activities', [ActivityController::class, 'index'])->middleware('can:activity.view')->name('activities.index');
    Route::get('activities/export', [ActivityController::class, 'export'])->middleware('can:activity.export')->name('activities.export');
    Route::delete('users/{account}/two-factor', [TwoFactorController::class, 'reset'])->name('users.two-factor.reset');
    Route::post('roles/bulk', [RoleController::class, 'bulk'])->name('roles.bulk');
    Route::resource('roles', RoleController::class)->except('show');
});

// Open without a verified email, so a mistyped address can still be corrected.
Route::middleware(['auth', EncryptHistory::class, RequireTwoFactor::class])->prefix('app')->name('admin.')->group(function (): void {
    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->middleware('throttle:password')->name('account.update');
    Route::post('account/two-factor', [TwoFactorController::class, 'store'])->middleware('throttle:password')->name('account.two-factor.store');
    Route::put('account/two-factor', [TwoFactorController::class, 'update'])->name('account.two-factor.update');
    Route::delete('account/two-factor', [TwoFactorController::class, 'destroy'])->middleware('throttle:password')->name('account.two-factor.destroy');
    Route::post('account/two-factor/codes', [TwoFactorController::class, 'codes'])->middleware('throttle:password')->name('account.two-factor.codes');
});

<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\ActivityController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\ContactMessageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\FirewallEventController;
use App\Http\Controllers\FirewallRuleController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ProductController;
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
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware(['auth', EncryptHistory::class, RequireTwoFactor::class])->prefix('app')->name('admin.')->group(function (): void {
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('search', SearchController::class)->name('search');
    Route::crud('contact-messages', ContactMessageController::class, ['view', 'delete', 'restore']);
    Route::crud('users', UserController::class);
    Route::crud('products', ProductController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']);
    Route::crud('categories', CategoryController::class, ['view', 'create', 'update', 'delete', 'restore', 'purge', 'export', 'import']);
    Route::crud('orders', OrderController::class, ['view', 'update', 'delete', 'restore', 'export']);
    Route::crud('firewall-rules', FirewallRuleController::class, ['view', 'create', 'update', 'delete']);
    Route::crud('waf-rules', WafRuleController::class);
    Route::crud('firewall-events', FirewallEventController::class, ['view', 'export']);
    Route::get('system-logs', SystemLogController::class)->middleware('can:system-log.view')->name('system-logs.index');
    Route::crud('activities', ActivityController::class, ['view', 'export']);
    Route::get('account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('account', [AccountController::class, 'update'])->middleware('throttle:password')->name('account.update');
    Route::post('account/two-factor', [TwoFactorController::class, 'store'])->middleware('throttle:password')->name('account.two-factor.store');
    Route::put('account/two-factor', [TwoFactorController::class, 'update'])->name('account.two-factor.update');
    Route::delete('account/two-factor', [TwoFactorController::class, 'destroy'])->middleware('throttle:password')->name('account.two-factor.destroy');
    Route::post('account/two-factor/codes', [TwoFactorController::class, 'codes'])->middleware('throttle:password')->name('account.two-factor.codes');
    Route::delete('users/{account}/two-factor', [TwoFactorController::class, 'reset'])->name('users.two-factor.reset');
    Route::post('roles/bulk', [RoleController::class, 'bulk'])->name('roles.bulk');
    Route::resource('roles', RoleController::class)->except('show');
});

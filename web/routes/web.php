<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\InstallController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/panel');

// Login, logout and 2FA routes come from Laravel Fortify (config/fortify.php).

Route::middleware('auth')->group(function () {
    Route::get('/panel', fn (Request $request) => redirect()->route(
        $request->user()->isAdmin() ? 'admin.dashboard' : 'client.dashboard'
    ))->name('panel');

    Route::middleware('role:admin')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/bezpieczenstwo', TwoFactorController::class)->name('two-factor');
        Route::post('/bezpieczenstwo/kody', [TwoFactorController::class, 'regenerateCodes'])
            ->middleware('password.confirm')->name('two-factor.codes');
        Route::middleware('admin.2fa')->group(function () {
            Route::get('/', AdminDashboard::class)->name('dashboard');
        });
    });

    Route::middleware('role:client')->prefix('klient')->name('client.')->group(function () {
        Route::get('/', ClientDashboard::class)->name('dashboard');
    });
});

Route::middleware('throttle:10,1')->prefix('instalacja/{token}')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('show');
    Route::post('/migracje', [InstallController::class, 'migrate'])->name('migrate');
    Route::post('/admin', [InstallController::class, 'createAdmin'])->name('admin');
});

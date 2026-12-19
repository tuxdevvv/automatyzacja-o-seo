<?php

use App\Http\Controllers\Admin\AuditController;
use App\Http\Controllers\Admin\ClientController;
use App\Http\Controllers\Admin\DashboardController as AdminDashboard;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Client\DashboardController as ClientDashboard;
use App\Http\Controllers\Client\SiteController as ClientSite;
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
            Route::get('/klienci', [ClientController::class, 'index'])->name('clients.index');
            Route::post('/klienci', [ClientController::class, 'store'])->name('clients.store');
            Route::get('/klienci/{client}', [ClientController::class, 'show'])->name('clients.show');
            Route::post('/klienci/{client}/strony', [ClientController::class, 'storeSite'])->name('clients.sites.store');
            Route::post('/klienci/{client}/konta', [ClientController::class, 'storeUser'])->name('clients.users.store');
            Route::post('/strony/{site}/sprawdz', [ClientController::class, 'checkSite'])
                ->middleware('throttle:20,1')->name('sites.check');
            Route::get('/dziennik', AuditController::class)->name('audit');
        });
    });

    Route::middleware('role:client')->prefix('klient')->name('client.')->group(function () {
        Route::get('/', ClientDashboard::class)->name('dashboard');
        Route::get('/strony/{site}', ClientSite::class)->name('sites.show');
    });
});

Route::middleware('throttle:10,1')->prefix('instalacja/{token}')->name('install.')->group(function () {
    Route::get('/', [InstallController::class, 'show'])->name('show');
    Route::post('/migracje', [InstallController::class, 'migrate'])->name('migrate');
    Route::post('/admin', [InstallController::class, 'createAdmin'])->name('admin');
});

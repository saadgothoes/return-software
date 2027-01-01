<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\DamageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\PasswordRecoveryController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReturnComparisonController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockAdditionController;
use App\Http\Controllers\StockCorrectionController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/return');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
    Route::get('/forgot-password', [PasswordRecoveryController::class, 'create'])->name('password.recover');
    Route::post('/forgot-password', [PasswordRecoveryController::class, 'store'])->middleware('throttle:5,1')->name('password.recover.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/account', [AccountController::class, 'edit'])->name('account.edit');
    Route::put('/account/password', [AccountController::class, 'updatePassword'])->middleware('throttle:10,1')->name('account.password');
    Route::post('/account/recovery-code', [AccountController::class, 'recoveryCode'])->middleware('throttle:10,1')->name('account.recovery-code');

    Route::middleware('can:admin')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->name('users.password');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/products/export', [ProductController::class, 'export'])->name('products.export');
    Route::resource('products', ProductController::class)->except(['destroy']);
    Route::put('/products/{product}/stock', StockCorrectionController::class)->name('products.stock');

    Route::get('/stock/create', [StockAdditionController::class, 'create'])->name('stock.create');
    Route::post('/stock', [StockAdditionController::class, 'store'])->name('stock.store');
    Route::get('/stock/{stockAddition}/edit', [StockAdditionController::class, 'edit'])->name('stock.edit');
    Route::put('/stock/{stockAddition}', [StockAdditionController::class, 'update'])->name('stock.update');
    Route::delete('/stock/{stockAddition}', [StockAdditionController::class, 'destroy'])->name('stock.destroy');

    Route::get('/dispatch', [DispatchController::class, 'create'])->name('dispatch.create');
    Route::post('/dispatch', [DispatchController::class, 'store'])->name('dispatch.store');

    Route::get('/return', [ReturnController::class, 'create'])->name('returns.create');
    Route::get('/return/list', [ReturnController::class, 'index'])->name('returns.index');
    Route::post('/return', [ReturnController::class, 'store'])->name('returns.store');

    Route::get('/compare', [ReturnComparisonController::class, 'create'])->name('compare.create');
    Route::post('/compare', [ReturnComparisonController::class, 'store'])->name('compare.store');
    Route::get('/compare/{comparison}', [ReturnComparisonController::class, 'show'])->name('compare.show');
    Route::get('/compare/{comparison}/export', [ReturnComparisonController::class, 'export'])->name('compare.export');

    Route::get('/damages', [DamageController::class, 'index'])->name('damages.index');
    Route::get('/damages/export', [DamageController::class, 'export'])->name('damages.export');
    Route::get('/scans', [ScanController::class, 'index'])->name('scans.index');
    Route::get('/scans/export', [ScanController::class, 'export'])->name('scans.export');
});

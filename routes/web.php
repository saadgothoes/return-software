<?php

use App\Http\Controllers\DamageController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DispatchController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReturnController;
use App\Http\Controllers\ScanController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\StockAdditionController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [SessionController::class, 'create'])->name('login');
    Route::post('/login', [SessionController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [SessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::resource('products', ProductController::class)->except(['show', 'destroy']);

    Route::get('/stock/create', [StockAdditionController::class, 'create'])->name('stock.create');
    Route::post('/stock', [StockAdditionController::class, 'store'])->name('stock.store');

    Route::get('/dispatch', [DispatchController::class, 'create'])->name('dispatch.create');
    Route::post('/dispatch', [DispatchController::class, 'store'])->name('dispatch.store');

    Route::get('/return', [ReturnController::class, 'create'])->name('returns.create');
    Route::post('/return', [ReturnController::class, 'store'])->name('returns.store');

    Route::get('/damages', [DamageController::class, 'index'])->name('damages.index');
    Route::get('/scans', [ScanController::class, 'index'])->name('scans.index');
});

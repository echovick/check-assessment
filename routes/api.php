<?php

use App\Http\Controllers\Api\V1\Auth\LoginController;
use App\Http\Controllers\Api\V1\Auth\LogoutController;
use App\Http\Controllers\Api\V1\Auth\RegisterController;
use App\Http\Controllers\Api\V1\TransactionStoreController;
use App\Http\Controllers\Api\V1\WalletBalanceShowController;
use Illuminate\Support\Facades\Route;

// Public routes
Route::prefix('v1')->group(function (): void {
    Route::post('register', RegisterController::class)->name('register');
    Route::post('login', LoginController::class)->name('login');
});

// Protected routes
Route::prefix('v1')->middleware(['auth:sanctum'])->group(function (): void {
    Route::post('logout', LogoutController::class)->name('logout');
    Route::get('wallets/balance', WalletBalanceShowController::class)->name('walletsBalance.show');
    Route::post('transactions', TransactionStoreController::class)->name('transactions.store');
});

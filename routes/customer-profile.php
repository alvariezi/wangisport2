<?php

use App\Http\Controllers\Customer\CustomerProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'role:customer'])
    ->prefix('customer')->name('customer.account.')->group(function () {
        Route::get('/profile', [CustomerProfileController::class, 'show'])->name('show');
        Route::patch('/profile', [CustomerProfileController::class, 'update'])->name('update');
    });

Route::post('/customer/account/logout', [CustomerProfileController::class, 'logout'])
    ->middleware('auth')->name('customer.account.logout');

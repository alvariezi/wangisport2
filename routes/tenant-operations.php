<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth','verified','role:tenant'])->prefix('tenant')->name('tenant.operations.')->group(function () {
    Route::controller(\App\Http\Controllers\Tenant\TenantOperationsController::class)->group(function () {
        Route::get('/business-profile','profile')->name('profile');
        Route::put('/business-profile','updateProfile')->name('profile.update');
        Route::get('/bookings','index')->name('index');
        Route::get('/bookings/{id}','show')->whereNumber('id')->name('show');
        Route::patch('/bookings/{id}/status','changeStatus')->whereNumber('id')->name('status');
        Route::get('/booking-calendar','calendar')->name('calendar');
        Route::get('/offline-booking','offline')->name('offline');
        Route::post('/offline-booking','storeOffline')->name('offline.store');
        Route::get('/maintenance','maintenance')->name('maintenance');
        Route::post('/maintenance','block')->name('maintenance.store');
        Route::delete('/maintenance/{id}','unblock')->whereNumber('id')->name('maintenance.destroy');
    });
});

require __DIR__ . "/tenant-finance.php";

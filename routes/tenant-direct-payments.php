<?php
use Illuminate\Support\Facades\Route;
Route::middleware(['auth','verified','role:tenant'])->prefix('tenant')->group(function(){
 Route::post('bookings/{id}/direct-payment',[\App\Http\Controllers\Tenant\TenantTransferController::class,'record'])->whereNumber('id')->middleware('throttle:10,1')->name('tenant.direct-payment.record');
 Route::get('commission-dues',[\App\Http\Controllers\Tenant\TenantCommissionDueController::class,'index'])->name('tenant.commission-dues.index');
});
Route::middleware(['auth','verified','role:admin'])->prefix('admin')->group(function(){
 Route::get('commission-dues',[\App\Http\Controllers\Admin\TenantCommissionDueController::class,'index'])->name('admin.commission-dues.index');
 Route::post('commission-dues/{id}',[\App\Http\Controllers\Admin\TenantCommissionDueController::class,'record'])->whereNumber('id')->middleware('throttle:10,1')->name('admin.commission-dues.record');
});

<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Customer\CustomerExtrasController as C;
Route::middleware(['auth','verified','role:customer'])->prefix('customer')->name('customer.extra.')->group(function(){
 Route::get('orders/{number}/checkout',[C::class,'checkout'])->name('checkout');
 Route::post('orders/{number}/checkout',[C::class,'choose'])->name('choose');
 Route::post('orders/{number}/cancel',[C::class,'cancel'])->name('cancel');
 Route::get('orders/{number}/invoice',[C::class,'invoice'])->name('invoice');
 Route::get('orders/{number}/receipt',[C::class,'receipt'])->name('receipt');
 Route::post('orders/{number}/review',[C::class,'review'])->name('review');
 Route::get('notifications',[C::class,'notifications'])->name('notifications');
});

Route::middleware(['auth','verified','role:admin'])->prefix('admin')->name('admin.manual-payments.')->group(function(){
 Route::get('manual-payments',[\App\Http\Controllers\Admin\ManualPaymentReviewController::class,'index'])->name('index');
 Route::post('manual-payments/{number}',[\App\Http\Controllers\Admin\ManualPaymentReviewController::class,'record'])->name('record');
});

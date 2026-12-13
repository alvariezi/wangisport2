<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Customer\MidtransController as C;
use App\Http\Controllers\Admin\MidtransReviewController as A;
Route::middleware(['auth','verified','role:customer'])->prefix('customer')->name('customer.midtrans.')->group(function(){
 Route::post('orders/{number}/midtrans',[C::class,'start'])->middleware('throttle:6,1')->name('start');
 Route::post('orders/{number}/midtrans/sync',[C::class,'sync'])->middleware('throttle:12,1')->name('sync');
});
Route::middleware(['auth','verified','role:admin'])->prefix('admin')->name('admin.midtrans.')->group(function(){
 Route::get('midtrans',[A::class,'index'])->name('index');
 Route::post('midtrans/{id}/sync',[A::class,'sync'])->whereNumber('id')->middleware('throttle:20,1')->name('sync');
});
// Only this endpoint is exempt; authenticity is checked by signature and server-side GET Status.
Route::post('payments/midtrans/webhook',[C::class,'webhook'])->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class,\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])->name('midtrans.webhook');

<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Customer\BookingLifecycleController as C;
Route::get('/booking-availability/{court}',[C::class,'availability'])->whereNumber('court')->middleware('throttle:120,1')->name('booking.availability');
Route::middleware(['auth','verified','role:customer'])->prefix('customer')->name('customer.lifecycle.')->group(function(){
 Route::get('orders/{number}/status',[C::class,'status'])->middleware('throttle:120,1')->name('status');
 Route::get('orders/{number}/reschedule',[C::class,'reschedule'])->name('reschedule');
 Route::post('orders/{number}/reschedule',[C::class,'save'])->middleware('throttle:10,1')->name('save');
});

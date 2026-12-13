<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SandboxFinanceController as F;
Route::middleware(['auth','verified','role:tenant'])->prefix('tenant/sandbox-finance')->name('tenant.sandbox-finance.')->group(function(){Route::get('/',[F::class,'wallet'])->name('wallet');Route::post('/withdraw',[F::class,'withdraw'])->middleware('throttle:5,1')->name('withdraw');});
Route::middleware(['auth','verified','role:admin'])->prefix('admin/sandbox-finance')->name('admin.sandbox-finance.')->group(function(){Route::get('/',[F::class,'admin'])->name('index');Route::get('/export',[F::class,'export'])->name('export');Route::post('/payments/{id}/refund',[F::class,'refund'])->whereNumber('id')->middleware('throttle:5,1')->name('refund');Route::post('/withdrawals/{id}',[F::class,'review'])->whereNumber('id')->name('review');Route::post('/payments/{id}/sync',[F::class,'reconcile'])->whereNumber('id')->middleware('throttle:20,1')->name('sync');});
